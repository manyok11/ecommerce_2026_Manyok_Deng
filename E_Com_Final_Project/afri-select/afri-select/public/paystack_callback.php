<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/paystack_callback.php  (page: Payment callback)
 * AI contribution: 35% generated or assisted by AI  |  65% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Server-side payment verification (checking status, amount, currency and reference against the
 *     database row) was drafted with AI — this is a security-critical pattern I needed to get exactly
 *     right.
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
 *   - I chose Paystack because it supports mobile money in Africa, and I tested the full payment flow end
 *     to end.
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
header('Cache-Control: no-store, private');
$ref = clean_text(is_post() ? ($_POST['reference'] ?? '') : ($_GET['reference'] ?? $_GET['trxref'] ?? ''), 60);
$pay = $ref ? db_one('SELECT p.reference,p.provider,o.order_ref,o.id oid FROM payments p JOIN orders o ON o.id=p.order_id WHERE p.reference=?', [$ref]) : null;
if (!$pay || $pay['provider'] !== 'paystack') { http_response_code(404); exit('Payment not found.'); }
if (is_post()) {
    csrf_verify();
    $pk = 'paycheck:' . client_ip();
    if (!throttle_allowed($pk, 12, 10)) { flash('info', 'Please wait a few minutes before checking again.'); redirect('order.php?ref=' . rawurlencode($pay['order_ref']) . (($t = $_SESSION['order_tokens'][$pay['order_ref']] ?? '') ? '&t=' . rawurlencode($t) : '')); }
    throttle_hit($pk);
    $ok = payment_verify_and_mark($ref);
    flash($ok ? 'success' : 'info', $ok ? 'Payment confirmed. Thank you!' : 'We have not received confirmation of your payment yet. If you were charged, it will update shortly.');
    $token = $_SESSION['order_tokens'][$pay['order_ref']] ?? '';
    redirect('order.php?ref=' . rawurlencode($pay['order_ref']) . ($token ? '&t=' . rawurlencode($token) : ''));
}
page_header('Confirming payment'); ?>
<section class="card panel auth"><h1>Confirm your payment status</h1>
<p>We’ll check the payment directly with Paystack. Card details are not entered or stored on this site.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="reference" value="<?= e($ref) ?>"><button class="btn btn-primary btn-block" type="submit">Check payment</button></form>
</section>
<?php page_footer();
