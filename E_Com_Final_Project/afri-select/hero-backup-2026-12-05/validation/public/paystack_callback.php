<?php
require __DIR__ . '/../app/bootstrap.php';
header('Cache-Control: no-store, private');
$ref = clean_text(is_post() ? ($_POST['reference'] ?? '') : ($_GET['reference'] ?? $_GET['trxref'] ?? ''), 60);
$pay = $ref ? db_one('SELECT p.reference,p.provider,o.order_ref,o.id oid FROM payments p JOIN orders o ON o.id=p.order_id WHERE p.reference=?', [$ref]) : null;
if (!$pay || $pay['provider'] !== 'paystack') { http_response_code(404); exit('Payment not found.'); }
if (is_post()) {
    csrf_verify();
    $pk = 'paycheck:' . client_ip();
    if (!throttle_allowed($pk, 12, 10)) { flash('info', 'Please wait a few minutes before checking again.'); redirect('order.php?ref=' . rawurlencode($pay['order_ref']) . (($t = $_SESSION['order_tokens'][$pay['order_ref']] ?? '') ? '&t=' . rawurlencode($t) : '')); }
    throttle_hit($pk);
    $ok = payment_verify_and_mark($ref);
    flash($ok ? 'success' : 'info', $ok ? 'Payment confirmed. Thank you!' : 'We have not received confirmation of your payment yet. If you were charged, it will update shortly.');
    $token = $_SESSION['order_tokens'][$pay['order_ref']] ?? '';
    redirect('order.php?ref=' . rawurlencode($pay['order_ref']) . ($token ? '&t=' . rawurlencode($token) : ''));
}
page_header('Confirming payment'); ?>
<section class="card panel auth"><h1>Confirm your payment status</h1>
<p>We’ll check the payment directly with Paystack. Card details are not entered or stored on this site.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="reference" value="<?= e($ref) ?>"><button class="btn btn-primary btn-block" type="submit">Check payment</button></form>
</section>
<?php page_footer();
