<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/admin/order_view.php  (page: Admin order view)
 * AI contribution: 22% generated or assisted by AI  |  78% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The status transition logic (which statuses can follow which) was drafted with AI.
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
 *   - I designed the allowed status transitions based on how AFRI General Trading actually fulfils orders
 *     — delivery goes through dispatched, collection goes through ready.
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
require __DIR__ . '/../../app/bootstrap.php';
require_role(['staff', 'admin']);

$id = (int)($_GET['id'] ?? 0);
$o = db_one('SELECT * FROM orders WHERE id=?', [$id]);
if (!$o) { http_response_code(404); exit('Order not found'); }
$me = current_user(); $isAdmin = $me['role'] === 'admin';
if (is_post()) {
    csrf_verify();
    $a = $_POST['action'] ?? '';
    if ($a === 'status') {
        $new = (string)($_POST['status'] ?? '');
        if (set_order_status($id, $new, $me['id'], clean_text($_POST['note'] ?? '', 500))) { audit('order_status', $o['order_ref'], $new); flash('success', 'Status updated. The customer has been notified where possible.'); }
        else flash('error', 'That status change is not allowed.');
    } elseif ($a === 'note') {
        $n = clean_text($_POST['note'] ?? '', 500);
        if ($n !== '') { add_order_event($id, $me['id'], 'Internal note', $n, 1); }
    } elseif ($a === 'resend_receipt') {
        db_exec('UPDATE orders SET receipt_sent_at=NULL WHERE id=?', [$id]);
        $ok = send_order_receipt($id); audit('receipt_resend', $o['order_ref']);
        flash($ok ? 'success' : 'error', $ok ? 'Receipt sent.' : 'The receipt could not be sent. See Notifications.');
    } elseif ($a === 'mark_paid' && $isAdmin && $o['payment_method'] === 'cod' && $o['payment_status'] === 'pending') {
        db_exec("UPDATE orders SET payment_status='paid' WHERE id=? AND payment_status='pending'", [$id]);
        add_order_event($id, $me['id'], 'Payment received', 'Cash payment recorded by staff.'); audit('mark_paid', $o['order_ref'], 'cod');
        flash('success', 'Marked as paid.');
    } elseif ($a === 'refund' && $isAdmin && $o['payment_status'] === 'paid') {
        db_exec("UPDATE orders SET payment_status='refunded' WHERE id=? AND payment_status='paid'", [$id]);
        add_order_event($id, $me['id'], 'Refund recorded', clean_text($_POST['note'] ?? '', 500) ?: 'Refund processed.'); audit('refund_recorded', $o['order_ref']);
        flash('success', 'Refund recorded. Remember to complete the refund in the payment provider.');
    }
    redirect('admin/order_view.php?id=' . $id);
}
$items = order_items_of($id); $events = order_events_of($id, true); $next = allowed_transitions($o['order_status'], $o['fulfilment']);
$pays = db_all('SELECT * FROM payments WHERE order_id=? ORDER BY id DESC', [$id]);
admin_header('Order ' . $o['order_ref'], 'orders'); ?>
<div class="row"><?= order_badge($o['order_status']) ?> <?= pay_badge($o['payment_status']) ?> <?= badge(strtoupper($o['payment_method']), 'neutral') ?> <?= badge($o['user_id'] ? 'Registered customer' : 'Guest', 'info') ?> <?= $o['sms_optin'] ? badge('SMS opt-in', 'neutral') : '' ?> <?= $o['receipt_sent_at'] ? badge('Receipt sent', 'ok') : badge('No receipt yet', 'warn') ?></div>
<div class="grid g2" style="margin-top:1rem">
 <section class="card panel"><h2>Items</h2><table class="table"><thead><tr><th>Item</th><th>Qty</th><th class="right">Total</th></tr></thead><tbody><?php foreach ($items as $i): ?><tr><td><?= e($i['name']) ?><br><small class="hint"><?= e($i['sku']) ?> &middot; <?= e(money($i['unit_price_cents'])) ?></small></td><td><?= (int)$i['qty'] ?></td><td class="right"><?= e(money($i['line_total_cents'])) ?></td></tr><?php endforeach; ?>
 <tr><td colspan="2">Subtotal</td><td class="right"><?= e(money($o['subtotal_cents'])) ?></td></tr>
 <?php if ((int)$o['discount_cents'] > 0): ?><tr><td colspan="2">Discount (<?= e($o['discount_code']) ?>)</td><td class="right">-<?= e(money($o['discount_cents'])) ?></td></tr><?php endif; ?>
 <tr><td colspan="2">Delivery</td><td class="right"><?= e(money($o['delivery_cents'])) ?></td></tr><tr><td colspan="2"><b>Total</b></td><td class="right"><b><?= e(money($o['total_cents'])) ?></b></td></tr></tbody></table>
 <h3 style="margin-top:1rem">Customer</h3><p><b><?= e($o['customer_name']) ?></b><br><?= e($o['email']) ?> &middot; <?= e($o['phone']) ?><br><b><?= e(ucfirst($o['fulfilment'])) ?>:</b> <?= $o['fulfilment'] === 'delivery' ? e($o['address_line'] . ', ' . $o['city']) : e(cfg('collection_address')) ?><?php if ($o['notes']): ?><br><b>Notes:</b> <?= e($o['notes']) ?><?php endif; ?></p></section>
 <section class="card panel"><h2>Actions</h2>
  <?php if ($next): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status">
   <div class="field"><label>Move order to</label><select name="status"><?php foreach ($next as $s): ?><option value="<?= e($s) ?>"><?= e(order_status_label($s)) ?></option><?php endforeach; ?></select></div>
   <div class="field"><label>Message to customer (optional, visible on tracking page)</label><input name="note" type="text" maxlength="500"></div>
   <button class="btn btn-primary btn-sm">Update status</button></form>
   <p class="hint">Cancelling returns the items to stock and gives back any discount-code use. Ready, dispatched, completed and cancelled updates are emailed to the customer (and texted if they opted in).</p><?php else: ?><p>No further status changes are possible.</p><?php endif; ?>
  <hr style="border:0;border-top:1px solid var(--border);margin:1rem 0">
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="note"><div class="field"><label>Internal note (staff only)</label><input name="note" type="text" maxlength="500"></div><button class="btn btn-ghost btn-sm">Add note</button></form>
  <form method="post" style="margin-top:1rem"><?= csrf_field() ?><input type="hidden" name="action" value="resend_receipt"><button class="btn btn-ghost btn-sm">Resend receipt</button></form>
  <?php if ($isAdmin && $o['payment_method'] === 'cod' && $o['payment_status'] === 'pending'): ?><form method="post" data-confirm="Record that cash was received?" style="margin-top:1rem"><?= csrf_field() ?><input type="hidden" name="action" value="mark_paid"><button class="btn btn-gold btn-sm">Mark cash payment received</button></form><?php endif; ?>
  <?php if ($isAdmin && $o['payment_status'] === 'paid'): ?><form method="post" data-confirm="Record a refund for this order?" style="margin-top:1rem"><?= csrf_field() ?><input type="hidden" name="action" value="refund"><input name="note" type="text" placeholder="Refund note" maxlength="500"><button class="btn btn-danger btn-sm" style="margin-top:.5rem">Record refund</button><p class="hint">This only records the refund here. Issue the actual refund in your payment provider.</p></form><?php endif; ?>
 </section>
</div>
<div class="grid g2 section"><section class="card panel"><h2>History</h2><ul class="timeline"><?php foreach ($events as $ev): ?><li><b><?= e($ev['title']) ?></b> <?= $ev['internal'] ? badge('internal', 'neutral') : '' ?><?php if ($ev['detail']): ?><br><?= e($ev['detail']) ?><?php endif; ?><small><?= e($ev['created_at']) ?></small></li><?php endforeach; ?></ul></section>
<section class="card panel"><h2>Payment attempts</h2><?php if (!$pays): ?><p>None.</p><?php else: ?><table class="table"><thead><tr><th>Reference</th><th>Amount</th><th>Status</th></tr></thead><tbody><?php foreach ($pays as $p): ?><tr><td><?= e($p['reference']) ?></td><td><?= e(money($p['amount_cents'])) ?></td><td><?= e($p['status']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></section></div>
<?php admin_footer();
