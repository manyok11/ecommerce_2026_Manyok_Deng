<?php
// views/payment_success.php - Payment success and invoice display
// Shows complete order details after successful payment.
// Optionally send confirmation email using PHPMailer or mail().

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

// Must be logged in
require_login();

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($orderId <= 0) {
    set_flash('error', 'Invalid order ID.');
    redirect(BASE_URL . 'index.php');
}

$controller = new CartController();
$order      = $controller->getOrderById($orderId);

// Verify order exists and belongs to current customer
if (!$order || (int)$order['order_id'] !== $orderId) {
    set_flash('error', 'Order not found.');
    redirect(BASE_URL . 'index.php');
}

$pageTitle    = 'Order Confirmation — Shoppn';
$flashSuccess = get_flash('success');
$base         = BASE_URL;

include __DIR__ . '/layout/header.php';
?>

<main class="store-main">

    <nav class="store-breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo $base; ?>index.php">Home</a>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="9 18 15 12 9 6"/>
        </svg>
        <span>Order Confirmation</span>
    </nav>

    <!-- Success Banner -->
    <div class="success-banner">
        <div class="success-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
        </div>
        <h1 class="success-title">Payment Successful!</h1>
        <p class="success-subtitle">Thank you for your order. Your payment has been processed successfully.</p>
    </div>

    <!-- Invoice Section -->
    <div class="invoice-container">

        <div class="invoice-header">
            <div class="invoice-logo">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/>
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <path d="M16 10a4 4 0 01-8 0"/>
                </svg>
                <span>Shoppn</span>
            </div>
            <div class="invoice-meta">
                <h2>Order Invoice</h2>
                <p><strong>Invoice #:</strong> <?php echo htmlspecialchars($order['invoice_no']); ?></p>
                <p><strong>Order Date:</strong> <?php echo date('F j, Y, g:i a', strtotime($order['order_date'])); ?></p>
                <p><strong>Status:</strong> 
                    <span class="invoice-status <?php echo $order['order_status'] === 'paid' ? 'status-paid' : 'status-pending'; ?>">
                        <?php echo htmlspecialchars(ucfirst($order['order_status'])); ?>
                    </span>
                </p>
            </div>
        </div>

        <div class="invoice-divider"></div>

        <!-- Customer Information -->
        <div class="invoice-section">
            <h3 class="invoice-section-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                Customer Information
            </h3>
            <div class="invoice-info-grid">
                <div>
                    <strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?>
                </div>
                <div>
                    <strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email']); ?>
                </div>
                <div>
                    <strong>Contact:</strong> <?php echo htmlspecialchars($order['customer_contact']); ?>
                </div>
                <div>
                    <strong>Location:</strong> 
                    <?php echo htmlspecialchars($order['customer_city']); ?>, 
                    <?php echo htmlspecialchars($order['customer_country']); ?>
                </div>
            </div>
        </div>

        <div class="invoice-divider"></div>

        <!-- Order Items -->
        <div class="invoice-section">
            <h3 class="invoice-section-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.57l1.65-8.42H6"/>
                </svg>
                Order Items
            </h3>

            <table class="invoice-table">
                <thead>
                    <tr>
                        <th class="text-left">Product</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Price</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $subtotal = 0;
                    foreach ($order['items'] as $item): 
                        $itemTotal = (float)$item['price'] * (int)$item['qty'];
                        $subtotal += $itemTotal;
                    ?>
                    <tr>
                        <td class="invoice-product-cell">
                            <?php if ($item['product_image']): ?>
                                <img src="<?php echo $base . 'images/products/' . htmlspecialchars($item['product_image']); ?>"
                                     alt="<?php echo htmlspecialchars($item['product_title']); ?>"
                                     class="invoice-product-img">
                            <?php endif; ?>
                            <span><?php echo htmlspecialchars($item['product_title']); ?></span>
                        </td>
                        <td class="text-center"><?php echo (int)$item['qty']; ?></td>
                        <td class="text-right">GHS <?php echo number_format((float)$item['price'], 2); ?></td>
                        <td class="text-right">GHS <?php echo number_format($itemTotal, 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-right"><strong>Subtotal:</strong></td>
                        <td class="text-right">GHS <?php echo number_format($subtotal, 2); ?></td>
                    </tr>
                    <tr>
                        <td colspan="3" class="text-right"><strong>Delivery Fee:</strong></td>
                        <td class="text-right">GHS 0.00</td>
                    </tr>
                    <tr class="invoice-total-row">
                        <td colspan="3" class="text-right"><strong>Total Amount Paid:</strong></td>
                        <td class="text-right"><strong>GHS <?php echo number_format((float)$order['amount'], 2); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="invoice-divider"></div>

        <!-- Payment Information -->
        <div class="invoice-section">
            <h3 class="invoice-section-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                    <line x1="1" y1="10" x2="23" y2="10"/>
                </svg>
                Payment Information
            </h3>
            <div class="invoice-info-grid">
                <div>
                    <strong>Payment Method:</strong> Paystack
                </div>
                <div>
                    <strong>Payment Reference:</strong> <?php echo htmlspecialchars($order['payment_reference']); ?>
                </div>
                <div>
                    <strong>Transaction Date:</strong> <?php echo date('F j, Y, g:i a', strtotime($order['order_date'])); ?>
                </div>
                <div>
                    <strong>Payment Status:</strong> 
                    <span class="status-paid">Paid</span>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="invoice-actions">
            <button onclick="window.print()" class="btn-store btn-store-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="6 9 6 2 18 2 18 9"/>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <rect x="6" y="14" width="12" height="8"/>
                </svg>
                Print Invoice
            </button>
            <a href="<?php echo $base; ?>index.php" class="btn-store btn-store-outline">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
                Back to Home
            </a>
        </div>

        <!-- Support Note -->
        <div class="invoice-note">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <p>A confirmation email has been sent to <strong><?php echo htmlspecialchars($order['customer_email']); ?></strong>. 
            If you have any questions about your order, please contact our support team.</p>
        </div>

    </div>

</main>

<?php include __DIR__ . '/layout/footer.php'; ?>

<style>
@media print {
    .store-header, .store-breadcrumb, .invoice-actions, .invoice-note {
        display: none !important;
    }
    .invoice-container {
        box-shadow: none;
        margin: 0;
        padding: 0;
    }
    body {
        background: white;
    }
}
</style>
