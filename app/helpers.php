<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/helpers.php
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
function cfg($key, $default = null) {
    global $CONFIG;
    $v = $CONFIG;
    foreach (explode('.', $key) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) return $default;
        $v = $v[$part];
    }
    return $v;
}
function e($s) { return htmlspecialchars(is_scalar($s) || $s === null ? (string)$s : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function base_path() { return rtrim((string)parse_url((string)cfg('site_url', ''), PHP_URL_PATH), '/'); }
function url($path = '') { return base_path() . '/' . ltrim($path, '/'); }
function abs_url($path = '') { return rtrim((string)cfg('site_url'), '/') . '/' . ltrim($path, '/'); }
function asset($p) { return url('assets/' . ltrim($p, '/')); }
function redirect($path) { header('Location: ' . url($path)); exit; }
function money($cents) { return cfg('currency_symbol', '$') . number_format(((int)$cents) / 100, 2); }
function to_cents($v) {
    if (!is_scalar($v) || is_bool($v)) return -1;
    $v = trim((string)$v);
    if (!preg_match('/^(?:[0-9]+|[0-9]{1,3}(?:,[0-9]{3})+)(?:\.[0-9]{1,2})?$/', $v)) return -1;
    $v = str_replace(',', '', $v);
    [$whole, $fraction] = array_pad(explode('.', $v, 2), 2, '');
    $whole = ltrim($whole, '0') ?: '0';
    if (strlen($whole) > 8) return -1;
    $cents = ((int)$whole * 100) + (int)str_pad($fraction, 2, '0');
    return $cents <= 4294967295 ? $cents : -1;
}
function client_ip() { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }
function is_post() { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function slugify($s) {
    $s = strtolower(trim(preg_replace('~[^A-Za-z0-9]+~', '-', (string)$s), '-'));
    return $s !== '' ? $s : 'item';
}
function safe_next($n, $default = 'account.php') {
    if (!$n || !is_string($n)) return $default;
    if (!preg_match('~^[A-Za-z0-9_\-./?=&%+,]+$~', $n) || strpos($n, '..') !== false || $n[0] === '/') return $default;
    return $n;
}
function flash($type, $msg, $linkPath = null, $linkLabel = null) {
    $f = ['t' => $type, 'm' => $msg];
    if ($linkPath && $linkLabel) { $f['l'] = $linkPath; $f['ll'] = $linkLabel; }   // internal paths only, passed through url()
    $_SESSION['flash'][] = $f;
}
// Renders queued messages as toast notifications (top-right, auto-dismiss, screen-reader announced).
function flash_render() {
    if (empty($_SESSION['flash'])) return '<div class="toasts" id="toasts" aria-live="polite"></div>';
    $meta = ['success' => ['Done', 'check'], 'error' => ['Something needs attention', 'alert'], 'info' => ['Heads up', 'info'], 'warn' => ['Please note', 'alert']];
    $out = '<div class="toasts" id="toasts" aria-live="polite">';
    foreach ($_SESSION['flash'] as $f) {
        $t = isset($meta[$f['t']]) ? $f['t'] : 'info';
        $out .= '<div class="toast toast-' . $t . '" role="' . ($t === 'error' ? 'alert' : 'status') . '" data-toast>'
            . '<span class="toast-ico">' . icon($meta[$t][1]) . '</span>'
            . '<div class="toast-body"><strong>' . e($meta[$t][0]) . '</strong><span>' . e($f['m']) . '</span>'
            . (!empty($f['l']) ? '<a class="toast-link" href="' . e(url($f['l'])) . '">' . e($f['ll']) . ' &rarr;</a>' : '')
            . '</div><button class="toast-x" type="button" aria-label="Dismiss notification" data-toast-close>&times;</button>'
            . '<span class="toast-bar" aria-hidden="true"></span></div>';
    }
    unset($_SESSION['flash']);
    return $out . '</div>';
}
function order_status_label($s) {
    $m = ['new' => 'Received', 'confirmed' => 'Confirmed', 'preparing' => 'Preparing', 'ready' => 'Ready for collection',
          'dispatched' => 'Out for delivery', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    return $m[$s] ?? $s;
}
function payment_status_label($s) {
    $m = ['pending' => 'Payment pending', 'paid' => 'Paid', 'failed' => 'Payment failed', 'refunded' => 'Refunded'];
    return $m[$s] ?? $s;
}
function badge($label, $kind = 'neutral') { return '<span class="badge badge-' . e($kind) . '">' . e($label) . '</span>'; }
function order_badge($s) {
    $k = ['new' => 'info', 'confirmed' => 'info', 'preparing' => 'warn', 'ready' => 'ok', 'dispatched' => 'warn', 'completed' => 'ok', 'cancelled' => 'bad'];
    return badge(order_status_label($s), $k[$s] ?? 'neutral');
}
function pay_badge($s) {
    $k = ['pending' => 'warn', 'paid' => 'ok', 'failed' => 'bad', 'refunded' => 'neutral'];
    return badge(payment_status_label($s), $k[$s] ?? 'neutral');
}
function clean_text($s, $max = 190) {
    if (!is_scalar($s) && $s !== null) return '';
    $s = (string)$s;
    if (!mb_check_encoding($s, 'UTF-8')) $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');
    $s = preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]~', '', $s);
// Strips invisible/direction-control Unicode chars that can reverse text in admin screens.
    $s = (string)preg_replace('~[\x{200B}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2060}\x{2066}-\x{2069}\x{FEFF}\x{2028}\x{2029}]~u', '', $s);
    return mb_substr(trim($s), 0, max(0, (int)$max), 'UTF-8');
}
// Phone: digits + optional +, spaces, brackets and dashes; 7 to 15 actual digits.
function valid_phone($p) {
    if (!is_string($p) || !preg_match('~^\+?[0-9 ()\-]{7,20}$~', $p)) return false;
    $digits = strlen(preg_replace('~\D~', '', $p));
    return $digits >= 7 && $digits <= 15;
}
function paginate($total, $perPage, $page) {
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per' => $perPage];
}
