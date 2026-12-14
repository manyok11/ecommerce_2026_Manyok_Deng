<?php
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
