<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/security.php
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
function is_https() {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}
function secure_session_start() {
    session_name(cfg('session_name', 'AFRISESS'));
    $path = base_path() . '/';
    session_set_cookie_params(['lifetime' => 0, 'path' => $path, 'secure' => cfg('env') === 'production' || is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
    $now = time();
    if (!empty($_SESSION['uid']) && (
        empty($_SESSION['auth_at']) || empty($_SESSION['last_activity']) ||
        $now - (int)$_SESSION['last_activity'] > 1800 ||
        $now - (int)$_SESSION['auth_at'] > 28800
    )) {
        clear_auth_session();
        unset($_SESSION['order_grants'], $_SESSION['order_tokens']);
        session_regenerate_id(true);
        flash('info', 'You were signed out after a period of inactivity.');
    }
    if (!empty($_SESSION['uid'])) $_SESSION['last_activity'] = $now;
    if (!empty($_SESSION['mfa_pending_uid']) && $now - (int)($_SESSION['mfa_pending_at'] ?? 0) > 600) {
        unset($_SESSION['mfa_pending_uid'], $_SESSION['mfa_pending_at'], $_SESSION['mfa_setup_secret']);
        session_regenerate_id(true);
    }
}
function send_security_headers() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: no-store, private');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('X-Permitted-Cross-Domain-Policies: none');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Cross-Origin-Opener-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; object-src 'none'; form-action 'self' https://checkout.paystack.com; frame-ancestors 'none'; base-uri 'self'");
    if (is_https()) header('Strict-Transport-Security: max-age=31536000');
    header_remove('X-Powered-By');
}
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify() {
    $ok = is_string($_POST['csrf'] ?? null) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) { http_response_code(419); exit('Your session expired or the request was invalid. Go back, refresh the page and try again.'); }
}
// DEVELOPMENT ONLY: lets staff who have not set up an authenticator sign in with just a password.
// Works only when env is 'development', dev_skip_staff_mfa is true, AND the browser is on this computer.
// It can never apply on a production site. Staff who HAVE set up an authenticator are always asked for the code.
function staff_mfa_waived() {
    return cfg('env') === 'development' && cfg('dev_skip_staff_mfa') === true
        && in_array(client_ip(), ['127.0.0.1', '::1'], true);
}
function current_user() {
    static $cache = false;
    if ($cache !== false) return $cache;
    $cache = null;
    if (!empty($_SESSION['uid'])) {
        $u = db_one('SELECT id,name,email,phone,role,status,session_version,mfa_enabled FROM users WHERE id=?', [(int)$_SESSION['uid']]);
        $valid = $u && $u['status'] === 'active'
            && isset($_SESSION['session_version']) && (int)$_SESSION['session_version'] === (int)$u['session_version']
            && (!in_array($u['role'], ['staff', 'admin'], true) || ((int)$u['mfa_enabled'] === 1 && !empty($_SESSION['mfa_ok']))
                || ((int)$u['mfa_enabled'] !== 1 && !empty($_SESSION['mfa_waived']) && staff_mfa_waived()));
        if ($valid) { $cache = $u; $_SESSION['role'] = $u['role']; }
        else {
            clear_auth_session();
            unset($_SESSION['order_grants'], $_SESSION['order_tokens']);
            session_regenerate_id(true);
        }
    }
    return $cache;
}
function is_staff() { $u = current_user(); return $u && in_array($u['role'], ['staff', 'admin'], true); }
function clear_auth_session() {
    unset($_SESSION['uid'], $_SESSION['role'], $_SESSION['session_version'], $_SESSION['mfa_ok'], $_SESSION['mfa_waived'], $_SESSION['auth_at'], $_SESSION['last_activity']);
}
function login_user($id, $mfaVerified = false) {
    $u = db_one('SELECT role,session_version,mfa_enabled FROM users WHERE id=? AND status=\'active\'', [(int)$id]);
    $privileged = $u && in_array($u['role'], ['staff', 'admin'], true);
    $waived = $privileged && !$mfaVerified && (int)$u['mfa_enabled'] !== 1 && staff_mfa_waived();
    if (!$u || ($privileged && !$waived && (!$mfaVerified || (int)$u['mfa_enabled'] !== 1))) throw new RuntimeException('MFA_REQUIRED');
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$id;
    $_SESSION['session_version'] = (int)$u['session_version'];
    $_SESSION['auth_at'] = time();
    $_SESSION['last_activity'] = time();
    if ($privileged && !$waived) $_SESSION['mfa_ok'] = true;
    if ($waived) $_SESSION['mfa_waived'] = true;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function logout_user() {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
}
function require_login() {
    if (!current_user()) {
        flash('info', 'Please sign in to continue.');
        redirect('login.php?next=' . rawurlencode(basename($_SERVER['SCRIPT_NAME'])));
    }
}
function require_role($roles) {
    $u = current_user();
    if (!$u) { redirect('login.php?next=' . rawurlencode('admin/index.php')); }
    if (!in_array($u['role'], (array)$roles, true)) {
        try { audit('access_denied', 'route:' . basename($_SERVER['SCRIPT_NAME'] ?? 'unknown'), 'role check failed'); } catch (Throwable $e) {}
        http_response_code(403); exit('Access denied.');
    }
}
// Throttling (brute-force protection)
function throttle_allowed($key, $max = 5, $minutes = 15) {
    $minutes = max(1, min(1440, (int)$minutes));
    $max = max(1, min(1000, (int)$max));
    $n = (int)db_val("SELECT COUNT(*) FROM login_attempts WHERE throttle_key=? AND created_at > (NOW() - INTERVAL $minutes MINUTE)", [$key]);
    return $n < $max;
}
function throttle_hit($key) {
    db_exec('INSERT INTO login_attempts (throttle_key) VALUES (?)', [substr((string)$key, 0, 120)]);
    if (random_int(1, 50) === 1) db_exec('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)');   // keep the table small
}
function throttle_clear($key) { db_exec('DELETE FROM login_attempts WHERE throttle_key=?', [$key]); }
function audit($action, $target = null, $detail = null) {
    $u = current_user();
    db_exec('INSERT INTO audit_log (user_id,action,target,detail,ip) VALUES (?,?,?,?,?)',
        [$u ? $u['id'] : null, $action, $target, $detail ? mb_substr($detail, 0, 500) : null, client_ip()]);
}
function password_material($password) { return hash('sha256', "AFRIX password prehash v1\0" . $password); }
function password_hash_secure($password) {
    return 'ph1$' . password_hash(password_material($password), PASSWORD_DEFAULT);
}
function password_verify_secure($password, $storedHash) {
    if (strpos((string)$storedHash, 'ph1$') === 0) return password_verify(password_material($password), substr($storedHash, 4));
    return password_verify($password, $storedHash); // Legacy hashes are rehashed after a successful login.
}
function password_rehash_needed($storedHash) {
    if (strpos((string)$storedHash, 'ph1$') !== 0) return true;
    return password_needs_rehash(substr($storedHash, 4), PASSWORD_DEFAULT);
}
function password_breach_check($password) {
    if (!function_exists('curl_init')) return null;
    $sha1 = strtoupper(sha1($password));
    $prefix = substr($sha1, 0, 5);
    $ch = curl_init('https://api.pwnedpasswords.com/range/' . $prefix);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 4,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => ['Add-Padding: true', 'User-Agent: AFRIX-password-policy/1.0'],
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($body) || $code !== 200) return null;
    $suffix = substr($sha1, 5);
    foreach (preg_split('/\r?\n/', trim($body)) as $entry) {
        $parts = explode(':', trim($entry), 2);
        if (count($parts) === 2 && hash_equals($suffix, strtoupper($parts[0]))) return ((int)$parts[1]) > 0;
    }
    return false;
}
// Password rules: min 12 chars, upper+lower+number+symbol, no leading/trailing spaces,
// must not include the user's name or email, and checked against HaveIBeenPwned.
function password_policy_error($password, $name = '', $email = '') {
    if (!is_string($password) || mb_strlen($password, 'UTF-8') < 12) return 'Use at least 12 characters for your password.';
    if (strlen($password) > 1024) return 'That password is too long (maximum 1,024 characters).';
    if ($password !== trim($password)) return 'Remove the spaces at the start or end of your password.';
    if (!preg_match('/\p{Lu}/u', $password)) return 'Add at least one capital letter (A-Z) to your password.';
    if (!preg_match('/\p{Ll}/u', $password)) return 'Add at least one small letter (a-z) to your password.';
    if (!preg_match('/\p{N}/u', $password)) return 'Add at least one number (0-9) to your password.';
    if (!preg_match('/[^\p{L}\p{N}\s]/u', $password)) return 'Add at least one symbol, such as ! @ # $ or %, to your password.';
    $lower = mb_strtolower($password, 'UTF-8');
    $local = strtolower((string)strstr((string)$email, '@', true));
    if (strlen($local) >= 4 && strpos($lower, $local) !== false) return 'Your password must not contain your email address.';
    foreach (preg_split('/\s+/u', mb_strtolower((string)$name, 'UTF-8')) as $part) {
        if (mb_strlen($part) >= 4 && strpos($lower, $part) !== false) return 'Your password must not contain your name.';
    }
    $common = ['password', 'qwerty', '123456', 'letmein', 'welcome', 'admin', 'iloveyou', 'monkey', 'dragon', 'football', 'abc123', 'afrix', 'juba'];
    foreach ($common as $w) if (strpos(preg_replace('/[^a-z0-9]/', '', $lower), $w) !== false && mb_strlen($password) < 16) return 'That password is too easy to guess. Try a longer phrase of unrelated words.';
    if (password_breach_check($password) === true) return 'This password has appeared in a known data breach. Please choose a different one.';
    // If the breach service cannot be reached the other rules still apply (the shop keeps working offline).
    return '';
}
function password_ok($p) { return password_policy_error($p) === ''; }
function confirm_password_for_user($userId, $password) {
    $key = 'reauth:' . (int)$userId . ':' . hash('sha256', client_ip());
    if (!throttle_allowed($key, 5, 15)) return false;
    $row = db_one('SELECT password_hash FROM users WHERE id=? AND status=\'active\'', [(int)$userId]);
    $ok = is_string($password) && strlen($password) <= 1024 && $row && password_verify_secure($password, $row['password_hash']);
    if ($ok) throttle_clear($key); else throttle_hit($key);
    return (bool)$ok;
}

// Creates a single-use account activation link (valid 24 hours) and emails it.
// Returns the link so that in development (email logs locally) the registration page can display it.
function send_activation_link($userId, $email, $name) {
    $raw = bin2hex(random_bytes(32));
    db_exec('DELETE FROM email_verifications WHERE user_id=? AND used_at IS NULL', [(int)$userId]);   // only the newest link works
    db_exec('INSERT INTO email_verifications (user_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 24 HOUR))', [(int)$userId, hash('sha256', $raw)]);
    $link = abs_url('verify.php?token=' . $raw);
    send_email($email, 'Activate your ' . cfg('site_name') . ' account',
        "Hello $name,\n\nThanks for creating an account. Open this link to activate it (valid for 24 hours, works once):\n\n$link\n\nIf you did not sign up, you can ignore this email and the account will not be activated.\n\n" . cfg('business_name'), null, (int)$userId);
    return $link;
}
// True only when email is being written to a local log instead of a real inbox (development mode).
function dev_mailbox_visible() {
    return cfg('env') === 'development' && cfg('notify.email.driver', 'log') === 'log' && in_array(client_ip(), ['127.0.0.1', '::1'], true);
}
