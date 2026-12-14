<?php
require __DIR__ . '/../app/bootstrap.php';
if (current_user()) redirect(is_staff() ? 'admin/index.php' : 'account.php');
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '', '');
$err = '';
if (is_post()) {
    csrf_verify();
    $email = strtolower(clean_text($_POST['email'] ?? '', 190)); $rawPass = $_POST['password'] ?? '';
    $pass = is_string($rawPass) && strlen($rawPass) <= 1024 ? $rawPass : '';
    $k1 = 'login:' . hash('sha256', $email); $k2 = 'loginip:' . client_ip();
    if (!throttle_allowed($k1, 5, 15) || !throttle_allowed($k2, 20, 15)) { $err = 'Too many failed attempts. Please wait 15 minutes and try again.'; }
    else {
        $u = db_one('SELECT id,name,password_hash,role,status,mfa_enabled FROM users WHERE email=?', [$email]);
        $hash = $u['password_hash'] ?? password_hash_secure('not-a-real-password');
        $ok = password_verify_secure($pass, $hash) && $u && $u['status'] === 'active' && is_string($rawPass) && strlen($rawPass) <= 1024;
        if ($ok) {
            throttle_clear($k1);
            if (password_rehash_needed($u['password_hash'])) db_exec('UPDATE users SET password_hash=? WHERE id=?', [password_hash_secure($pass), $u['id']]);
            $isStaff = in_array($u['role'], ['staff', 'admin'], true);
            if ($isStaff && (int)$u['mfa_enabled'] !== 1 && staff_mfa_waived()) {   // local development only
                login_user($u['id']);
                audit('login_success', 'user:' . (int)$u['id'], 'staff MFA skipped (development switch)');
                flash('info', 'Signed in without two-step verification (local development only).');
                redirect('admin/index.php');
            }
            if ($isStaff || (int)$u['mfa_enabled'] === 1) {
                session_regenerate_id(true);
                $_SESSION['mfa_pending_uid'] = (int)$u['id'];
                $_SESSION['mfa_pending_at'] = time();
                $_SESSION['mfa_pending_next'] = in_array($u['role'], ['staff', 'admin'], true) ? 'admin/index.php' : ($next !== '' ? $next : 'account.php');
                $_SESSION['mfa_setup_mode'] = (int)$u['mfa_enabled'] === 1 ? 'verify' : 'required';
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                audit('password_login_ok', 'user:' . (int)$u['id'], 'MFA required');
                redirect('mfa.php');
            }
            login_user($u['id']);
            audit('login_success', 'user:' . (int)$u['id']);
            flash('success', 'Welcome back, ' . explode(' ', (string)$u['name'])[0] . '. You are signed in.');
            redirect($next !== '' ? $next : 'account.php');
        }
        throttle_hit($k1); throttle_hit($k2);
        try { audit('login_failure', 'email_sha256:' . substr(hash('sha256', $email), 0, 16), 'password authentication failed'); } catch (Throwable $e) {}
        $err = 'Incorrect email or password.';
    }
}
page_header('Sign in', 'account'); ?>
<div class="card panel auth"><h1>Sign in</h1>
<?php if ($err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
<div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="username" required></div>
<div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required><div class="hint"><a href="<?= e(url('forgot.php')) ?>">Forgot your password?</a></div></div>
<button class="btn btn-primary btn-block" type="submit">Sign in</button></form>
<p class="hint" style="margin-top:1rem">No account? <a href="<?= e(url('register.php' . ($next ? '?next=' . rawurlencode($next) : ''))) ?>">Create one</a>. You can also <a href="<?= e(url('cart.php')) ?>">check out as a guest</a>.</p></div>
<?php page_footer();
