<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: scripts/seed_demo_images.php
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
// Gives demo products a photo so the storefront is not empty. CLI only.
// Usage: php scripts/seed_demo_images.php /path/to/photo-folder
// Each product slug below maps to a JPG in that folder. Products that already have a cover image are skipped,
// so images uploaded through Admin > Products are never replaced. Photos are re-encoded with GD (drops metadata)
// and stored like admin uploads: random 24-hex name, private storage outside public/.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require __DIR__ . '/../app/bootstrap.php';

$src = rtrim($argv[1] ?? '', '/');
if ($src === '' || !is_dir($src)) { fwrite(STDERR, "Give the folder that holds the photos.\n"); exit(1); }

$map = [
    'lg-55-4k-smart-tv' => ['tv55.jpg'],
    'lg-43-smart-tv'    => ['bracket.jpg'],
    'hdmi-cable-2m'     => ['hdmi.jpg'],
    'tv-wall-bracket'   => ['living.jpg'],
    'lg-fridge-260l'    => ['fridge.jpg', 'kitchen.jpg'],
    'lg-split-ac-15hp'  => ['ac.jpg'],
    'hp-15-laptop'      => ['desk.jpg', 'laptop.jpg'],
    'laptop-bag-156'    => ['bag.jpg'],
    'hp-laserjet-mono'  => ['printer.jpg'],
    'hp-black-toner'    => ['printer.jpg'],
];

$dir = upload_dir();
if (!is_dir($dir) && !mkdir($dir, 0750, true)) { fwrite(STDERR, "Cannot create $dir\n"); exit(1); }

foreach ($map as $slug => $files) {
    $p = db_one('SELECT id, image FROM products WHERE slug=?', [$slug]);
    if (!$p) { echo "skip  $slug (no such product)\n"; continue; }
    if (!empty($p['image'])) { echo "keep  $slug (already has an image)\n"; continue; }
    $saved = [];
    foreach ($files as $i => $file) {
        $path = $src . '/' . basename($file);
        $info = is_file($path) ? @getimagesize($path) : false;
        if (!$info || $info['mime'] !== 'image/jpeg') { echo "skip  $slug: $file is missing or not a JPEG\n"; continue; }
        $img = imagecreatefromjpeg($path);
        if (!$img) { echo "skip  $slug: $file could not be decoded\n"; continue; }
        $name = bin2hex(random_bytes(12)) . '.jpg';
        imagejpeg($img, $dir . '/' . $name, 84);
        imagedestroy($img);
        @chmod($dir . '/' . $name, 0640);
        db_exec('INSERT INTO product_images (product_id, filename, sort_order) VALUES (?,?,?)', [$p['id'], $name, $i]);
        $saved[] = $name;
    }
    if ($saved) {
        db_exec('UPDATE products SET image=? WHERE id=? AND (image IS NULL OR image=\'\')', [$saved[0], $p['id']]);
        echo 'added ' . $slug . ' (' . count($saved) . " image" . (count($saved) > 1 ? 's' : '') . ")\n";
    }
}
