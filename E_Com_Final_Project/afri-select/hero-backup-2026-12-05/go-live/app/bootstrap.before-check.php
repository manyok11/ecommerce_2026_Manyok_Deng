<?php
// AI use (CS442 Task 1.4): AI-assisted file. Code generated and/or refined with Claude (Anthropic) under the student's direction; requirements, review and testing by the student. See AI_DECLARATION.md.
define('APP_ROOT', dirname(__DIR__));
$cfgFile = __DIR__ . '/config.php';
if (!is_file($cfgFile)) { http_response_code(500); exit('Missing app/config.php - copy app/config.sample.php to app/config.php and edit it.'); }
$CONFIG = require $cfgFile;

error_reporting(E_ALL);
require_once __DIR__ . '/errors.php';   // input guard + error safety net (never shows raw PHP errors)
date_default_timezone_set($CONFIG['timezone'] ?? 'UTC');

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/validate.php';
require_once __DIR__ . '/ai_declaration.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/mfa.php';
if (($CONFIG['env'] ?? 'production') === 'production') {
    $missing = [];
    foreach (['SITE_URL', 'DATABASE_USER', 'DATABASE_PASSWORD', 'MFA_ENCRYPTION_KEY'] as $envName) {
        $value = getenv($envName);
        if (!is_string($value) || $value === '') $missing[] = $envName;
    }
    $mfaKey = getenv('MFA_ENCRYPTION_KEY');
    if (!is_string($mfaKey) || !preg_match('/^[a-f0-9]{64}$/i', $mfaKey)) $missing[] = 'valid MFA_ENCRYPTION_KEY';
    if (strpos((string)($CONFIG['site_url'] ?? ''), 'https://') !== 0) $missing[] = 'HTTPS SITE_URL';
    if (($CONFIG['payment_mode'] ?? '') !== 'paystack' || !getenv('PAYSTACK_SECRET_KEY')) $missing[] = 'PAYSTACK_SECRET_KEY and PAYMENT_MODE=paystack';
    if (!function_exists('openssl_encrypt')) $missing[] = 'OpenSSL extension';
    if ($missing) {
        error_log('Production configuration incomplete: ' . implode(', ', array_unique($missing)));
        http_response_code(500);
        exit('Application configuration is incomplete.');
    }
}
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/features.php';
require_once __DIR__ . '/notify.php';
require_once __DIR__ . '/orders.php';
require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/views.php';

if (($CONFIG['env'] ?? 'production') === 'production' && !is_https()) {
    $request = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = base_path();
    if ($base !== '' && ($request === $base || strpos($request, $base . '/') === 0)) $request = substr($request, strlen($base));
    $secureUrl = rtrim((string)cfg('site_url'), '/') . '/' . ltrim($request, '/');
    $query = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
    if ($query !== null && $query !== '') $secureUrl .= '?' . $query;
    header('Location: ' . $secureUrl, true, 308);
    exit;
}
if (defined('NO_SESSION')) { $_SESSION = []; } else { secure_session_start(); }
send_security_headers();
