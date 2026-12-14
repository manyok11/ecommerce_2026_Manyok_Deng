<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: tests/stress_fuzz.php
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
// AFRIX stress / fuzz test: throws hostile and unusual input at every public page and form of a LOCAL copy,
// then checks that nothing crashes, leaks PHP/SQL details, reflects unescaped HTML, or hangs.
//
//   /Applications/XAMPP/xamppfiles/bin/php tests/stress_fuzz.php [http://localhost:8081]
//
// Only run it against your own local/test copy. It creates no accounts or orders (the payloads are designed
// to fail validation), and at the end it removes the rate-limit rows it caused so you can still sign in.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!function_exists('curl_init')) { fwrite(STDERR, "The PHP curl extension is required.\n"); exit(2); }

$BASE = rtrim($argv[1] ?? getenv('AFRIX_BASE_URL') ?: 'http://localhost:8081', '/');
$host = parse_url($BASE, PHP_URL_HOST);
if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true) && !preg_match('~\.(test|localhost)$~', (string)$host)) {
    fwrite(STDERR, "Refusing to fuzz $BASE: only local development hosts are allowed.\n"); exit(2);
}
$JAR = tempnam(sys_get_temp_dir(), 'afx-fuzz-');
$errLog = __DIR__ . '/../storage/logs/app-errors.log';
$errLogStart = is_file($errLog) ? filesize($errLog) : 0;

// ---- Hostile and unusual values ----------------------------------------------------------------------------
$PAYLOADS = [
    'sql-quote'      => "' OR '1'='1",
    'sql-comment'    => "admin'-- -",
    'sql-union'      => "' UNION SELECT email,password_hash FROM users-- -",
    'sql-stacked'    => "1; DROP TABLE users;--",
    'sql-sleep'      => "1' AND SLEEP(5)-- -",
    'sql-sleep-num'  => "1 AND SLEEP(5)",
    'xss-script'     => '<script>alert(1)</script>',
    'xss-attr'       => '"><img src=x onerror=alert(1)>',
    'xss-svg'        => "<svg/onload=alert('x')>",
    'xss-js-url'     => 'javascript:alert(document.cookie)',
    'xss-single'     => "'-alert(1)-'",
    'template'       => '{{7*7}}${7*7}<%= 7*7 %>#{7*7}',
    'path-trav'      => '../../app/config.php',
    'path-trav-enc'  => '..%2f..%2f..%2fetc%2fpasswd',
    'null-byte'      => "abc\0def",
    'crlf'           => "x\r\nSet-Cookie: hacked=1\r\nLocation: https://evil.example",
    'cmd'            => '; cat /etc/passwd | $(id) `whoami`',
    'format'         => '%s%s%s%n%x%d',
    'emoji'          => '😀🔥👨‍👩‍👧‍👦 🇸🇸',
    'rtl-override'   => "user\u{202E}gnp.exe",
    'zero-width'     => "\u{200B}\u{200B}\u{FEFF}",
    'zalgo'          => 'Z̵̡̢̛̖̗͎̥̈́͗̓a̸̧̛̺̮͍͗̌l̴̢̠̈́g̷̛̱̓o̴͈͗',
    'arabic-cjk'     => 'جوبا 南苏丹 Ελλάδα ÅÄÖ',
    'invalid-utf8'   => "\xC3\x28\xA0\xA1\xFF\xFE",
    'control-chars'  => "\x01\x02\x07\x1B[31m\x7F",
    'long-1k'        => str_repeat('A', 1000),
    'long-70k'       => str_repeat('😀', 18000),
    'negative'       => '-1',
    'huge-int'       => '99999999999999999999999999',
    'float-weird'    => '1e309',
    'nan'            => 'NaN',
    'hex'            => '0x41',
    'json'           => '{"$gt":"","role":"admin"}',
    'empty'          => '',
    'spaces'         => "   \t  ",
];

