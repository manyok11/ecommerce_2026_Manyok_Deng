<?php
// views/payment.php - Payment page with Paystack integration
// Customer initiates payment via Paystack Inline JS.
// On success, redirect to process_payment_action.php with the reference.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

// Must be logged in
require_login();

// CSRF verification for POST from checkout.php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
}

$pageTitle  = 'Payment — Shoppn';
$controller = new CartController();
$ip         = get_ip();
$items      = $controller->getCartItems($ip);
$total      = $controller->getCartTotal($ip);

// If cart is empty, redirect
if (empty($items)) {
    set_flash('error', 'Your cart is empty.');
    redirect(BASE_URL . 'views/cart.php');
}

// Amount validation
$amount = isset($_POST['amount']) ? (float)$_POST['amount'] : $total;
if (abs($amount - $total) > 0.01) {
    set_flash('error', 'Cart total mismatch. Please try again.');
    redirect(BASE_URL . 'views/checkout.php');
}

$customerEmail = $_SESSION['customer_email'] ?? '';
$customerName  = $_SESSION['customer_name'] ?? '';

// Paystack Public Key — REPLACE WITH YOUR ACTUAL KEY
// For testing: pk_test_... — For production: pk_live_...
$paystackPublicKey = 'pk_test_f1b25ab31d92901cc95c66e9d44d126c1018a1f4';

$flashError = get_flash('error');
$base       = BASE_URL;

include __DIR__ . '/layout/header.php';
?>

<main class="store-main">

    <nav class="store-breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo $base; ?>index.php">Home</a>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="9 18 15 12 9 6"/>
        </svg>
        <a href="<?php echo $base; ?>views/cart.php">Cart</a>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="9 18 15 12 9 6"/>
        </svg>
        <a href="<?php echo $base; ?>views/checkout.php">Checkout</a>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="9 18 15 12 9 6"/>
        </svg>
        <span>Payment</span>
    </nav>

    <h1 class="cart-heading">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
            <line x1="1" y1="10" x2="23" y2="10"/>
        </svg>
        Complete Payment
    </h1>

    <?php if ($flashError): ?>
        <div class="store-alert store-alert-error">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/>
                <line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
            </svg>
            <?php echo htmlspecialchars($flashError); ?>
        </div>
    <?php endif; ?>

    <div class="payment-layout">

        <div class="payment-section">
            <div class="payment-card">
                <h2 class="payment-card-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.57l1.65-8.42H6"/>
                    </svg>
                    Order Summary
                </h2>

                <div class="payment-items">
                    <?php foreach ($items as $item): ?>
                    <div class="payment-item">
                        <div class="payment-item-info">
                            <span class="payment-item-title">
                                <?php echo htmlspecialchars($item['product_title']); ?>
                            </span>
                            <span class="payment-item-meta">
                                Qty: <?php echo (int)$item['qty']; ?>
                            </span>
                        </div>
                        <span class="payment-item-price">
                            GHS <?php echo number_format((float)$item['product_price'] * (int)$item['qty'], 2); ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="payment-divider"></div>

                <div class="payment-total">
                    <span>Total Amount</span>
                    <span class="payment-total-amount">GHS <?php echo number_format($total, 2); ?></span>
                </div>

                <div class="payment-info-box">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="12"/>
                        <line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <p>You will be redirected to Paystack's secure payment gateway.</p>
                </div>
            </div>
        </div>

        <div class="payment-action-section">
            <div class="payment-card">
                <h2 class="payment-card-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                        <line x1="1" y1="10" x2="23" y2="10"/>
                    </svg>
                    Payment Method
                </h2>

                <div class="payment-method-box">
                    <div class="payment-method-logo">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/>
                        </svg>
                    </div>
                    <div>
                        <strong>Paystack</strong>
                        <p>Secure payment with card, mobile money, or bank transfer</p>
                    </div>
                </div>

                <button type="button" 
                        class="btn-store btn-store-primary payment-btn"
                        onclick="payWithPaystack()"
                        id="payButton">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    Pay GHS <?php echo number_format($total, 2); ?> Now
                </button>

                <div class="payment-secure">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    <span>256-bit SSL Encrypted</span>
                </div>

                <a href="<?php echo $base; ?>views/checkout.php" 
                   class="btn-store btn-store-ghost"
                   style="width:100%;justify-content:center;margin-top:1rem">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="19" y1="12" x2="5" y2="12"/>
                        <polyline points="12 19 5 12 12 5"/>
                    </svg>
                    Back to Checkout
                </a>
            </div>
        </div>

    </div>

</main>

<?php include __DIR__ . '/layout/footer.php'; ?>

<!-- Paystack Inline JS -->
<script src="https://js.paystack.co/v1/inline.js"></script>

<script>
// Initialize Paystack payment
function payWithPaystack() {
    const button = document.getElementById('payButton');
    button.disabled = true;
    button.innerHTML = `
        <svg class="spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"/>
        </svg>
        Processing...
    `;

    const handler = PaystackPop.setup({
        key: '<?php echo htmlspecialchars($paystackPublicKey); ?>',
        email: '<?php echo htmlspecialchars($customerEmail); ?>',
        amount: <?php echo (int)($total * 100); ?>, // Amount in pesewas/kobo
        currency: 'GHS', // GHS for Ghana Cedis
        ref: 'PAY-' + Math.floor((Math.random() * 1000000000) + 1), // Generate reference
        metadata: {
            custom_fields: [
                {
                    display_name: "Customer Name",
                    variable_name: "customer_name",
                    value: '<?php echo htmlspecialchars($customerName); ?>'
                }
            ]
        },
        callback: function(response) {
            // Payment successful — redirect to process_payment_action.php
            window.location.href = '<?php echo $base; ?>actions/process_payment_action.php?reference=' + 
                                   encodeURIComponent(response.reference);
        },
        onCancel: function() {
            // Payment cancelled by user
            button.disabled = false;
            button.innerHTML = `
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                Pay GHS <?php echo number_format($total, 2); ?> Now
            `;
            alert('Payment cancelled. Your cart items are still saved.');
        }
    });

    handler.openIframe();
}
</script>

<style>
.spinner {
    animation: spin 1s linear infinite;
    width: 20px;
    height: 20px;
    display: inline-block;
    vertical-align: middle;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>
