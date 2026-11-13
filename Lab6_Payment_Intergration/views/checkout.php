<?php
// views/checkout.php - Checkout page
// Customer reviews their order and confirms before proceeding to payment.
// Must be logged in to checkout — guests are redirected to login.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

// Must be logged in to checkout
require_login();

$pageTitle  = 'Checkout — Shoppn';
$controller = new CartController();
$ip         = get_ip();
$items      = $controller->getCartItems($ip);
$total      = $controller->getCartTotal($ip);

// If cart is empty, redirect to cart page
if (empty($items)) {
    set_flash('error', 'Your cart is empty. Add some products before checkout.');
    redirect(BASE_URL . 'views/cart.php');
}

// Get customer info
require_once __DIR__ . '/../controllers/CustomerController.php';
$customerCtrl = new CustomerController();
$customer     = $customerCtrl->getCustomerById($_SESSION['customer_id']);

$flashSuccess = get_flash('success');
$flashError   = get_flash('error');
$base         = BASE_URL;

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
        <span>Checkout</span>
    </nav>

    <h1 class="cart-heading">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
            <line x1="1" y1="10" x2="23" y2="10"/>
        </svg>
        Checkout
    </h1>

    <?php if ($flashSuccess): ?>
        <div class="store-alert store-alert-success">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
            <?php echo htmlspecialchars($flashSuccess); ?>
        </div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="store-alert store-alert-error">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/>
                <line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
            </svg>
            <?php echo htmlspecialchars($flashError); ?>
        </div>
    <?php endif; ?>

    <div class="checkout-layout">

        <!-- Order Review -->
        <div class="checkout-section">
            <h2 class="checkout-section-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.57l1.65-8.42H6"/>
                </svg>
                Order Review
            </h2>

            <div class="checkout-items">
                <?php foreach ($items as $item): 
                    $subtotal = (float)$item['product_price'] * (int)$item['qty'];
                ?>
                <div class="checkout-item">
                    <div class="checkout-item-image">
                        <?php if ($item['product_image']): ?>
                            <img src="<?php echo $base . 'images/products/' . htmlspecialchars($item['product_image']); ?>"
                                 alt="<?php echo htmlspecialchars($item['product_title']); ?>">
                        <?php else: ?>
                            <div class="checkout-item-placeholder">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <polyline points="21 15 16 10 5 21"/>
                                </svg>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="checkout-item-details">
                        <h3><?php echo htmlspecialchars($item['product_title']); ?></h3>
                        <p class="checkout-item-meta">
                            Qty: <?php echo (int)$item['qty']; ?> × 
                            GHS <?php echo number_format((float)$item['product_price'], 2); ?>
                        </p>
                    </div>
                    <div class="checkout-item-price">
                        GHS <?php echo number_format($subtotal, 2); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Billing & Delivery Info -->
            <div class="checkout-customer-info">
                <h3 class="checkout-info-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    Delivery Information
                </h3>
                <div class="checkout-info-grid">
                    <div class="checkout-info-item">
                        <strong>Name:</strong>
                        <?php echo htmlspecialchars($customer['customer_name'] ?? 'N/A'); ?>
                    </div>
                    <div class="checkout-info-item">
                        <strong>Email:</strong>
                        <?php echo htmlspecialchars($customer['customer_email'] ?? 'N/A'); ?>
                    </div>
                    <div class="checkout-info-item">
                        <strong>Contact:</strong>
                        <?php echo htmlspecialchars($customer['customer_contact'] ?? 'N/A'); ?>
                    </div>
                    <div class="checkout-info-item">
                        <strong>Location:</strong>
                        <?php echo htmlspecialchars($customer['customer_city'] ?? 'N/A'); ?>, 
                        <?php echo htmlspecialchars($customer['customer_country'] ?? 'N/A'); ?>
                    </div>
                </div>
                <a href="<?php echo $base; ?>views/account/edit_account.php" class="checkout-edit-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                    Edit Information
                </a>
            </div>

        </div>

        <!-- Order Summary & Payment -->
        <div class="checkout-summary-card">
            <h2 class="checkout-summary-title">Order Summary</h2>

            <div class="checkout-summary-row">
                <span>Subtotal (<?php echo count($items); ?> items)</span>
                <span>GHS <?php echo number_format($total, 2); ?></span>
            </div>
            <div class="checkout-summary-row">
                <span>Delivery Fee</span>
                <span>GHS 0.00</span>
            </div>
            <div class="checkout-summary-divider"></div>
            <div class="checkout-summary-total">
                <span>Total Amount</span>
                <span>GHS <?php echo number_format($total, 2); ?></span>
            </div>

            <form method="POST" action="<?php echo $base; ?>views/payment.php" class="checkout-form">
                <input type="hidden" name="csrf_token" 
                       value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="amount" 
                       value="<?php echo number_format($total, 2, '.', ''); ?>">
                
                <button type="submit" class="btn-store btn-store-primary checkout-pay-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                        <line x1="1" y1="10" x2="23" y2="10"/>
                    </svg>
                    Proceed to Payment
                </button>
            </form>

            <div class="checkout-secure-notice">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <div>
                    <strong>Secure Checkout</strong>
                    <p>Your payment information is encrypted and secure</p>
                </div>
            </div>

            <a href="<?php echo $base; ?>views/cart.php" class="btn-store btn-store-ghost" 
               style="width:100%;justify-content:center;margin-top:1rem">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="19" y1="12" x2="5" y2="12"/>
                    <polyline points="12 19 5 12 12 5"/>
                </svg>
                Back to Cart
            </a>
        </div>

    </div>

</main>

<?php include __DIR__ . '/layout/footer.php'; ?>
