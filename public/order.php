<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/order.php  (page: Order)
 * AI contribution: 20% generated or assisted by AI  |  80% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The order timeline layout was drafted with AI.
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
 *   - I designed the order status flow (received, confirmed, preparing, ready, dispatched, completed) to
 *     match how AFRI General Trading actually processes orders.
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
require __DIR__ . '/../app/bootstrap.php';
header('Cache-Control: no-store, private');
$ref = clean_text($_GET['ref'] ?? '', 30); $token = clean_text($_GET['t'] ?? '', 64);
$o = $ref ? order_by_ref($ref) : null;
if (!$o || !order_access_allowed($o, $token)) {
    try { audit('order_access_denied', 'reference_sha256:' . substr(hash('sha256', $ref), 0, 16), 'not found or not authorized'); } catch (Throwable $e) {}
    http_response_code(404); page_header('Order not found'); echo '<div class="card panel"><h1>Order not found</h1><p>Check the link or use <a href="' . e(url('track.php')) . '">Track an order</a>.</p></div>'; page_footer(); exit;
}
if (is_post() && ($_POST['action'] ?? '') === 'retry') {
    csrf_verify();
    $rk = 'payretry:' . client_ip();
    if (!throttle_allowed($rk, 8, 10)) flash('info', 'Please wait a few minutes before trying the payment again.');
    elseif ($o['payment_status'] === 'pending' && $o['order_status'] === 'new' && $o['payment_method'] !== 'cod') {
        throttle_hit($rk);
        try { header('Location: ' . payment_init($o)); exit; } catch (RuntimeException $e) { flash('error', 'Could not start the payment. Please try again shortly.'); }
    }
    redirect('order.php?ref=' . rawurlencode($ref) . ($token ? '&t=' . rawurlencode($token) : ''));
}
$items = order_items_of($o['id']); $events = order_events_of($o['id']);
page_header('Order ' . $o['order_ref']); ?>
<div class="row between"><h1>Order <?= e($o['order_ref']) ?></h1><div class="row"><?= order_badge($o['order_status']) ?> <?= pay_badge($o['payment_status']) ?></div></div>
<?php if ($o['payment_status'] === 'pending' && $o['payment_method'] !== 'cod' && $o['order_status'] === 'new'): ?>
  <div class="flash flash-info">Your payment has not been confirmed yet.
    <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="retry"><button class="btn btn-primary btn-sm">Pay now</button></form></div>
<?php elseif ($o['payment_method'] === 'cod' && $o['payment_status'] === 'pending'): ?><div class="flash flash-info">You chose to pay on <?= $o['fulfilment'] === 'delivery' ? 'delivery' : 'collection' ?>.</div><?php endif; ?>
<div class="grid g2">
  <section class="card panel"><h2>Items</h2><div class="table-wrap"><table class="table"><thead><tr><th>Item</th><th>Qty</th><th class="right">Total</th></tr></thead><tbody>
  <?php foreach ($items as $i): ?><tr><td><?= e($i['name']) ?><br><small class="hint"><?= e(money($i['unit_price_cents'])) ?> each</small></td><td><?= (int)$i['qty'] ?></td><td class="right"><?= e(money($i['line_total_cents'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
  <div class="summary" style="position:static;margin-top:1rem"><dl><dt>Subtotal</dt><dd><?= e(money($o['subtotal_cents'])) ?></dd>
    <?php if ((int)$o['discount_cents'] > 0): ?><dt class="discount-line">Discount (<?= e($o['discount_code']) ?>)</dt><dd class="discount-line">-<?= e(money($o['discount_cents'])) ?></dd><?php endif; ?>
    <dt>Delivery</dt><dd><?= $o['delivery_cents'] ? e(money($o['delivery_cents'])) : 'Free' ?></dd><dt class="total">Total</dt><dd class="total"><?= e(money($o['total_cents'])) ?></dd></dl></div></section>
  <section class="card panel"><h2>Progress</h2><ul class="timeline"><?php foreach ($events as $ev): ?><li><b><?= e($ev['title']) ?></b><?php if ($ev['detail']): ?><br><?= e($ev['detail']) ?><?php endif; ?><small><?= e($ev['created_at']) ?></small></li><?php endforeach; ?></ul>
    <h3>Details</h3><p><b><?= e($o['customer_name']) ?></b><br><?= e($o['email']) ?><br><?= e($o['phone']) ?></p>
    <p><b><?= $o['fulfilment'] === 'delivery' ? 'Delivery to' : 'Collect from' ?></b><br><?= $o['fulfilment'] === 'delivery' ? e($o['address_line'] . ', ' . $o['city']) : e(cfg('collection_address')) ?></p></section>
</div>
<?php if (!current_user() && !$o['user_id']): ?><div class="card panel section"><h3>Save this order to a free account</h3><p>Optional. Create an account with <b><?= e($o['email']) ?></b> and this order will appear under <i>My account</i>, along with every future order.</p><a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Create an account</a></div><?php endif; ?>
<p class="hint">Keep this page's link private: anyone with it can view this order.</p>
<?php page_footer();
