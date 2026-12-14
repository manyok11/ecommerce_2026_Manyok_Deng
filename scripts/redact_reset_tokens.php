<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: scripts/redact_reset_tokens.php
 * AI contribution: 28% generated or assisted by AI  |  72% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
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
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$log = dirname(__DIR__) . '/storage/notifications.log.php';
if (!is_file($log)) { echo "No notification log to redact.\n"; exit; }
$content = file_get_contents($log);
if (!is_string($content)) { fwrite(STDERR, "Could not read notification log.\n"); exit(1); }
$redacted = preg_replace('~reset\.php(?:\?|#)token=[a-f0-9]{64}~i', 'reset.php#token=[REDACTED]', $content);
if ($redacted === null) { fwrite(STDERR, "Could not process notification log.\n"); exit(1); }
if ($redacted === $content) { echo "No reset tokens found in notification log.\n"; exit; }
$tmp = $log . '.tmp';
if (file_put_contents($tmp, $redacted, LOCK_EX) === false) { fwrite(STDERR, "Could not write redacted log.\n"); exit(1); }
chmod($tmp, 0600);
if (!rename($tmp, $log)) { @unlink($tmp); fwrite(STDERR, "Could not replace notification log.\n"); exit(1); }
echo "Redacted password-reset tokens from the local notification log.\n";
