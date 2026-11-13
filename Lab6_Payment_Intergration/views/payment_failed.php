<?php
// views/payment_failed.php - Payment failure page
// Shows when payment verification fails or user cancels.

require_once __DIR__ . '/../core/core.php';

$pageTitle  = 'Payment Failed — Shoppn';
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
        <span>Payment Failed</span>
    </nav>

    <!-- Failure Banner -->
    <div class="failure-banner">
        <div class="failure-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <circle cx="12" cy="12" r="10"/>
                <line x1="15" y1="9" x2="9" y2="15"/>
                <line x1="9" y1="9" x2="15" y2="15"/>
            </svg>
        </div>
        <h1 class="failure-title">Payment Failed</h1>
        <p class="failure-subtitle">We couldn't process your payment. Please try again or contact support.</p>
    </div>

    <?php if ($flashError): ?>
        <div class="store-alert store-alert-error" style="max-width: 600px; margin: 0 auto 2rem">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/>
                <line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
            </svg>
            <?php echo htmlspecialchars($flashError); ?>
        </div>
    <?php endif; ?>

    <!-- Failure Details -->
    <div class="failure-container">

        <div class="failure-card">
            <h2 class="failure-card-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                What Happened?
            </h2>
            <ul class="failure-list">
                <li>Your payment was not completed or was cancelled</li>
                <li>Payment verification failed with the payment provider</li>
                <li>There was a temporary connection issue</li>
                <li>Your cart items are still saved — nothing has been lost</li>
            </ul>
        </div>

        <div class="failure-card">
            <h2 class="failure-card-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 11l3 3L22 4"/>
                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                </svg>
                What To Do Next
            </h2>
            <div class="failure-actions">
                <a href="<?php echo $base; ?>views/cart.php" class="btn-store btn-store-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.57l1.65-8.42H6"/>
                    </svg>
                    View Your Cart
                </a>
                <a href="<?php echo $base; ?>views/checkout.php" class="btn-store btn-store-outline">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-1.6 8M17 13l1.6 8"/>
                        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                    </svg>
                    Try Checkout Again
                </a>
            </div>
        </div>

        <div class="failure-card">
            <h2 class="failure-card-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                </svg>
                Need Help?
            </h2>
            <p class="failure-help-text">
                If you were charged but received this error, please don't worry. Contact our support team 
                with your payment reference and we'll resolve it immediately.
            </p>
            <div class="failure-contact">
                <div>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                        <polyline points="22,6 12,13 2,6"/>
                    </svg>
                    <span>support@shoppn.com</span>
                </div>
                <div>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                    </svg>
                    <span>+233 55 123 4567</span>
                </div>
            </div>
        </div>

        <div class="failure-home-link">
            <a href="<?php echo $base; ?>index.php">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="19" y1="12" x2="5" y2="12"/>
                    <polyline points="12 19 5 12 12 5"/>
                </svg>
                Back to Home
            </a>
        </div>

    </div>

</main>

<?php include __DIR__ . '/layout/footer.php'; ?>