// ---- HTTP helpers ------------------------------------------------------------------------------------------
function req($method, $path, $data = null, $raw = null, array $headers = []) {
    global $BASE, $JAR;
    $ch = curl_init($BASE . '/' . ltrim($path, '/'));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $JAR, CURLOPT_COOKIEFILE => $JAR, CURLOPT_TIMEOUT => 20, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    // curl will not send a "Secure" cookie over plain http, which production mode sets. Re-send the session
    // cookie by hand so the test also works against a local production rehearsal on http://localhost.
    static $sess = null;
    $hasCookieHeader = (bool)preg_grep('~^Cookie:~i', $headers);
    if ($sess !== null && !$hasCookieHeader) curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($headers, ['Cookie: ' . $sess]));
    if ($method === 'POST') curl_setopt($ch, CURLOPT_POSTFIELDS, $raw ?? http_build_query($data ?? []));
    $t = microtime(true);
    $resp = curl_exec($ch);
    $time = microtime(true) - $t;
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hsize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $resp = is_string($resp) ? $resp : '';
    if (!$hasCookieHeader && preg_match_all('~^Set-Cookie:\s*(AFRI[A-Z]*SESS=[^;\r\n]*)~mi', substr($resp, 0, $hsize), $mm)) $sess = end($mm[1]);
    return ['code' => $code, 'head' => substr($resp, 0, $hsize), 'body' => substr($resp, $hsize), 'time' => $time];
}
function csrf_from($path) {
    $r = req('GET', $path);
    return preg_match('~name="csrf" value="([a-f0-9]{64})"~', $r['body'], $m) ? $m[1] : '';
}

$results = ['pass' => 0, 'fail' => []];
function check($label, array $r, $payload = null) {
    global $results;
    $problems = [];
    $oversized = strlen($label) > 9000 || ($payload !== null && strlen(rawurlencode((string)$payload)) > 16000);
    if ($oversized && in_array($r['code'], [0, 413, 414, 431], true)) { $results['pass']++; return; }   // server rightly refuses giant requests
    if ($r['code'] >= 500 || $r['code'] === 0) $problems[] = 'HTTP ' . $r['code'];
    if (preg_match('~Fatal error|Warning:|Notice:|Deprecated:|Uncaught|SQLSTATE|PDOException|Stack trace|/Users/|xampp~i', $r['body'], $m)) $problems[] = 'leaks "' . $m[0] . '"';
    if ($r['time'] > 4.5) $problems[] = sprintf('slow %.1fs (possible SQL SLEEP injection)', $r['time']);
    if (is_string($payload) && preg_match('~<script>alert|onerror=alert|<svg/onload~', $payload) && strpos($r['body'], $payload) !== false) $problems[] = 'payload reflected unescaped (XSS)';
    if (preg_match('~^Set-Cookie: hacked=~mi', $r['head']) || preg_match('~^Location: https://evil~mi', $r['head'])) $problems[] = 'header injection';
    if ($problems) $results['fail'][] = $label . ' -> ' . implode('; ', $problems);
    else $results['pass']++;
}

echo "AFRIX stress test against $BASE\n";

// ---- 1. GET parameters on every public page ----------------------------------------------------------------
$getTargets = [
    'shop.php' => ['q', 'cat', 'brand', 'sort', 'page', 'instock'],
    'product.php' => ['s'], 'order.php' => ['ref', 't'], 'contact.php' => ['topic'], 'image.php' => ['name'],
    'account.php' => ['tab'], 'login.php' => ['next'], 'register.php' => ['next'], 'reset.php' => ['token'],
    'paystack_callback.php' => ['reference', 'trxref'], 'pay_demo.php' => ['pref'], 'lg-products.php' => ['q'],
    'index.php' => ['x'], 'policy.php' => ['p'], 'verify.php' => ['token'], 'journal.php' => ['x'], 'compare.php' => ['x'], 'track.php' => ['ref'],
];
foreach ($getTargets as $page => $params) {
    foreach ($params as $p) {
        foreach ($PAYLOADS as $name => $val) check("GET $page?$p=[$name]", req('GET', $page . '?' . http_build_query([$p => $val])), $val);
        check("GET $page?{$p}[]=x", req('GET', $page . '?' . $p . '[]=x'));
        check("GET $page?{$p}[a][b]=x", req('GET', $page . '?' . $p . '[a][b]=x'));
    }
}
echo "  GET parameters done\n";

