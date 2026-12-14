<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/mfa.php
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
function mfa_encryption_key() {
    $raw = getenv('MFA_ENCRYPTION_KEY');
    // Shared hosting often cannot set environment variables, so app/config.php may hold the key instead.
    if (!is_string($raw) || $raw === '') $raw = (string)cfg('mfa_encryption_key', '');
    if ((!is_string($raw) || $raw === '') && cfg('env') === 'development') {
        $dir = APP_ROOT . '/storage';
        $file = $dir . '/mfa.key';
        if (is_file($file)) $raw = trim((string)file_get_contents($file));
        else {
            if (!is_dir($dir) && !@mkdir($dir, 0700, true)) return null;
            $raw = bin2hex(random_bytes(32));
            if (@file_put_contents($file, $raw, LOCK_EX) === false) return null;
            @chmod($file, 0600);
        }
    }
    if (!is_string($raw) || !preg_match('/^[a-f0-9]{64}$/i', $raw)) return null;
    return hex2bin($raw);
}
function mfa_encrypt_secret($secret) {
    $key = mfa_encryption_key();
    if (!$key || !function_exists('openssl_encrypt')) throw new RuntimeException('MFA_ENCRYPTION_KEY must be a 32-byte hexadecimal environment variable.');
    $nonce = random_bytes(12); $tag = '';
    $cipher = openssl_encrypt($secret, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag, 'AFRIX-MFA:v1', 16);
    if ($cipher === false) throw new RuntimeException('Could not protect the MFA secret.');
    return base64_encode("\x01" . $nonce . $tag . $cipher);
}
function mfa_decrypt_secret($encoded) {
    $key = mfa_encryption_key();
    $raw = base64_decode((string)$encoded, true);
    if (!$key || !$raw || strlen($raw) < 30 || $raw[0] !== "\x01") return null;
    $secret = openssl_decrypt(substr($raw, 29), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 1, 12), substr($raw, 13, 16), 'AFRIX-MFA:v1');
    return is_string($secret) ? $secret : null;
}
function mfa_base32_encode($data) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; $out = '';
    foreach (str_split($data) as $char) $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
    foreach (str_split($bits, 5) as $chunk) $out .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
    return $out;
}
function mfa_base32_decode($encoded) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; $out = '';
    foreach (str_split(strtoupper(rtrim((string)$encoded, '='))) as $char) {
        $value = strpos($alphabet, $char);
        if ($value === false) return '';
        $bits .= str_pad(decbin($value), 5, '0', STR_PAD_LEFT);
    }
    foreach (str_split($bits, 8) as $chunk) if (strlen($chunk) === 8) $out .= chr(bindec($chunk));
    return $out;
}
function mfa_totp_code($secret, $counter) {
    $key = mfa_base32_decode($secret);
    if ($key === '') return '';
    $hash = hash_hmac('sha1', pack('N2', 0, $counter), $key, true);
    $offset = ord($hash[19]) & 0x0f;
    $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;
    return str_pad((string)($number % 1000000), 6, '0', STR_PAD_LEFT);
}
function mfa_totp_counter($secret, $code, $time = null, $lastCounter = -1) {
    if (!preg_match('/^[0-9]{6}$/', (string)$code)) return null;
    $counter = (int)floor(($time ?? time()) / 30);
    for ($drift = -1; $drift <= 1; $drift++) {
        $candidate = $counter + $drift;
        if ($candidate > $lastCounter && hash_equals(mfa_totp_code($secret, $candidate), $code)) return $candidate;
    }
    return null;
}
function mfa_totp_valid($secret, $code, $time = null) {
    return mfa_totp_counter($secret, $code, $time) !== null;
}
function mfa_recovery_codes_create($userId) {
    db_exec('DELETE FROM mfa_recovery_codes WHERE user_id=?', [$userId]);
    $codes = [];
    for ($i = 0; $i < 8; $i++) {
        $code = strtoupper(bin2hex(random_bytes(10)));
        db_exec('INSERT INTO mfa_recovery_codes (user_id,code_hash) VALUES (?,?)', [$userId, hash('sha256', $code)]);
        $codes[] = $code;
    }
    return $codes;
}
function mfa_recovery_code_consume($userId, $code) {
    $code = strtoupper(preg_replace('/[^a-f0-9]/i', '', (string)$code));
    if (strlen($code) !== 20) return false;
    return db_exec('UPDATE mfa_recovery_codes SET used_at=NOW() WHERE user_id=? AND code_hash=? AND used_at IS NULL', [$userId, hash('sha256', $code)]) === 1;
}
