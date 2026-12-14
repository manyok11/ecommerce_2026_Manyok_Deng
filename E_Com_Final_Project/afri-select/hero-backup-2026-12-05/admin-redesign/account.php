<?php
require __DIR__ . '/../app/bootstrap.php';
require_login();
$u = current_user();
if ($u['role'] !== 'customer') redirect('admin/index.php');
$tab = in_array($_GET['tab'] ?? '', ['orders', 'profile', 'addresses', 'security'], true) ? $_GET['tab'] : 'orders';
if (is_post()) {
    csrf_verify();
    $a = $_POST['action'] ?? '';
    if ($a === 'profile') {
        $name = clean_text($_POST['name'] ?? '', 120); $phone = clean_text($_POST['phone'] ?? '', 30);
        if (!confirm_password_for_user($u['id'], $_POST['current_password'] ?? null)) flash('error', 'Confirm your password to update account details.');
        elseif (mb_strlen($name) < 2 || ($phone !== '' && !valid_phone($phone))) flash('error', 'Please enter a valid name and phone number.');
        else { db_exec('UPDATE users SET name=?, phone=? WHERE id=?', [$name, $phone ?: null, $u['id']]); flash('success', 'Profile updated.'); }
        redirect('account.php?tab=profile');
    }
    if ($a === 'add_address') {
        $l1 = clean_text($_POST['line1'] ?? '', 190); $city = clean_text($_POST['city'] ?? '', 100); $label = clean_text($_POST['label'] ?? 'Home', 60) ?: 'Home';
        if (!confirm_password_for_user($u['id'], $_POST['current_password'] ?? null)) flash('error', 'Confirm your password to change saved addresses.');
        elseif ($l1 === '' || $city === '') flash('error', 'Address and city are required.');
        else {
            $first = !db_val('SELECT id FROM addresses WHERE user_id=? LIMIT 1', [$u['id']]);
            db_exec('INSERT INTO addresses (user_id,label,line1,city,phone,is_default) VALUES (?,?,?,?,?,?)', [$u['id'], $label, $l1, $city, $u['phone'], $first ? 1 : 0]);
            flash('success', 'Address saved.');
        }
        redirect('account.php?tab=addresses');
    }
    if ($a === 'default_address') {
        $id = (int)($_POST['id'] ?? 0);
        if (!confirm_password_for_user($u['id'], $_POST['current_password'] ?? null)) flash('error', 'Confirm your password to change saved addresses.');
        elseif (db_val('SELECT id FROM addresses WHERE id=? AND user_id=?', [$id, $u['id']])) { db_exec('UPDATE addresses SET is_default=0 WHERE user_id=?', [$u['id']]); db_exec('UPDATE addresses SET is_default=1 WHERE id=? AND user_id=?', [$id, $u['id']]); }
        redirect('account.php?tab=addresses');
    }
    if ($a === 'delete_address') {
        if (!confirm_password_for_user($u['id'], $_POST['current_password'] ?? null)) flash('error', 'Confirm your password to change saved addresses.');
        else db_exec('DELETE FROM addresses WHERE id=? AND user_id=?', [(int)($_POST['id'] ?? 0), $u['id']]);
        redirect('account.php?tab=addresses');
    }
    if ($a === 'password') {
        $cur = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
        $n1 = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
        $n2 = is_string($_POST['new2'] ?? null) ? $_POST['new2'] : '';
        if (!confirm_password_for_user($u['id'], $cur)) flash('error', 'Your current password is incorrect.');
        elseif (($policyError = password_policy_error($n1)) !== '') flash('error', $policyError);
        elseif ($n1 !== $n2) flash('error', 'New passwords do not match.');
        else {
            db_exec('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?', [password_hash_secure($n1), $u['id']]);
            $_SESSION['session_version'] = (int)$_SESSION['session_version'] + 1;
            session_regenerate_id(true); $_SESSION['auth_at'] = time(); $_SESSION['last_activity'] = time();
            try { audit('password_changed', 'user:' . (int)$u['id'], 'password changed in account settings'); } catch (Throwable $e) {}
            flash('success', 'Password changed. Other signed-in sessions have been invalidated.');
        }
        redirect('account.php?tab=security');
    }
    if ($a === 'enable_mfa') {
        if ((int)$u['mfa_enabled'] === 1) flash('info', 'Two-factor authentication is already enabled.');
        elseif (!confirm_password_for_user($u['id'], $_POST['current_password'] ?? null)) flash('error', 'Confirm your password before enabling two-factor authentication.');
        else {
            session_regenerate_id(true);
            $_SESSION['mfa_pending_uid'] = (int)$u['id'];
            $_SESSION['mfa_pending_at'] = time();
            $_SESSION['mfa_pending_next'] = 'account.php?tab=security';
            $_SESSION['mfa_setup_mode'] = 'optional';
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            redirect('mfa.php');
        }
        redirect('account.php?tab=security');
    }
    if ($a === 'disable_mfa') {
        $code = is_string($_POST['code'] ?? null) ? trim($_POST['code']) : '';
        if ((int)$u['mfa_enabled'] !== 1) flash('info', 'Two-factor authentication is not enabled.');
        elseif (!confirm_password_for_user($u['id'], $_POST['current_password'] ?? null)) flash('error', 'Confirm your password before changing two-factor authentication.');
        else {
            $factor = db_one('SELECT mfa_secret_enc,mfa_last_counter FROM users WHERE id=?', [$u['id']]);
            $secret = $factor ? mfa_decrypt_secret($factor['mfa_secret_enc']) : null;
            $counter = $secret === null ? null : mfa_totp_counter(mfa_base32_encode($secret), $code, null, (int)$factor['mfa_last_counter']);
            if ($counter === null) flash('error', 'Enter a valid, unused authenticator code to disable two-factor authentication.');
            elseif (db_exec('UPDATE users SET mfa_enabled=0,mfa_secret_enc=NULL,mfa_last_counter=0,session_version=session_version+1 WHERE id=? AND mfa_enabled=1 AND mfa_last_counter=?', [$u['id'], (int)$factor['mfa_last_counter']]) !== 1) flash('error', 'Two-factor settings changed. Refresh and try again.');
            else {
                db_exec('DELETE FROM mfa_recovery_codes WHERE user_id=?', [$u['id']]);
                $_SESSION['session_version'] = (int)$_SESSION['session_version'] + 1;
                session_regenerate_id(true);
                try { audit('customer_mfa_disabled', 'user:' . (int)$u['id'], 'password and one-time code verified'); } catch (Throwable $e) {}
                flash('success', 'Two-factor authentication has been disabled.');
            }
        }
        redirect('account.php?tab=security');
    }
}
$orders = db_all('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 100', [$u['id']]);
$addrs = db_all('SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC, id DESC', [$u['id']]);
page_header('My account', 'account'); ?>
<div class="row between"><h1>My account</h1><form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Sign out</button></form></div>
<div class="tabs"><?php foreach (['orders' => 'My orders', 'profile' => 'Profile', 'addresses' => 'Addresses', 'security' => 'Security'] as $k => $l): ?><a class="chip <?= $tab === $k ? 'on' : '' ?>" href="?tab=<?= e($k) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
<?php if ($tab === 'orders'): ?>
  <?php if (!$orders): ?><div class="card panel"><h3>No orders yet</h3><p>Your orders will appear here.</p><a class="btn btn-primary btn-sm" href="<?= e(url('shop.php')) ?>">Browse products</a></div>
  <?php else: ?><div class="table-wrap card"><table class="table"><thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($orders as $o): ?><tr><td><?= e($o['order_ref']) ?></td><td><?= e(substr($o['created_at'], 0, 10)) ?></td><td><?= e(money($o['total_cents'])) ?></td><td><?= pay_badge($o['payment_status']) ?></td><td><?= order_badge($o['order_status']) ?></td><td><a href="<?= e(url('order.php?ref=' . rawurlencode($o['order_ref']))) ?>">View</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php elseif ($tab === 'profile'): ?>
  <form class="card panel auth" method="post" style="margin:0"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
  <div class="field"><label for="n">Full name</label><input id="n" name="name" type="text" value="<?= e($u['name']) ?>" required></div>
  <div class="field"><label>Email</label><input type="email" value="<?= e($u['email']) ?>" disabled></div>
  <div class="field"><label for="p">Phone</label><input id="p" name="phone" type="tel" value="<?= e($u['phone']) ?>"></div>
  <div class="field"><label for="profile-password">Confirm password</label><input id="profile-password" name="current_password" type="password" autocomplete="current-password" required></div>
  <button class="btn btn-primary" type="submit">Save changes</button></form>