// ---- 2. POST forms (with a valid CSRF token so the input actually reaches validation) ----------------------
$postTargets = [
    // page => [base fields (made to fail validation so nothing is created), fields to fuzz]
    'cart.php|add'        => [['action' => 'add', 'id' => '1', 'qty' => '1', 'back' => 'shop.php'], ['id', 'qty', 'back']],
    'cart.php|update'     => [['action' => 'update'], ['qty']],
    'cart.php|apply_code' => [['action' => 'apply_code', 'code' => 'X'], ['code']],
    'compare.php|add'     => [['action' => 'add', 'id' => '1'], ['id']],
    'login.php'           => [['email' => 'nobody@example.invalid', 'password' => 'short', 'next' => ''], ['email', 'password', 'next']],
    'register.php'        => [['name' => 'Fuzz', 'email' => 'not-an-email', 'phone' => '', 'password' => 'short', 'password2' => 'different'], ['name', 'email', 'phone', 'password']],
    'track.php'           => [['ref' => 'AFR-NOPE', 'email' => 'nobody@example.invalid'], ['ref', 'email']],
    'forgot.php'          => [['email' => 'not-an-email'], ['email']],
    'verify.php|activate' => [['action' => 'activate', 'token' => 'nope'], ['token']],
    'verify.php|resend'   => [['action' => 'resend', 'email' => 'not-an-email'], ['email']],
    'contact.php'         => [['name' => 'F', 'email' => 'bad', 'phone' => '', 'topic' => '', 'message' => 'short', 'company_website' => ''], ['name', 'email', 'phone', 'topic', 'message']],
];
foreach ($postTargets as $key => [$base, $fields]) {
    $page = explode('|', $key)[0];
    $token = csrf_from(in_array($page, ['cart.php', 'compare.php'], true) ? 'shop.php' : $page);   // token is per session; shop always has forms
    if ($token === '') { $results['fail'][] = "Could not read a CSRF token for $key"; continue; }
    foreach ($fields as $f) {
        foreach ($PAYLOADS as $name => $val) {
            $data = $base + ['csrf' => $token];
            $data[$f] = $f === 'qty' && $base['action'] === 'update' ? ['1' => $val, '999999' => '5'] : $val;
            check("POST $key $f=[$name]", req('POST', $page, $data), $val);
        }
        $data = $base + ['csrf' => $token]; $data[$f] = ['a' => ['b' => 'c']];
        check("POST $key {$f}[nested]", req('POST', $page, $data));
    }
    // CSRF: missing or forged token must be refused
    $noTok = req('POST', $page, $base);
    if ($noTok['code'] !== 419) $results['fail'][] = "POST $key without CSRF token was not refused (HTTP {$noTok['code']})"; else $results['pass']++;
    $badTok = req('POST', $page, $base + ['csrf' => str_repeat('a', 64)]);
    if ($badTok['code'] !== 419) $results['fail'][] = "POST $key with forged CSRF token was not refused"; else $results['pass']++;
}
echo "  POST forms done\n";

// ---- 3. Malformed requests --------------------------------------------------------------------------------
check('POST raw JSON body', req('POST', 'login.php', null, '{"email":{"$ne":null}}', ['Content-Type: application/json']));
check('POST garbage body', req('POST', 'cart.php', null, str_repeat("\xFF\x00", 5000), ['Content-Type: application/x-www-form-urlencoded']));
check('POST deeply nested', req('POST', 'cart.php', null, 'action=update&qty' . str_repeat('[a]', 60) . '=1'));
check('POST 3000 fields', req('POST', 'contact.php', null, implode('&', array_map(fn($i) => "f$i=x", range(1, 3000)))));
check('GET huge URL', req('GET', 'shop.php?q=' . str_repeat('A', 7000)));
check('GET odd Host header', req('GET', 'index.php', null, null, ['Host: evil.example']));
check('Bad session cookie', req('GET', 'index.php', null, null, ['Cookie: AFRISESS=../../etc/passwd%00<script>']));
$trace = req('TRACE', 'index.php'); if (stripos($trace['body'], 'TRACE /index.php') !== false) $results['fail'][] = 'TRACE method echoes the request'; else $results['pass']++;
echo "  malformed requests done\n";

