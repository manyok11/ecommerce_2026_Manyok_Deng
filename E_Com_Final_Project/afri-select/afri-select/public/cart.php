<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/cart.php  (page: Cart)
 * AI contribution: 22% generated or assisted by AI  |  78% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The live stock and price re-check on cart load was drafted with AI.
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
 *   - I added the stock issue messages (item removed, quantity reduced) so customers are told clearly what
 *     changed.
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
if (is_post()) {
    csrf_verify();
    $a = $_POST['action'] ?? '';
    $back = safe_next($_POST['back'] ?? '', 'cart.php');
    if ($a === 'add') {
        $ok = cart_add((int)($_POST['id'] ?? 0), max(1, (int)($_POST['qty'] ?? 1)));
        if ($ok) flash('success', 'Added to your cart.', 'cart.php', 'View cart'); else flash('error', 'Sorry, that item is unavailable.');
        redirect($back);
    }
    if ($a === 'update' && isset($_POST['qty']) && is_array($_POST['qty'])) { foreach ($_POST['qty'] as $id => $q) cart_set((int)$id, (int)$q); flash('success', 'Cart updated.'); }
    if ($a === 'remove') { cart_set((int)($_POST['id'] ?? 0), 0); flash('info', 'Item removed.'); }
    if ($a === 'clear') { $_SESSION['cart'] = []; unset($_SESSION['discount_code']); flash('info', 'Your cart has been cleared.'); }
    if ($a === 'apply_code') {
        $cl = cart_lines(); $u = current_user(); $dk = 'discount:' . client_ip();
        if (!throttle_allowed($dk, 10, 15)) $ev = ['ok' => false, 'error' => 'Too many code attempts. Please wait 15 minutes and try again.'];
        else { $ev = discount_evaluate($_POST['code'] ?? '', $cl['subtotal'], $u['email'] ?? null); if (!$ev['ok']) throttle_hit($dk); }
        if ($ev['ok']) { $_SESSION['discount_code'] = $ev['code']; flash('success', 'Code ' . $ev['code'] . ' applied (' . $ev['label'] . ').'); }
        else flash('error', $ev['error']);
    }
    if ($a === 'remove_code') { unset($_SESSION['discount_code']); flash('info', 'Discount code removed.'); }
    redirect('cart.php');
}
$c = cart_lines();
foreach ($c['issues'] as $i) flash('info', $i);
$disc = null;
if (!empty($_SESSION['discount_code']) && $c['lines']) {
    $u = current_user();
    $disc = discount_evaluate($_SESSION['discount_code'], $c['subtotal'], $u['email'] ?? null);
    if (!$disc['ok']) { flash('info', 'Your discount code no longer applies: ' . $disc['error']); unset($_SESSION['discount_code']); $disc = null; }
}
page_header('Your cart'); ?>
<h1>Your cart</h1>
<?php if (!$c['lines']): ?>
  <div class="card panel"><h3>Your cart is empty</h3><p>Add something from the shop to get started.</p><a class="btn btn-primary" href="<?= e(url('shop.php')) ?>">Browse products</a></div>
<?php else: ?>
<div class="cart-layout">
  <form method="post" class="card panel"><?= csrf_field() ?><input type="hidden" name="action" value="update">
    <div class="table-wrap"><table class="table"><thead><tr><th>Product</th><th>Price</th><th>Qty</th><th class="right">Total</th><th></th></tr></thead><tbody>
    <?php foreach ($c['lines'] as $l): ?>
      <tr><td><div class="row"><img src="<?= e(product_img($l['image'])) ?>" alt="" width="48" height="36"><a href="<?= e(url('product.php?s=' . rawurlencode($l['slug']))) ?>"><?= e($l['name']) ?></a></div></td>
      <td><?= e(money($l['price_cents'])) ?></td>
      <td><input class="qty" type="number" name="qty[<?= (int)$l['id'] ?>]" min="0" max="<?= (int)min(20, $l['stock']) ?>" value="<?= (int)$l['qty'] ?>" aria-label="Quantity for <?= e($l['name']) ?>"></td>
      <td class="right"><?= e(money($l['line_cents'])) ?></td>
      <td><button class="btn btn-danger btn-sm" type="submit" form="rm<?= (int)$l['id'] ?>">Remove</button></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <div class="row between" style="margin-top:1rem"><a href="<?= e(url('shop.php')) ?>">&larr; Continue shopping</a><button class="btn btn-ghost" type="submit">Update cart</button></div>
  </form>
  <?php foreach ($c['lines'] as $l): ?><form id="rm<?= (int)$l['id'] ?>" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"></form><?php endforeach; ?>
  <aside class="card panel summary"><h3>Order summary</h3>
    <dl><dt>Subtotal</dt><dd><?= e(money($c['subtotal'])) ?></dd>
    <?php if ($disc): ?><dt class="discount-line">Discount (<?= e($disc['code']) ?>)</dt><dd class="discount-line">-<?= e(money($disc['cents'])) ?></dd><?php endif; ?>
    <dt>Delivery</dt><dd class="hint" style="font-weight:400">Calculated at checkout</dd></dl>
    <?php if ($disc): ?>
      <form method="post" style="margin-top:.8rem"><?= csrf_field() ?><input type="hidden" name="action" value="remove_code"><button class="btn btn-ghost btn-sm" type="submit">Remove code <?= e($disc['code']) ?></button></form>
    <?php else: ?>
      <form method="post" class="code-row" style="margin-top:.8rem"><?= csrf_field() ?><input type="hidden" name="action" value="apply_code"><input type="text" name="code" placeholder="Discount code" maxlength="30" aria-label="Discount code" autocomplete="off"><button class="btn btn-ghost btn-sm" type="submit">Apply</button></form>
    <?php endif; ?>
    <a class="btn btn-primary btn-block" style="margin-top:1rem" href="<?= e(url('checkout.php')) ?>">Checkout</a>
    <p class="hint">You can check out as a guest. No account needed.</p></aside>
</div>
<?php endif; page_footer();
