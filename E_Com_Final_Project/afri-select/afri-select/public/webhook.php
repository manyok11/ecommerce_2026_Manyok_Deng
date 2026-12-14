<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/webhook.php  (page: Paystack webhook)
 * AI contribution: 35% generated or assisted by AI  |  65% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - HMAC-SHA512 signature verification of the raw request body was drafted with AI — this is the
 *     security pattern Paystack requires to prove the webhook came from them.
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
 *   - I set the webhook URL in the Paystack dashboard and tested it with a real payment.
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
// Paystack webhook. Set this URL in your Paystack dashboard. Verified with HMAC-SHA512 of the RAW body.
define('NO_SESSION', true);
require __DIR__ . '/../app/bootstrap.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); exit('method not allowed'); }
$raw = file_get_contents('php://input');
$sig = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
$secret = (string)cfg('paystack.secret_key');
if (strlen($raw) > 1048576) { http_response_code(413); exit('payload too large'); }
if ($secret === '' || !is_string($sig) || !preg_match('/^[a-f0-9]{128}$/i', $sig) || !hash_equals(hash_hmac('sha512', $raw, $secret), strtolower($sig))) {
    http_response_code(401); exit('invalid signature');
}
$evt = json_decode($raw, true, 32);
if (is_array($evt) && ($evt['event'] ?? '') === 'charge.success' && !empty($evt['data']['reference'])) {
    payment_verify_and_mark((string)$evt['data']['reference']);   // re-verifies with Paystack before marking paid
}
http_response_code(200); echo 'ok';