<?php elseif ($tab === 'addresses'): ?>
  <div class="grid g2"><section class="card panel"><h2>Saved addresses</h2><?php if (!$addrs): ?><p>No saved addresses.</p><?php endif; ?>
  <?php foreach ($addrs as $a): ?><div class="option" style="cursor:default"><div><b><?= e($a['label']) ?></b> <?= $a['is_default'] ? badge('Default', 'ok') : '' ?><span><?= e($a['line1'] . ', ' . $a['city']) ?></span>
    <div class="row" style="margin-top:.5rem"><?php if (!$a['is_default']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="default_address"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input class="reauth-input" name="current_password" type="password" placeholder="Confirm password" autocomplete="current-password" required><button class="btn btn-ghost btn-sm">Make default</button></form><?php endif; ?>
    <form method="post" data-confirm="Delete this address?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_address"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input class="reauth-input" name="current_password" type="password" placeholder="Confirm password" autocomplete="current-password" required><button class="btn btn-danger btn-sm">Delete</button></form></div></div></div><?php endforeach; ?></section>
  <section class="card panel"><h2>Add an address</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_address">
    <div class="field"><label for="label">Label</label><input id="label" name="label" type="text" value="Home"></div>
    <div class="field"><label for="line1">Address</label><input id="line1" name="line1" type="text" required></div>
    <div class="field"><label for="city">City / area</label><input id="city" name="city" type="text" required></div>
    <div class="field"><label for="address-password">Confirm password</label><input id="address-password" name="current_password" type="password" autocomplete="current-password" required></div>
    <button class="btn btn-primary" type="submit">Save address</button></form></section></div>
<?php else: ?>
  <form class="card panel auth" method="post" style="margin:0"><?= csrf_field() ?><input type="hidden" name="action" value="password"><h2>Change password</h2>
  <div class="field"><label for="c">Current password</label><input id="c" name="current" type="password" autocomplete="current-password" required></div>
  <div class="field"><label for="n1">New password</label><input id="n1" name="new" type="password" minlength="12" maxlength="1024" autocomplete="new-password" required></div>
  <div class="field"><label for="n2">Confirm new password</label><input id="n2" name="new2" type="password" autocomplete="new-password" required></div>
  <button class="btn btn-primary" type="submit">Update password</button></form>
  <section class="card panel section"><h2>Two-factor authentication</h2>
  <?php if ((int)$u['mfa_enabled'] === 1): ?><p>Authenticator verification is enabled for sign-in. Keep your recovery codes in a private place.</p>
    <form method="post" class="reauth-mfa-form"><?= csrf_field() ?><input type="hidden" name="action" value="disable_mfa">
      <div class="field"><label for="mfa-current-password">Confirm password</label><input id="mfa-current-password" name="current_password" type="password" autocomplete="current-password" required></div>
      <div class="field"><label for="mfa-current-code">Current authenticator code</label><input id="mfa-current-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required></div>
      <button class="btn btn-danger btn-sm" type="submit">Disable two-factor authentication</button></form>
  <?php else: ?><p>Add an authenticator app as an extra layer for future sign-ins. This is optional for customer accounts.</p>
    <form method="post" class="reauth-mfa-form"><?= csrf_field() ?><input type="hidden" name="action" value="enable_mfa">
      <div class="field"><label for="mfa-enable-password">Confirm password</label><input id="mfa-enable-password" name="current_password" type="password" autocomplete="current-password" required></div>
      <button class="btn btn-ghost" type="submit">Set up two-factor authentication</button></form>
  <?php endif; ?></section>
<?php endif; page_footer();
