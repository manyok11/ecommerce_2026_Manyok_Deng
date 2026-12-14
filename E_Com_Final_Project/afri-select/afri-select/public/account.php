<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/account.php  (page: My account)
 * AI contribution: 22% generated or assisted by AI  |  78% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The tabbed account layout and address management forms were drafted with AI.
 *   - Boilerplate HTML structure and CSS layout patterns for some pages were drafted with AI, which I then
 *     restyled to match the brand.
 * Why AI was used: I used AI for repetitive boilerplate (HTML structure, CSS patterns) so I could spend
 * more time on the business logic, testing and content — the parts only I could do. I also used ChatGPT
 * to debug errors I was stuck on and to understand unfamiliar PHP patterns.
 * Implications: I read and tested every AI suggestion before using it. If I could not explain a line I
 * rewrote it. For security and payment code I cross-checked AI suggestions against the official
 * documentation. I am responsible for this code and I can explain how all of it works.
 *
 * My own contribution:
 *   - I chose the four tabs (orders, profile, addresses, security) based on what a customer actually needs
 *     to manage after buying something.
 *   - I chose AFRI General Trading in Juba as the business, met the owner, and agreed what the site needs
 *     to do.
 *   - Every product, price, description and category came from me — the AI has no knowledge of this
 *     business.
 *   - I decided what each page looks like, what goes on it, and what the user journey should feel like.
 *   - I tested every feature by hand: in the browser, with JavaScript off, on a phone, and against the
 *     lecturer checklist.
 *   - I found and fixed bugs during testing. When something did not work I debugged it myself.
 * Why I did these myself: These parts depend on knowing the business, the customers and what the course
 * requires. No AI can do that for me.
 * END AI DECLARATION
 */
