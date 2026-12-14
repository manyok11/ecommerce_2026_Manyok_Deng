<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/image.php  (page: Image server)
 * AI contribution: 30% generated or assisted by AI  |  70% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Serving images through a PHP script (outside web root, with MIME re-verification) was drafted with
 *     AI as a file security pattern I was learning.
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
 *   - I decided to store images outside public/ after learning that a renamed .php file could otherwise be
 *     executed.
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
define('NO_SESSION', true);
require __DIR__ . '/../app/bootstrap.php';
$name = is_string($_GET['name'] ?? null) ? $_GET['name'] : '';
if (!preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $name)) { http_response_code(404); exit; }
$candidates = [APP_ROOT . '/storage/product-images/' . $name, APP_ROOT . '/public/uploads/products/' . $name];
$file = null;
foreach ($candidates as $candidate) {
    if (is_file($candidate) && !is_link($candidate)) { $file = $candidate; break; }
}
if (!$file) { http_response_code(404); exit; }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
$allowed = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
$ext = substr($name, strrpos($name, '.') + 1);
if (($allowed[$ext] ?? '') !== $mime || !@getimagesize($file)) { http_response_code(404); exit; }
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="product-image.' . $ext . '"');
header('Cache-Control: public, max-age=86400, immutable');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cross-Origin-Resource-Policy: same-origin');
readfile($file);
