<?php
// actions/process_payment_action.php
// Verifies the Paystack transaction server-side before recording the order.
// CRITICAL SECURITY: Never trust client-side success callbacks alone.
// Always verify payment via Paystack's API before marking an order as paid.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

// Must be logged in
require_login();

// GET the payment reference from Paystack callback
$reference = $_GET['reference'] ?? '';

if (empty($reference)) {
    set_flash('error', 'Invalid payment reference.');
    redirect(BASE_URL . 'views/cart.php');
}

// Sanitize reference
$reference = trim(strip_tags($reference));

// Get cart details before verification
$ip         = get_ip();
$controller = new CartController();
$cartTotal  = $controller->getCartTotal($ip);
$cartItems  = $controller->getCartItems($ip);

if (empty($cartItems)) {
    set_flash('error', 'Your cart is empty.');
    redirect(BASE_URL . 'views/cart.php');
}

// ---------- STEP 1: Verify transaction with Paystack API ----------

// Paystack Secret Key — REPLACE WITH YOUR ACTUAL SECRET KEY
// NEVER commit this to a public repository — use environment variables in production
$paystackSecretKey = 'sk_test_ed62106d9ad0c7162e2a2b6c1cb626910986e52c';

$url = 'https://api.paystack.co/transaction/verify/' . urlencode($reference);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $paystackSecretKey
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    log_error('Paystack API request failed', [
        'reference' => $reference,
        'http_code' => $httpCode,
        'response'  => $response
    ]);
    set_flash('error', 'Payment verification failed. Please contact support.');
    redirect(BASE_URL . 'views/payment_failed.php');
}

$result = json_decode($response, true);

// Check if verification was successful
if (!$result || !isset($result['status']) || $result['status'] !== true) {
    log_error('Paystack verification returned false', [
        'reference' => $reference,
        'result'    => $result
    ]);
    set_flash('error', 'Payment verification failed. Please contact support if you were charged.');
    redirect(BASE_URL . 'views/payment_failed.php');
}

$data = $result['data'] ?? [];

// Verify transaction status is 'success'
if (($data['status'] ?? '') !== 'success') {
    set_flash('error', 'Payment was not successful. Status: ' . ($data['status'] ?? 'unknown'));
    redirect(BASE_URL . 'views/payment_failed.php');
}

// Verify amount matches (Paystack returns amount in kobo/pesewas)
$paidAmount    = (float)($data['amount'] ?? 0) / 100;
$expectedAmount = $cartTotal;

if (abs($paidAmount - $expectedAmount) > 0.01) {
    log_error('Payment amount mismatch', [
        'reference'      => $reference,
        'paid_amount'    => $paidAmount,
        'expected_amount' => $expectedAmount
    ]);
    set_flash('error', 'Payment amount verification failed. Please contact support.');
    redirect(BASE_URL . 'views/payment_failed.php');
}

// ---------- STEP 2: Record the order in the database ----------

$customerId = (int)$_SESSION['customer_id'];
$orderId    = $controller->processPayment($customerId, $ip, $reference, $paidAmount);

if (!$orderId) {
    log_error('Order recording failed after successful payment', [
        'reference'   => $reference,
        'customer_id' => $customerId,
        'amount'      => $paidAmount
    ]);
    set_flash('error', 'Payment received but order recording failed. Please contact support with reference: ' . $reference);
    redirect(BASE_URL . 'views/payment_failed.php');
}

// ---------- SUCCESS — Redirect to invoice page ----------

// Success flash removed - page already shows success message visually
log_error('Order completed successfully', [
    'order_id'    => $orderId,
    'reference'   => $reference,
    'customer_id' => $customerId,
    'amount'      => $paidAmount
]);

redirect(BASE_URL . 'views/payment_success.php?order_id=' . $orderId);
