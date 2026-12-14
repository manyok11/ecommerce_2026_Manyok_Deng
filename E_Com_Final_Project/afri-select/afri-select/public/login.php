<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/login.php  (page: Sign in)
 * AI contribution: 25% generated or assisted by AI  |  75% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The rate limiting and generic error message pattern (same message for wrong email and wrong
 *     password) was drafted with AI — I learned from it why this matters for security.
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
 *   - I tested the login with wrong passwords, locked accounts and unactivated accounts to make sure each
 *     case behaves correctly.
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
        $passOk = password_verify_secure($pass, $hash) && $u && is_string($rawPass) && strlen($rawPass) <= 1024;
        $ok = $passOk && $u['status'] === 'active';
        if ($passOk && $u['status'] === 'pending') {
            // The right password proves who they are, so it is safe to say the account still needs activating.
            throttle_clear($k1);
            $err = 'pending';
        } elseif ($ok) {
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
        if ($err !== 'pending') {
        throttle_hit($k1); throttle_hit($k2);
        try { audit('login_failure', 'email_sha256:' . substr(hash('sha256', $email), 0, 16), 'password authentication failed'); } catch (Throwable $e) {}
        // One generic message: it never reveals whether the email is registered or which part was wrong.
        $err = 'Incorrect email or password.';
        }
    }
}
page_header('Sign in', 'account'); ?>
<?php $notice = $_SESSION['activation_notice'] ?? null; $email0 = is_post() ? strtolower(clean_line($_POST['email'] ?? '', 190)) : ($notice['email'] ?? ''); ?>
<div class="card panel auth"><h1>Sign in</h1>
<?php if (!is_post() && ($_GET['check'] ?? '') === 'email' && $notice): ?>
  <div class="flash flash-success" role="status"><b>Check your email.</b> We sent an activation link to <b><?= e($notice['email']) ?></b>. Open it to activate your account, then sign in here. The link is valid for 24 hours.</div>
  <?php if (!empty($notice['dev_link'])): ?><div class="dev-mailbox"><b>Development mailbox</b><span>Email is not connected on this computer, so the activation email was written to a log file. Use the link here instead (this box never appears on a live site).</span><a class="btn btn-sm btn-gold" href="<?= e($notice['dev_link']) ?>">Open activation link</a></div><?php endif; ?>
<?php endif; ?>
<?php if ($err === 'pending'): ?><div class="flash flash-info" role="alert">Your account is not activated yet. Open the activation link we emailed you, or <a href="<?= e(url('verify.php')) ?>">get a new link</a>.</div>
<?php elseif ($err): ?><div class="flash flash-error" role="alert"><?= e($err) ?></div><?php endif; ?>
<form method="post" data-validate><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
<?= form_field('email', 'Email address', '<input id="email" name="email" type="email" value="' . e($email0) . '" autocomplete="username" inputmode="email" placeholder="name@example.com"' . field_attrs('email') . '>', []) ?>
<div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" maxlength="1024" required><div class="hint"><a href="<?= e(url('forgot.php')) ?>">Forgot your password?</a></div></div>
<button class="btn btn-primary btn-block" type="submit" data-loading="Signing in...">Sign in</button></form>
<p class="hint" style="margin-top:1rem">No account? <a href="<?= e(url('register.php' . ($next ? '?next=' . rawurlencode($next) : ''))) ?>">Create one</a>. You can also <a href="<?= e(url('cart.php')) ?>">check out as a guest</a>.</p></div>
<?php page_footer();
