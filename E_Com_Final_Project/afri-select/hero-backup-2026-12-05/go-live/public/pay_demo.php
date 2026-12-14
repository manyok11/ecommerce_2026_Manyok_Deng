<?php
// AI use (CS442 Task 1.4): AI-assisted file. Code generated and/or refined with Claude (Anthropic) under the student's direction; requirements, review and testing by the student. See AI_DECLARATION.md.
require __DIR__ . '/../app/bootstrap.php';
// Development-only stand-in for a payment provider. Disabled automatically in production.
if (cfg('env') !== 'development') { http_response_code(404); exit('Not found'); }
$pref = clean_text($_GET['pref'] ?? $_POST['pref'] ?? '', 60);
$pay = db_one('SELECT p.*, o.order_ref, o.id oid, o.total_cents ototal FROM payments p JOIN orders o ON o.id=p.order_id WHERE p.reference=? AND p.provider=?', [$pref, 'demo']);
if (!$pay || empty($_SESSION['order_grants'][$pay['oid']])) { http_response_code(404); exit('Not found'); }
$token = $_SESSION['order_tokens'][$pay['order_ref']] ?? '';
if (is_post()) {
    csrf_verify();
    if (($_POST['result'] ?? '') === 'success') { payment_mark_paid((int)$pay['id'], (int)$pay['oid'], '{"demo":true}'); flash('success', 'Demo payment successful.'); }
    else { db_exec("UPDATE payments SET status='failed' WHERE id=? AND status='initiated'", [$pay['id']]); flash('error', 'Demo payment failed or cancelled.'); }
    redirect('order.php?ref=' . rawurlencode($pay['order_ref']) . ($token ? '&t=' . $token : ''));
}
page_header('Demo payment'); ?>
<div class="card panel auth"><span class="badge badge-warn">DEMO MODE - no real money</span><h1>Demo payment</h1>
<p>Order <b><?= e($pay['order_ref']) ?></b> &middot; Amount <b><?= e(money($pay['amount_cents'])) ?></b></p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="pref" value="<?= e($pref) ?>">
<button class="btn btn-primary btn-block" name="result" value="success">Simulate successful payment</button>
<button class="btn btn-ghost btn-block" style="margin-top:.6rem" name="result" value="fail">Simulate failed / cancelled</button></form></div>
<?php page_footer();
