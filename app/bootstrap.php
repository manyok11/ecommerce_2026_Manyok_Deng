<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/bootstrap.php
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
    // Values may come from environment variables or straight from app/config.php (shared hosting).
    $missing = [];
    $siteUrl = (string)($CONFIG['site_url'] ?? '');
    $siteHost = strtolower((string)parse_url($siteUrl, PHP_URL_HOST));
    $localRehearsal = in_array($siteHost, ['localhost', '127.0.0.1'], true);   // production rehearsal on your own computer
    if ($siteUrl === '' || (strpos($siteUrl, 'https://') !== 0 && !$localRehearsal)) $missing[] = 'HTTPS site_url';
    if (($CONFIG['db']['user'] ?? '') === '' || ($CONFIG['db']['pass'] ?? '') === '') $missing[] = 'database user and password';
    if (mfa_encryption_key() === null) $missing[] = 'valid mfa_encryption_key (64 hex characters)';
    if (($CONFIG['payment_mode'] ?? '') !== 'paystack' || ($CONFIG['paystack']['secret_key'] ?? '') === '') $missing[] = 'paystack secret_key and payment_mode=paystack';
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

// Force HTTPS in production (skipped only for a local rehearsal whose site_url is http://localhost).
if (($CONFIG['env'] ?? 'production') === 'production' && !is_https() && strpos((string)($CONFIG['site_url'] ?? ''), 'https://') === 0) {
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
