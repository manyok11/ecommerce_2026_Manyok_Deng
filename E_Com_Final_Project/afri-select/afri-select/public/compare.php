<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/compare.php  (page: Compare)
 * AI contribution: 25% generated or assisted by AI  |  75% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The side-by-side comparison table layout was drafted with AI.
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
 *   - I decided to allow up to 4 products because that is a practical limit for the screen width on a
 *     phone.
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
    $a = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $list = $_SESSION['compare'] ?? [];
    if ($a === 'add' && $id) {
        if (!db_val("SELECT id FROM products WHERE id=? AND status='active'", [$id])) { flash('error', 'Product unavailable.'); }
        elseif (in_array($id, $list, true)) flash('info', 'Already in your comparison.');
        elseif (count($list) >= 4) flash('error', 'You can compare up to 4 products. Remove one first.');
        else { $list[] = $id; flash('success', 'Added to compare.'); }
    }
    if ($a === 'remove') $list = array_values(array_diff($list, [$id]));
    if ($a === 'clear') $list = [];
    $_SESSION['compare'] = $list;
    redirect('compare.php');
}
$ids = array_map('intval', $_SESSION['compare'] ?? []);
$prods = []; $specKeys = []; $specs = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $prods = db_all("SELECT p.*, b.name brand_name FROM products p LEFT JOIN brands b ON b.id=p.brand_id WHERE p.status='active' AND p.id IN ($in)", $ids);
    foreach (db_all("SELECT product_id,spec_key,spec_value FROM product_specs WHERE product_id IN ($in) ORDER BY sort_order,id", $ids) as $s) { $specs[$s['product_id']][$s['spec_key']] = $s['spec_value']; $specKeys[$s['spec_key']] = true; }
}
page_header('Compare', 'compare'); ?>
<div class="row between"><h1>Compare products</h1><?php if ($prods): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-ghost btn-sm">Clear all</button></form><?php endif; ?></div>
<?php if (!$prods): ?><div class="card panel"><p>Add up to 4 products from the shop to compare them side by side.</p><a class="btn btn-primary" href="<?= e(url('shop.php')) ?>">Browse products</a></div>
<?php else: ?><div class="table-wrap card"><table class="table"><thead><tr><th></th><?php foreach ($prods as $p): ?><th><a href="<?= e(url('product.php?s=' . rawurlencode($p['slug']))) ?>"><?= e($p['name']) ?></a></th><?php endforeach; ?></tr></thead><tbody>
<tr><td><b>Price</b></td><?php foreach ($prods as $p): ?><td><b><?= e(money($p['price_cents'])) ?></b></td><?php endforeach; ?></tr>
<tr><td><b>Brand</b></td><?php foreach ($prods as $p): ?><td><?= e($p['brand_name'] ?: '-') ?></td><?php endforeach; ?></tr>
<tr><td><b>Availability</b></td><?php foreach ($prods as $p): ?><td><?= $p['stock'] > 0 ? 'In stock' : 'Out of stock' ?></td><?php endforeach; ?></tr>
<tr><td><b>Warranty</b></td><?php foreach ($prods as $p): ?><td><?= $p['warranty_months'] > 0 ? (int)$p['warranty_months'] . ' months' : '-' ?></td><?php endforeach; ?></tr>
<tr><td><b>Installation</b></td><?php foreach ($prods as $p): ?><td><?= $p['installation_available'] ? 'Available' : '-' ?></td><?php endforeach; ?></tr>
<?php foreach (array_keys($specKeys) as $k): ?><tr><td><b><?= e($k) ?></b></td><?php foreach ($prods as $p): ?><td><?= e($specs[$p['id']][$k] ?? '-') ?></td><?php endforeach; ?></tr><?php endforeach; ?>
<tr><td></td><?php foreach ($prods as $p): ?><td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-danger btn-sm">Remove</button></form></td><?php endforeach; ?></tr>
</tbody></table></div><?php endif; page_footer();
