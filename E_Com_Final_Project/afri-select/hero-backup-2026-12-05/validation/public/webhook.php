<?php
// Paystack webhook. Set this URL in your Paystack dashboard. Verified with HMAC-SHA512 of the RAW body.
define('NO_SESSION', true);
require __DIR__ . '/../app/bootstrap.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); exit('method not allowed'); }
$raw = file_get_contents('php://input');
$sig = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
$secret = (string)cfg('paystack.secret_key');
if (strlen($raw) > 1048576) { http_response_code(413); exit('payload too large'); }
if ($secret === '' || !is_string($sig) || !preg_match('/^[a-f0-9]{128}$/i', $sig) || !hash_equals(hash_hmac('sha512', $raw, $secret), strtolower($sig))) {
    http_response_code(401); exit('invalid signature');
}
$evt = json_decode($raw, true, 32);
if (is_array($evt) && ($evt['event'] ?? '') === 'charge.success' && !empty($evt['data']['reference'])) {
    payment_verify_and_mark((string)$evt['data']['reference']);   // re-verifies with Paystack before marking paid
}
http_response_code(200); echo 'ok';
