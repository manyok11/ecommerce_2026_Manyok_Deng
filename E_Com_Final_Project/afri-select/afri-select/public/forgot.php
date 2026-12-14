<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/forgot.php  (page: Forgot password)
 * AI contribution: 22% generated or assisted by AI  |  78% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The identical response for existing and unknown emails was drafted with AI.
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
 *   - I tested that you cannot tell from the response whether an email is registered.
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
if (current_user()) redirect('account.php?tab=security');
$sent = false;
if (is_post()) {
    csrf_verify();
    $email = strtolower(clean_text($_POST['email'] ?? '', 190));
    $k1 = 'forgot:' . client_ip(); $k2 = 'forgotem:' . hash('sha256', $email);
    if (throttle_allowed($k1, 5, 30) && throttle_allowed($k2, 3, 30)) {
        throttle_hit($k1); throttle_hit($k2);
        $u = filter_var($email, FILTER_VALIDATE_EMAIL) ? db_one("SELECT id,name,email FROM users WHERE email=? AND status='active'", [$email]) : null;
        if ($u) {
            $raw = bin2hex(random_bytes(32));
            $mins = max(10, min(60, (int)cfg('password_reset_minutes', 60)));
            db_exec('DELETE FROM password_resets WHERE user_id=? AND used_at IS NULL', [$u['id']]);          // only the newest link works
            db_exec("INSERT INTO password_resets (user_id,token_hash,expires_at,ip) VALUES (?,?,DATE_ADD(NOW(), INTERVAL $mins MINUTE),?)", [$u['id'], hash('sha256', $raw), client_ip()]);
            send_email($u['email'], 'Reset your ' . cfg('site_name') . ' password',
                "Hello " . $u['name'] . ",\n\nWe received a request to reset your password. Open this link to choose a new one (valid for $mins minutes, works once):\n\n"
                . abs_url('reset.php#token=' . $raw) . "\n\nIf you did not ask for this, you can ignore this email; your password will not change.\n\n" . cfg('business_name'), null, $u['id']);
        }
    }
    try { audit('password_reset_requested', 'email_sha256:' . substr(hash('sha256', $email), 0, 16), 'request accepted for processing'); } catch (Throwable $e) {}
    $sent = true;   // identical response whether or not the account exists (no user enumeration)
}
page_header('Forgot password', 'account'); ?>
<div class="card panel auth"><h1>Forgot your password?</h1>
<?php if ($sent): ?><div class="flash flash-success">If an account exists for that email, we have sent a reset link. Check your inbox (and spam folder).</div>
<?php else: ?><p>Enter your account email and we will send you a link to choose a new password.</p>
<form method="post" data-validate><?= csrf_field() ?><?= form_field('email', 'Email address', '<input id="email" name="email" type="email" autocomplete="email" inputmode="email" placeholder="name@example.com"' . field_attrs('email') . '>', [], 'The email you use to sign in.') ?>
<button class="btn btn-primary btn-block" type="submit" data-loading="Sending...">Send reset link</button></form><?php endif; ?>
<p class="hint" style="margin-top:1rem"><a href="<?= e(url('login.php')) ?>">Back to sign in</a></p></div>
<?php page_footer();
