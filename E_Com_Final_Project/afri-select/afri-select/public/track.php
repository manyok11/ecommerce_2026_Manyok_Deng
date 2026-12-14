<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/track.php  (page: Track order)
 * AI contribution: 20% generated or assisted by AI  |  80% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The guest tracking form with rate limiting was drafted with AI.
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
 *   - I decided that tracking should work by reference + email (no account needed) so customers in Juba
 *     who ordered as guests can still find their order.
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
$msg = '';
if (is_post()) {
    csrf_verify();
    $ref = strtoupper(preg_replace('/\s+/', '', clean_text($_POST['ref'] ?? '', 40))); $email = strtolower(clean_line($_POST['email'] ?? '', 190));
    $key = 'track:' . client_ip();
    if (!throttle_allowed($key, 10, 15)) { $msg = 'Too many attempts. Please try again in a few minutes.'; }
    elseif (!field_ok('order_ref', $ref) || !valid_email_address($email)) { $msg = 'Check the format: the reference looks like AFR-261203-ABC123 and the email like name@example.com.'; }
    else {
        $o = order_by_ref($ref);
        if ($o && hash_equals(strtolower($o['email']), $email)) { $_SESSION['order_grants'][$o['id']] = true; redirect('order.php?ref=' . rawurlencode($o['order_ref'])); }
        throttle_hit($key);
        try { audit('order_tracking_failure', 'reference_sha256:' . substr(hash('sha256', $ref), 0, 16), 'reference/email pair did not match'); } catch (Throwable $e) {}
        $msg = 'We could not find an order matching those details.';   // same message whether ref or email was wrong
    }
}
page_header('Track an order', 'track'); ?>
<div class="card panel auth"><h1>Track an order</h1><p>Enter your order reference and the email used at checkout.</p>
<?php if ($msg): ?><div class="flash flash-error"><?= e($msg) ?></div><?php endif; ?>
<form method="post" data-validate><?= csrf_field() ?>
<?= form_field('ref', 'Order reference', '<input id="ref" name="ref" type="text" placeholder="AFR-261203-ABC123" autocapitalize="characters" spellcheck="false" value="' . e(is_post() ? (string)($_POST['ref'] ?? '') : '') . '"' . field_attrs('order_ref') . '>', [], 'Shown on your receipt and confirmation email.') ?>
<?= form_field('email', 'Email used at checkout', '<input id="email" name="email" type="email" autocomplete="email" inputmode="email" placeholder="name@example.com"' . field_attrs('email') . '>', [], '') ?>
<button class="btn btn-primary btn-block" type="submit" data-loading="Finding your order...">Track order</button></form></div>
<?php page_footer();
