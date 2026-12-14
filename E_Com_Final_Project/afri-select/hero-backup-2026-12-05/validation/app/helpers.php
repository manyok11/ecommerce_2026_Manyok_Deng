<?php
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
    // Invisible and text-direction controls (RTL override, isolates, zero-width space, BOM, line/para separators)
    // can make names or reviews display reversed or misleading in the admin screens. Emoji joiners are kept.
    $s = (string)preg_replace('~[\x{200B}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2060}\x{2066}-\x{2069}\x{FEFF}\x{2028}\x{2029}]~u', '', $s);
    return mb_substr(trim($s), 0, max(0, (int)$max), 'UTF-8');
}
function valid_phone($p) { return (bool)preg_match('~^[0-9+\-\s()]{7,20}$~', $p); }
function paginate($total, $perPage, $page) {
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per' => $perPage];
}