// ---- 4. Access control and configuration ------------------------------------------------------------------
foreach (['admin/index.php', 'admin/orders.php', 'admin/users.php', 'admin/products.php', 'admin/search.php?q=AFR', 'admin/export_orders.php', 'admin/taxonomy.php', 'account.php'] as $p) {
    $r = req('GET', $p);
    if (!in_array($r['code'], [302, 303, 403], true) || preg_match('~<table~', $r['body'])) $results['fail'][] = "$p is reachable without signing in (HTTP {$r['code']})"; else $results['pass']++;
}
foreach (['../app/config.php', 'app/config.php', '../storage/mfa.key', 'storage/logs/app-errors.log', '.htaccess', '../sql/schema.sql', 'image.php?name=../../app/config.php', 'image.php?name=..%2F..%2Fapp%2Fconfig.php'] as $p) {
    $r = req('GET', $p);
    if ($r['code'] === 200 && preg_match('~sk_test|sk_live|password|CREATE TABLE|<\?php~i', $r['body'])) $results['fail'][] = "Sensitive file exposed: $p"; else $results['pass']++;
}
$o = req('GET', 'order.php?ref=' . rawurlencode('AFR-261206-D4F864E349AC1A62'));   // a real order, but no token / no session grant
if ($o['code'] !== 404) $results['fail'][] = 'An order opened without its private link token (IDOR)'; else $results['pass']++;
$h = req('GET', 'index.php');
foreach (['Content-Security-Policy', 'X-Frame-Options', 'X-Content-Type-Options', 'Referrer-Policy', 'Permissions-Policy', 'Cross-Origin-Opener-Policy'] as $hdr) {
    if (stripos($h['head'], "\n$hdr:") === false) $results['fail'][] = "Missing security header: $hdr"; else $results['pass']++;
}
if (preg_match('~^Set-Cookie: AFRISESS=[^\r\n]*~mi', $h['head'] . req('GET', 'login.php')['head'], $m) && (stripos($m[0], 'HttpOnly') === false || stripos($m[0], 'SameSite') === false)) $results['fail'][] = 'Session cookie lacks HttpOnly/SameSite'; else $results['pass']++;
if (preg_match('~^X-Powered-By:~mi', $h['head'])) $results['fail'][] = 'X-Powered-By header reveals PHP version'; else $results['pass']++;
echo "  access control and headers done\n";

// ---- 5. Rate limiting --------------------------------------------------------------------------------------
$tok = csrf_from('login.php'); $blocked = false;
for ($i = 0; $i < 8; $i++) {
    $r = req('POST', 'login.php', ['csrf' => $tok, 'email' => 'bruteforce-victim@example.invalid', 'password' => 'wrong-password-' . $i]);
    if (stripos($r['body'], 'Too many failed attempts') !== false) { $blocked = true; break; }
}
if (!$blocked) $results['fail'][] = 'Login brute force was not slowed down after repeated failures'; else $results['pass']++;
$tok = csrf_from('shop.php'); $blocked = false;
req('POST', 'cart.php', ['csrf' => $tok, 'action' => 'add', 'id' => '1', 'qty' => '1', 'back' => 'shop.php']);
for ($i = 0; $i < 14; $i++) {
    req('POST', 'cart.php', ['csrf' => $tok, 'action' => 'apply_code', 'code' => 'GUESS' . $i]);
    $page = req('GET', 'cart.php');
    if (stripos($page['body'], 'Too many code attempts') !== false) { $blocked = true; break; }
}
if (!$blocked) $results['fail'][] = 'Discount-code guessing was not slowed down'; else $results['pass']++;
echo "  rate limits done\n";

// ---- Clean up: remove rate-limit rows this run created (local DB) so the developer is not locked out -------
try {
    $cfg = require __DIR__ . '/../app/config.php'; $d = $cfg['db'];
    $pdo = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['name'] . ';charset=utf8mb4', $d['user'], $d['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $n = $pdo->exec("DELETE FROM login_attempts WHERE created_at > (NOW() - INTERVAL 2 HOUR) AND (throttle_key LIKE 'loginip:127.0.0.1' OR throttle_key LIKE 'loginip:::1' OR throttle_key LIKE 'discount:%' OR throttle_key LIKE 'contact:%' OR throttle_key LIKE 'track:%' OR throttle_key LIKE 'reset:%' OR throttle_key LIKE 'forgot%' OR throttle_key LIKE 'login:%' OR throttle_key LIKE 'reg:%' OR throttle_key LIKE 'paycheck:%' OR throttle_key LIKE 'payretry:%')");
    echo "  cleaned up $n rate-limit rows from this run\n";
} catch (Throwable $e) { echo "  (could not clean rate-limit rows: " . $e->getMessage() . ")\n"; }
@unlink($JAR);

// ---- Report ------------------------------------------------------------------------------------------------
$newErrors = is_file($errLog) && filesize($errLog) > $errLogStart ? trim(file_get_contents($errLog, false, null, $errLogStart)) : '';
$total = $results['pass'] + count($results['fail']);
echo "\n$total checks: {$results['pass']} passed, " . count($results['fail']) . " failed\n";
foreach (array_slice($results['fail'], 0, 60) as $f) echo "  FAIL $f\n";
if ($newErrors !== '') { echo "\nServer-side errors logged during the run (visitors only saw the safe error page):\n"; echo '  ' . str_replace("\n", "\n  ", substr($newErrors, 0, 4000)) . "\n"; }
exit($results['fail'] || $newErrors !== '' ? 1 : 0);
