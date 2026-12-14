<?php
require __DIR__ . '/../app/bootstrap.php';
$msg = '';
if (is_post()) {
    csrf_verify();
    $ref = strtoupper(clean_text($_POST['ref'] ?? '', 30)); $email = strtolower(clean_text($_POST['email'] ?? '', 190));
    $key = 'track:' . client_ip();
    if (!throttle_allowed($key, 10, 15)) { $msg = 'Too many attempts. Please try again in a few minutes.'; }
    else {
        $o = order_by_ref($ref);
        if ($o && hash_equals(strtolower($o['email']), $email)) { $_SESSION['order_grants'][$o['id']] = true; redirect('order.php?ref=' . rawurlencode($o['order_ref'])); }
        throttle_hit($key);
        try { audit('order_tracking_failure', 'reference_sha256:' . substr(hash('sha256', $ref), 0, 16), 'reference/email pair did not match'); } catch (Throwable $e) {}
        $msg = 'We could not find an order matching those details.';   // same message whether ref or email was wrong
    }
}
page_header('Track an order', 'track'); ?>
<div class="card panel auth"><h1>Track an order</h1><p>Enter your order reference and the email used at checkout.</p>
<?php if ($msg): ?><div class="flash flash-error"><?= e($msg) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<div class="field"><label for="ref">Order reference</label><input id="ref" name="ref" type="text" placeholder="AFR-261203-ABC123" required></div>
<div class="field"><label for="email">Email</label><input id="email" name="email" type="email" required></div>
<button class="btn btn-primary btn-block" type="submit">Track order</button></form></div>
<?php page_footer();
