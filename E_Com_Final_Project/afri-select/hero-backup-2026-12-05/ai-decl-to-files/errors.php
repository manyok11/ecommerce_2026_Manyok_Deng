<?php
// AI use (CS442 Task 1.4): AI-assisted file. Code generated and/or refined with Claude (Anthropic) under the student's direction; requirements, review and testing by the student. See AI_DECLARATION.md.
// Request hardening that runs before any page code.
//  1. Input guard: query/form values must be plain text unless a field is meant to be a list.
//     Sending ?sort[]=x or name[a][b]=y where text is expected would otherwise crash string functions.
//  2. Error safety net: unexpected errors never print PHP details (paths, SQL, stack traces) to the visitor.
//     They get a clean page with a short reference; full details go to storage/logs/app-errors.log.

const AFX_LIST_FIELDS = ['qty', 'compat', 'delete_images'];   // POST fields that are legitimately arrays

function afx_clean_scalar($v) {
    if (!is_string($v)) return $v;
    if (strlen($v) > 65536) $v = substr($v, 0, 65536);            // no single field needs more than 64 KB
    return str_replace("\0", '', $v);                              // NUL bytes break C-level string handling
}
function afx_guard_input(array $in, array $allowLists) {
    $out = [];
    foreach ($in as $k => $v) {
        if (is_array($v)) {
            if (!in_array((string)$k, $allowLists, true)) { $out[$k] = ''; continue; }
            $list = [];
            foreach (array_slice($v, 0, 200, true) as $ik => $iv) {    // flat lists only, bounded size
                if (!is_array($iv)) $list[$ik] = afx_clean_scalar($iv);
            }
            $out[$k] = $list;
        } else {
            $out[$k] = afx_clean_scalar($v);
        }
    }
    return $out;
}
$_GET = afx_guard_input($_GET, []);                     // no page takes a list from the URL
$_POST = afx_guard_input($_POST, AFX_LIST_FIELDS);
$_REQUEST = [];                                         // not used; prevents accidental mixing of sources

function afx_error_ref() {
    static $ref = null;
    return $ref ?? ($ref = strtoupper(bin2hex(random_bytes(4))));
}
function afx_log_error($msg) {
    $dir = dirname(__DIR__) . '/storage/logs';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    $line = '[' . date('c') . '] ref=' . afx_error_ref() . ' ' . ($_SERVER['REQUEST_METHOD'] ?? 'CLI') . ' '
          . substr((string)($_SERVER['SCRIPT_NAME'] ?? ''), 0, 120) . ' ' . preg_replace('~\s+~', ' ', $msg) . "\n";
    @error_log($line, 3, $dir . '/app-errors.log');
}
function afx_error_page() {
    if (PHP_SAPI === 'cli') { fwrite(STDERR, 'Error ref ' . afx_error_ref() . "\n"); return; }
    while (ob_get_level() > 0) @ob_end_clean();
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
        header('X-Content-Type-Options: nosniff');
    }
    $ref = afx_error_ref();
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>Something went wrong | AFRIX</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;'
       . 'font-family:system-ui,-apple-system,Segoe UI,sans-serif;background:#F4F6F3;color:#0F2E26}main{max-width:440px;margin:1rem;'
       . 'padding:2rem;background:#fff;border-radius:20px;box-shadow:0 20px 50px rgba(15,46,38,.08)}h1{margin:0 0 .6rem;font-size:1.4rem}'
       . 'p{color:#5B6B64;line-height:1.6}code{background:#EEF3F0;padding:.1rem .4rem;border-radius:6px}a{display:inline-block;margin-top:.6rem;'
       . 'padding:.7rem 1.2rem;border-radius:999px;background:#1F5E4B;color:#fff;text-decoration:none;font-weight:600}</style></head><body><main>'
       . '<p style="font-size:.78rem;margin:0 0 1rem;padding:.4rem .7rem;border-radius:8px;background:#EEF3F0">AI declaration: '
       . (defined('AI_DECL_AI_PERCENT') ? (int)AI_DECL_AI_PERCENT . '% AI-assisted, ' . (100 - (int)AI_DECL_AI_PERCENT) . '% independent' : 'see the AI declaration on the store pages') . '.</p>'
       . '<h1>Something went wrong</h1><p>We could not complete that request. Nothing was charged and your cart is safe. '
       . 'Please go back and try again.</p><p>If it keeps happening, contact us and quote reference <code>' . $ref . '</code>.</p>'
       . '<a href="' . (function_exists('url') ? htmlspecialchars(url(''), ENT_QUOTES) : '/') . '">Back to the store</a></main></body></html>';
}

ini_set('display_errors', '0');          // never show raw PHP errors to visitors, in any environment
ini_set('log_errors', '1');
set_error_handler(function ($no, $str, $file, $line) {
    if (!(error_reporting() & $no)) return false;    // respects @-suppression
    afx_log_error("PHP[$no] $str at " . basename($file) . ":$line");
    return true;                                      // logged, not displayed
});
set_exception_handler(function (Throwable $e) {
    afx_log_error(get_class($e) . ': ' . $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
    afx_error_page();
});
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        afx_log_error('FATAL ' . $err['message'] . ' at ' . basename($err['file']) . ':' . $err['line']);
        afx_error_page();
    }
});
