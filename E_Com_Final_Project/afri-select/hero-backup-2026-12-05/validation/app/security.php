<?php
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
function password_policy_error($password) {
    if (!is_string($password) || mb_strlen($password, 'UTF-8') < 12 || strlen($password) > 1024) {
        return 'Use at least 12 characters. Long passphrases up to 1,024 bytes are accepted.';
    }
    $breached = password_breach_check($password);
    if ($breached === true) return 'Choose a password that has not appeared in known data breaches.';
    if ($breached === null) return 'We cannot check breached passwords right now. Please try again shortly.';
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
