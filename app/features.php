<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/features.php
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
// ---------- Discount codes ----------
function discount_normalize($c) {
    if (!is_string($c) && !is_numeric($c)) return '';
    $c = strtoupper(trim((string)$c));
    return preg_match('~^[A-Z0-9_-]{3,30}$~', $c) ? $c : '';
}
// Validates a code against a subtotal. Pass $lock=true inside a transaction to lock the row (used when placing the order).
function discount_evaluate($code, $subtotal, $email = null, $lock = false) {
    $r = ['ok' => false, 'cents' => 0, 'error' => '', 'code' => ''];
    $code = discount_normalize($code);
    if ($code === '') { $r['error'] = 'Enter a valid code.'; return $r; }
    $d = db_one('SELECT * FROM discount_codes WHERE code=?' . ($lock ? ' FOR UPDATE' : ''), [$code]);
    if (!$d || !$d['active']) { $r['error'] = 'That code is not valid.'; return $r; }
    $inWindow = (int)db_val('SELECT (starts_at IS NULL OR starts_at <= NOW()) AND (expires_at IS NULL OR expires_at >= NOW()) FROM discount_codes WHERE id=?', [$d['id']]);
    if (!$inWindow) { $r['error'] = 'That code has expired or is not active yet.'; return $r; }
    if ($d['max_uses'] !== null && (int)$d['used_count'] >= (int)$d['max_uses']) { $r['error'] = 'That code has been fully redeemed.'; return $r; }
    if ($subtotal < (int)$d['min_subtotal_cents']) { $r['error'] = 'Spend at least ' . money($d['min_subtotal_cents']) . ' to use this code.'; return $r; }
    if ($d['one_per_customer'] && $email) {
        $used = (int)db_val("SELECT COUNT(*) FROM orders WHERE discount_code=? AND LOWER(email)=? AND order_status<>'cancelled'", [$code, strtolower($email)]);
        if ($used > 0) { $r['error'] = 'This code can only be used once per customer.'; return $r; }
    }
    $cents = $d['type'] === 'percent' ? intdiv($subtotal * (int)$d['value'], 100) : min((int)$d['value'], $subtotal);
    $cents = min($cents, $subtotal);
    if ($cents <= 0) { $r['error'] = 'That code does not apply to this cart.'; return $r; }
    return ['ok' => true, 'cents' => $cents, 'error' => '', 'code' => $code, 'label' => $d['type'] === 'percent' ? (int)$d['value'] . '% off' : money($d['value']) . ' off'];
}

// ---------- Reviews ----------
function all_ratings() {
    static $c = null;
    if ($c === null) {
        $c = [];
        foreach (db_all("SELECT product_id, AVG(rating) a, COUNT(*) n FROM reviews WHERE status='published' GROUP BY product_id") as $r) $c[(int)$r['product_id']] = ['avg' => round((float)$r['a'], 1), 'n' => (int)$r['n']];
    }
    return $c;
}
function stars_html($avg, $n = null) {
    $full = (int)round($avg);
    $s = '<span class="stars" role="img" aria-label="' . e($avg) . ' out of 5 stars">' . str_repeat('&#9733;', $full) . str_repeat('&#9734;', 5 - $full) . '</span>';
    return $s . ($n !== null ? ' <small class="hint">(' . (int)$n . ')</small>' : '');
}
// Only registered customers with a COMPLETED order containing the product may review it (verified purchase)
function review_eligible($userId, $productId) {
    return (bool)db_val("SELECT o.id FROM orders o JOIN order_items oi ON oi.order_id=o.id WHERE o.user_id=? AND oi.product_id=? AND o.order_status='completed' LIMIT 1", [$userId, $productId]);
}

// ---------- Product images ----------
define('MAX_PRODUCT_IMAGES', 8);
function upload_dir() { return APP_ROOT . '/storage/product-images'; }
function legacy_upload_dir() { return APP_ROOT . '/public/uploads/products'; }
function normalize_files($key) {
    if (!isset($_FILES[$key]) || !is_array($_FILES[$key]) || !isset($_FILES[$key]['name'])) return [];
    $f = $_FILES[$key];
    if (!is_array($f['name'])) return [$f];
    $out = [];
    foreach ($f['name'] as $i => $n) {
        if (count($out) >= MAX_PRODUCT_IMAGES + 1) break;
        if (!isset($f['tmp_name'][$i], $f['error'][$i], $f['size'][$i])) continue;
        $out[] = ['name' => is_string($n) ? $n : '', 'type' => $f['type'][$i] ?? '', 'tmp_name' => $f['tmp_name'][$i],
            'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}
function save_image_upload($f, &$err) {
    if (!isset($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if (!is_string($f['tmp_name'] ?? null) || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) { $err = 'The uploaded image could not be verified.'; return null; }
    $size = filesize($f['tmp_name']);
    if ($size === false || $size < 1 || $size > 2 * 1024 * 1024) { $err = 'An image failed to upload or is larger than 2 MB.'; return null; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    $image = @getimagesize($f['tmp_name']);
    if (!$ext || !$image || ($image['mime'] ?? '') !== $mime || $image[0] > 8000 || $image[1] > 8000 || $image[0] * $image[1] > 20000000) {
        $err = 'Only valid JPG, PNG or WebP images up to 20 megapixels are allowed.'; return null;
    }
    $dir = upload_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) { $err = 'Private image storage is unavailable.'; return null; }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) { $err = 'Could not save an image.'; return null; }
    @chmod($dir . '/' . $name, 0640);
    return $name;
}
function delete_image_file($name) {
    $name = basename((string)$name);
    if (!preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $name)) return;
    foreach ([upload_dir(), legacy_upload_dir()] as $dir) { $p = $dir . '/' . $name; if (is_file($p) && !is_link($p)) @unlink($p); }
}
function product_gallery($productId, $cover) {
    $rows = db_all('SELECT filename FROM product_images WHERE product_id=? ORDER BY sort_order, id', [$productId]);
    $list = array_column($rows, 'filename');
    if ($cover) $list = array_values(array_unique(array_merge([$cover], $list)));   // cover first
    return $list;
}
