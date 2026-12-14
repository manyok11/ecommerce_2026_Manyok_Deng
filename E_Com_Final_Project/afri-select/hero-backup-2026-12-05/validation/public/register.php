<?php
require __DIR__ . '/../app/bootstrap.php';
if (current_user()) redirect('account.php');
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '', '');
$errors = []; $v = ['name' => '', 'email' => '', 'phone' => ''];
// Guest orders placed in this browser session (granted at checkout) can be saved to the new account.
$grantIds = array_map('intval', array_keys($_SESSION['order_grants'] ?? []));
$guestOrder = $grantIds ? db_one('SELECT id, order_ref, customer_name AS name, email, phone FROM orders WHERE user_id IS NULL AND id IN (' . implode(',', array_fill(0, count($grantIds), '?')) . ') ORDER BY id DESC LIMIT 1', $grantIds) : null;
if ($guestOrder && !is_post()) { $v = ['name' => (string)$guestOrder['name'], 'email' => (string)$guestOrder['email'], 'phone' => (string)($guestOrder['phone'] ?? '')]; }
if (is_post()) {
    csrf_verify();
    $v['name'] = clean_text($_POST['name'] ?? '', 120); $v['email'] = strtolower(clean_text($_POST['email'] ?? '', 190)); $v['phone'] = clean_text($_POST['phone'] ?? '', 30);
    $p1 = is_string($_POST['password'] ?? null) ? $_POST['password'] : ''; $p2 = is_string($_POST['password2'] ?? null) ? $_POST['password2'] : '';
    $key = 'reg:' . client_ip();
    if (!throttle_allowed($key, 8, 60)) $errors[] = 'Too many sign-up attempts. Please try later.';
    if (mb_strlen($v['name']) < 2) $errors[] = 'Enter your full name.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($v['phone'] !== '' && !valid_phone($v['phone'])) $errors[] = 'Enter a valid phone number.';
    $passwordError = password_policy_error($p1);
    if ($passwordError !== '') $errors[] = $passwordError;
    if ($p1 !== $p2) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        throttle_hit($key);
        if (db_val('SELECT id FROM users WHERE email=?', [$v['email']])) { $errors[] = 'We could not create that account. Try signing in instead.'; }
        else {
            db_exec("INSERT INTO users (name,email,phone,password_hash,role) VALUES (?,?,?,?, 'customer')", [$v['name'], $v['email'], $v['phone'] ?: null, password_hash_secure($p1)]);
            $id = (int)pdo()->lastInsertId();
            $linked = 0;
            if ($grantIds) {   // only this session's guest orders, and only those placed with the same email
                $linked = db_exec('UPDATE orders SET user_id=? WHERE user_id IS NULL AND LOWER(email)=? AND id IN (' . implode(',', array_fill(0, count($grantIds), '?')) . ')', array_merge([$id, $v['email']], $grantIds));
                if ($linked) audit('guest_orders_linked', 'user:' . $id, $linked . ' order(s) from the signup session');
            }
            login_user($id);
            flash('success', $linked ? 'Welcome! Your account is ready and your order' . ($linked > 1 ? 's are' : ' is') . ' saved to it.' : 'Welcome! Your account is ready.', 'account.php', 'Go to my account');
            redirect($next !== '' ? $next : 'account.php');
        }
    }
}
page_header('Create account', 'account'); ?>
<div class="card panel auth"><h1>Create your account</h1>
<?php if ($guestOrder): ?><div class="flash flash-info">Your order <b><?= e($guestOrder['order_ref']) ?></b> will be saved to this account so you can track it from <i>My account</i>. Keep the same email address.</div><?php else: ?><p class="hint" style="margin-top:-.4rem">An account is optional: you can always check out as a guest.</p><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="flash flash-error"><?= e($er) ?></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
<div class="field"><label for="name">Full name</label><input id="name" name="name" type="text" value="<?= e($v['name']) ?>" autocomplete="name" required></div>
<div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="<?= e($v['email']) ?>" autocomplete="email" required></div>
<div class="field"><label for="phone">Phone (optional)</label><input id="phone" name="phone" type="tel" value="<?= e($v['phone']) ?>" autocomplete="tel"></div>
<div class="field"><label for="password">Password</label><input id="password" name="password" type="password" minlength="12" maxlength="1024" autocomplete="new-password" required><div class="hint">At least 12 characters. Long passphrases are welcome; known breached passwords are rejected.</div></div>
<div class="field"><label for="password2">Confirm password</label><input id="password2" name="password2" type="password" autocomplete="new-password" required></div>
<button class="btn btn-primary btn-block" type="submit">Create account</button></form>
<p class="hint" style="margin-top:1rem">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a></p></div>
<?php page_footer();