require __DIR__ . '/../app/bootstrap.php';
require_login();
$u = current_user();
if ($u['role'] !== 'customer') redirect('admin/index.php');
$tab = in_array($_GET['tab'] ?? '', ['orders', 'profile', 'addresses', 'security'], true) ? $_GET['tab'] : 'orders';
if (is_post()) {
    csrf_verify();
    $a = $_POST['action'] ?? '';
    if ($a === 'profile') {
        $name = clean_line($_POST['name'] ?? '', 120); $phone = clean_line($_POST['phone'] ?? '', 20);
        if (!confirm_password_for_user($u['id'], $_POST['current_password'] ?? null)) flash('error', 'Confirm your password to update account details.');
        elseif (!valid_person_name($name)) flash('error', 'Enter your full name using letters only (for example Mary Deng).');
        elseif ($phone !== '' && !valid_phone($phone)) flash('error', 'Enter a valid phone number with 7 to 15 digits, or leave it empty.');
        else { db_exec('UPDATE users SET name=?, phone=? WHERE id=?', [$name, $phone ?: null, $u['id']]); flash('success', 'Profile updated.'); }
        redirect('account.php?tab=profile');
    }
    if ($a === 'add_address') {
        $l1 = clean_line($_POST['line1'] ?? '', 190); $city = clean_line($_POST['city'] ?? '', 100); $label = clean_line($_POST['label'] ?? 'Home', 40) ?: 'Home';
        if (!confirm_password_for_user($u['id'], $_POST['current_password'] ?? null)) flash('error', 'Confirm your password to change saved addresses.');
        elseif (!field_ok('label', $label)) flash('error', 'Give the address a short label such as Home or Office.');
        elseif (!valid_address($l1)) flash('error', 'Enter the street, building or a landmark (at least 5 characters).');
        elseif (!valid_city($city)) flash('error', 'Enter the city or area using letters only, for example Juba.');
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
        elseif (($policyError = password_policy_error($n1, $u['name'], $u['email'])) !== '') flash('error', $policyError);
        elseif (!hash_equals($n1, $n2)) flash('error', 'The two new passwords do not match.');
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
$paidTotal = 0; $active = 0;
foreach ($orders as $o) {
    if ($o['payment_status'] === 'paid' && $o['order_status'] !== 'cancelled') $paidTotal += (int)$o['total_cents'];
    if (!in_array($o['order_status'], ['completed', 'cancelled'], true)) $active++;
}
$since = db_val('SELECT created_at FROM users WHERE id=?', [$u['id']]);
$initials = admin_initials($u['name']);
page_header('My account', 'account'); ?>
<section class="acct-hero fx-spot" data-reveal>
  <div class="acct-id">
    <span class="acct-avatar" aria-hidden="true"><?= e($initials) ?></span>
    <div><span class="acct-kicker">My account</span><h1>Hello, <?= e(explode(' ', (string)$u['name'])[0]) ?>.</h1>
      <p><?= e($u['email']) ?><?= $since ? ' &middot; member since ' . e(date('F Y', strtotime($since))) : '' ?></p></div>
  </div>
  <div class="acct-stats">
    <div><b><?= count($orders) ?></b><span>order<?= count($orders) === 1 ? '' : 's' ?></span></div>
    <div><b><?= $active ?></b><span>in progress</span></div>
    <div><b><?= e(money($paidTotal)) ?></b><span>spent</span></div>
  </div>
  <div class="acct-actions">
    <a class="btn btn-gold btn-sm" href="<?= e(url('shop.php')) ?>" data-magnetic>Continue shopping</a>
    <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit">Sign out</button></form>
  </div>
</section>
<nav class="acct-tabs" aria-label="Account sections"><?php foreach (['orders' => ['My orders', 'receipt'], 'profile' => ['Profile', 'user'], 'addresses' => ['Addresses', 'pin'], 'security' => ['Security', 'shield']] as $k => [$l, $ic]): ?><a class="acct-tab<?= $tab === $k ? ' is-on' : '' ?>" href="?tab=<?= e($k) ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($l) ?></span><?php if ($k === 'orders' && $active): ?><span class="acct-count"><?= $active ?></span><?php endif; ?></a><?php endforeach; ?></nav>
<?php if ($tab === 'orders'): ?>
  <?php if (!$orders): ?><div class="card panel acct-empty fx-spot" data-reveal><span class="kpi-ico"><?= icon('cart') ?></span><div><h3>No orders yet</h3><p>When you place an order it will appear here, with live status updates.</p></div><a class="btn btn-primary btn-sm" href="<?= e(url('shop.php')) ?>" data-magnetic>Browse products</a></div>
  <?php else: ?><div class="acct-orders">
  <?php foreach ($orders as $o): $steps = ['new' => 1, 'confirmed' => 2, 'preparing' => 3, 'ready' => 4, 'dispatched' => 4, 'completed' => 5]; $step = $steps[$o['order_status']] ?? 0; ?>
    <a class="acct-order card fx-spot" data-reveal data-tilt="3" href="<?= e(url('order.php?ref=' . rawurlencode($o['order_ref']))) ?>">
      <span class="ao-top"><span class="ao-ref"><?= icon('receipt') ?><b><?= e($o['order_ref']) ?></b></span><span class="ao-total"><?= e(money($o['total_cents'])) ?></span></span>
      <span class="ao-meta"><?= e(date('j M Y, H:i', strtotime($o['created_at']))) ?> &middot; <?= e(ucfirst($o['fulfilment'])) ?></span>
      <span class="ao-badges"><?= order_badge($o['order_status']) ?> <?= pay_badge($o['payment_status']) ?></span>
      <?php if ($o['order_status'] !== 'cancelled'): ?><span class="ao-progress" aria-label="Progress: step <?= $step ?> of 5"><?php for ($i = 1; $i <= 5; $i++): ?><span class="<?= $i <= $step ? 'on' : '' ?>"></span><?php endfor; ?></span><?php endif; ?>
      <span class="ao-go">View order <span aria-hidden="true">&rarr;</span></span>
    </a>
  <?php endforeach; ?></div><?php endif; ?>
<?php elseif ($tab === 'profile'): ?>
  <form class="card panel auth fx-spot" data-reveal data-validate method="post" style="margin:0"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
  <div class="field"><label for="n">Full name</label><input id="n" name="name" type="text" value="<?= e($u['name']) ?>" autocomplete="name"<?= field_attrs('person_name') ?>></div>
  <div class="field"><label>Email</label><input type="email" value="<?= e($u['email']) ?>" disabled></div>
  <div class="field"><label for="p">Phone</label><input id="p" name="phone" type="tel" value="<?= e($u['phone']) ?>" autocomplete="tel" inputmode="tel" placeholder="+211 925 706 610"<?= field_attrs('phone', false) ?>></div>
  <div class="field"><label for="profile-password">Confirm password</label><input id="profile-password" name="current_password" type="password" autocomplete="current-password" required></div>
  <button class="btn btn-primary" type="submit">Save changes</button></form>
<?php elseif ($tab === 'addresses'): ?>
  <div class="grid g2"><section class="card panel fx-spot" data-reveal><h2>Saved addresses</h2><?php if (!$addrs): ?><p>No saved addresses.</p><?php endif; ?>
  <?php foreach ($addrs as $a): ?><div class="option" style="cursor:default"><div><b><?= e($a['label']) ?></b> <?= $a['is_default'] ? badge('Default', 'ok') : '' ?><span><?= e($a['line1'] . ', ' . $a['city']) ?></span>
    <div class="row" style="margin-top:.5rem"><?php if (!$a['is_default']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="default_address"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input class="reauth-input" name="current_password" type="password" placeholder="Confirm password" autocomplete="current-password" required><button class="btn btn-ghost btn-sm">Make default</button></form><?php endif; ?>
    <form method="post" data-confirm="Delete this address?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_address"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input class="reauth-input" name="current_password" type="password" placeholder="Confirm password" autocomplete="current-password" required><button class="btn btn-danger btn-sm">Delete</button></form></div></div></div><?php endforeach; ?></section>
  <section class="card panel fx-spot" data-reveal><h2>Add an address</h2><form method="post" data-validate><?= csrf_field() ?><input type="hidden" name="action" value="add_address">
    <div class="field"><label for="label">Label</label><input id="label" name="label" type="text" value="Home"<?= field_attrs('label') ?>></div>
    <div class="field"><label for="line1">Address</label><input id="line1" name="line1" type="text" autocomplete="street-address" placeholder="Plot 12, Hai Cinema"<?= field_attrs('address') ?>></div>
    <div class="field"><label for="city">City / area</label><input id="city" name="city" type="text" autocomplete="address-level2" placeholder="Juba"<?= field_attrs('city') ?>></div>
    <div class="field"><label for="address-password">Confirm password</label><input id="address-password" name="current_password" type="password" autocomplete="current-password" required></div>
    <button class="btn btn-primary" type="submit">Save address</button></form></section></div>
<?php else: ?>
  <form class="card panel auth fx-spot" data-reveal data-validate method="post" style="margin:0"><?= csrf_field() ?><input type="hidden" name="action" value="password"><h2>Change password</h2>
  <div class="field"><label for="c">Current password</label><input id="c" name="current" type="password" autocomplete="current-password" required></div>
  <div class="field"><label for="n1">New password</label><input id="n1" name="new" type="password" minlength="12" maxlength="1024" autocomplete="new-password" required data-strength aria-describedby="pw-rules"></div><?= password_rules_list() ?>
  <div class="field"><label for="n2">Confirm new password</label><input id="n2" name="new2" type="password" maxlength="1024" autocomplete="new-password" required data-match="n1"></div>
  <button class="btn btn-primary" type="submit">Update password</button></form>
  <section class="card panel section fx-spot" data-reveal><h2>Two-factor authentication</h2>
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
