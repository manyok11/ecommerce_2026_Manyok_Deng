<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/verify.php  (page: Activate account)
 * AI contribution: 25% generated or assisted by AI  |  75% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The button-click activation (GET shows button, POST activates) was drafted with AI — I learned
 *     from it why GET should never change state.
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
 *   - I tested activation links, expired links, already-used links and the dev mailbox display.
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
/**
 * Account activation.
 * GET  verify.php?token=...   shows an "Activate my account" button (a GET alone changes nothing, so
 *                             email link scanners that open links automatically cannot activate accounts).
 * POST action=activate        checks the single-use token and activates the account, then sends the person to sign in.
 * POST action=resend          sends a fresh link; the reply is the same whether or not the email is registered.
 */
require __DIR__ . '/../app/bootstrap.php';
if (current_user()) redirect('account.php');
$token = $_POST['token'] ?? $_GET['token'] ?? '';
$token = is_string($token) && preg_match('~^[a-f0-9]{64}$~', $token) ? $token : '';
$err = ''; $sent = false;

if (is_post()) {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'activate') {
        if (!throttle_allowed('verify:' . client_ip(), 10, 15)) $err = 'Too many attempts. Please wait 15 minutes and try again.';
        elseif ($token === '') $err = 'This activation link is not valid. Request a new one below.';
        else {
            $row = db_one('SELECT v.id, v.user_id FROM email_verifications v JOIN users u ON u.id=v.user_id
                           WHERE v.token_hash=? AND v.used_at IS NULL AND v.expires_at > NOW() AND u.status=\'pending\'', [hash('sha256', $token)]);
            if (!$row) { throttle_hit('verify:' . client_ip()); $err = 'This activation link has expired or was already used. Request a new one below.'; }
            else {
                db_exec('UPDATE email_verifications SET used_at=NOW() WHERE id=?', [$row['id']]);
                db_exec("UPDATE users SET status='active' WHERE id=? AND status='pending'", [$row['user_id']]);
                audit('account_activated', 'user:' . (int)$row['user_id']);
                unset($_SESSION['activation_notice']);
                flash('success', 'Your account is activated. Please sign in.');
                redirect('login.php');
            }
        }
    } elseif ($action === 'resend') {
        $email = strtolower(clean_line($_POST['email'] ?? '', 190));
        if (!valid_email_address($email)) $err = 'Enter a valid email address, such as name@example.com.';
        else {
            $k = 'resend:' . client_ip();
            if (throttle_allowed($k, 5, 30)) {
                throttle_hit($k);
                $u = db_one("SELECT id,name FROM users WHERE email=? AND status='pending'", [$email]);
                $link = $u ? send_activation_link($u['id'], $email, $u['name']) : null;
                $_SESSION['activation_notice'] = ['email' => $email, 'dev_link' => dev_mailbox_visible() ? $link : null];
            }
            redirect('login.php?check=email');
        }
    }
}
page_header('Activate your account', 'account'); ?>
<div class="card panel auth">
<?php if ($token !== '' && $err === ''): ?>
  <h1>Activate your account</h1>
  <p>Press the button below to confirm your email address and activate your account.</p>
  <form method="post" data-validate><?= csrf_field() ?><input type="hidden" name="action" value="activate"><input type="hidden" name="token" value="<?= e($token) ?>">
  <button class="btn btn-primary btn-block" type="submit" data-loading="Activating...">Activate my account</button></form>
<?php else: ?>
  <h1>Get a new activation link</h1>
  <?php if ($err): ?><div class="flash flash-error" role="alert"><?= e($err) ?></div><?php endif; ?>
  <p>Enter the email address you signed up with and we will send a new activation link.</p>
  <form method="post" data-validate><?= csrf_field() ?><input type="hidden" name="action" value="resend">
  <?= form_field('email', 'Email address', '<input id="email" name="email" type="email" autocomplete="email" inputmode="email" placeholder="name@example.com"' . field_attrs('email') . '>', []) ?>
  <button class="btn btn-primary btn-block" type="submit" data-loading="Sending...">Send activation link</button></form>
<?php endif; ?>
<p class="hint" style="margin-top:1rem"><a href="<?= e(url('login.php')) ?>">Back to sign in</a></p></div>
<?php page_footer();
