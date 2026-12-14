<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: scripts/migrate_product_images.php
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
require __DIR__ . '/../app/bootstrap.php';
$legacy = APP_ROOT . '/public/uploads/products';
$private = APP_ROOT . '/storage/product-images';
if (!is_dir($private) && !mkdir($private, 0750, true)) { fwrite(STDERR, "Cannot create private image storage.\n"); exit(1); }
$rows = db_all("SELECT image filename FROM products WHERE image IS NOT NULL AND image<>''
                UNION SELECT filename FROM product_images");
$copied = 0; $skipped = 0;
foreach (array_unique(array_column($rows, 'filename')) as $name) {
    if (!preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $name)) { $skipped++; continue; }
    $source = $legacy . '/' . $name; $destination = $private . '/' . $name;
    if (is_file($destination) && !is_link($destination)) { $skipped++; continue; }
    if (!is_file($source) || is_link($source)) { $skipped++; continue; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($source);
    $image = @getimagesize($source);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !$image || ($image['mime'] ?? '') !== $mime) { $skipped++; continue; }
    if (copy($source, $destination)) { chmod($destination, 0640); $copied++; } else $skipped++;
}
printf("Copied %d product image(s) into private storage; skipped %d.\n", $copied, $skipped);
fwrite(STDOUT, "Verify the storefront, then remove legacy files and deny public/uploads access at the web server.\n");
