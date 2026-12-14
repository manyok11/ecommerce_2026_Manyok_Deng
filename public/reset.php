<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/reset.php  (page: Reset password)
 * AI contribution: 28% generated or assisted by AI  |  72% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Sending the token in the URL hash fragment (not query string) so it never appears in server logs was
 *     drafted with AI — a security detail I learned through this project.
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
 *   - I tested reset links: working, expired and already-used.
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
header('Referrer-Policy: no-referrer');          // keep the secret token out of Referer headers
$raw = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';
$row = preg_match('~^[a-f0-9]{64}$~', $raw)
    ? db_one('SELECT pr.id, pr.user_id, u.email, u.name FROM password_resets pr JOIN users u ON u.id=pr.user_id WHERE pr.token_hash=? AND pr.used_at IS NULL AND pr.expires_at > NOW() AND u.status=\'active\'', [hash('sha256', $raw)])
    : null;
$err = '';
if ($row && is_post()) {
    csrf_verify();
    $throttleKey = 'reset-token:' . (int)$row['user_id'] . ':' . hash('sha256', client_ip());
    if (!throttle_allowed($throttleKey, 5, 15)) $err = 'Too many attempts. Please request a fresh reset link later.';
    $p1 = is_string($_POST['password'] ?? null) ? $_POST['password'] : ''; $p2 = is_string($_POST['password2'] ?? null) ? $_POST['password2'] : '';
    if ($err === '') {
        throttle_hit($throttleKey);
        $err = password_policy_error($p1);
        if ($err === '' && $p1 !== $p2) $err = 'Passwords do not match.';
    }
    if ($err === '') {
        $pdo = pdo(); $pdo->beginTransaction();
        try {
            $claimed = db_exec('UPDATE password_resets SET used_at=NOW() WHERE id=? AND used_at IS NULL AND expires_at>NOW()', [$row['id']]);
            if ($claimed !== 1) throw new RuntimeException('RESET_ALREADY_USED');
            db_exec('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?', [password_hash_secure($p1), $row['user_id']]);
            db_exec('DELETE FROM password_resets WHERE user_id=?', [$row['user_id']]);
            $pdo->commit();
            throttle_clear('login:' . hash('sha256', strtolower($row['email'])));
            try { audit('password_reset', 'user:' . (int)$row['user_id'], 'password changed with reset token'); } catch (Throwable $e) {}
            send_email($row['email'], 'Your ' . cfg('site_name') . ' password was changed', "Hello " . $row['name'] . ",\n\nYour password was just changed. If this was not you, contact us immediately at " . cfg('contact.email') . ".\n\n" . cfg('business_name'), null, $row['user_id']);
            flash('success', 'Password updated. You can now sign in.');
            redirect('login.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = 'This reset link is no longer valid. Request a new link if needed.';
        }
    }
}
page_header('Reset password', 'account'); ?>
<div class="card panel auth">
  <?php if (!$row && !is_post() && !isset($_GET['token'])): ?><h1>Checking reset link</h1><p id="reset-link-message">Checking the secure link from your email…</p>
    <form id="reset-token-form" method="post" action="<?= e(url('reset.php')) ?>" hidden><?= csrf_field() ?><input id="reset-token-value" type="hidden" name="token" value=""></form>
    <noscript><p>Enable JavaScript to complete this secure link, or request a fresh password reset.</p></noscript>
    <script src="<?= e(asset('js/reset-token.js')) ?>" defer></script>
  <?php elseif (!$row): ?><h1>Link not valid</h1><p>This reset link is invalid, has expired, or was already used.</p><a class="btn btn-primary" href="<?= e(url('forgot.php')) ?>">Request a new link</a>
<?php else: ?><h1>Choose a new password</h1>
<?php if ($err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endif; ?>
<form method="post" data-validate><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($raw) ?>">
<div class="field"><label for="password">New password</label><input id="password" name="password" type="password" minlength="12" maxlength="1024" autocomplete="new-password" required data-strength aria-describedby="pw-rules"></div><?= password_rules_list() ?>
<div class="field"><label for="password2">Confirm new password</label><input id="password2" name="password2" type="password" maxlength="1024" autocomplete="new-password" required data-match="password"></div>
<button class="btn btn-primary btn-block" type="submit" data-loading="Saving...">Update password</button></form><?php endif; ?></div>
<?php page_footer();
