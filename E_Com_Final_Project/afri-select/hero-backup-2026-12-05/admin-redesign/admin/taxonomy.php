<?php
require __DIR__ . '/../../app/bootstrap.php';
require_role(['staff', 'admin']);

if (is_post()) {
    csrf_verify();
    $a = $_POST['action'] ?? ''; $name = clean_text($_POST['name'] ?? '', 100);
    try {
        if ($a === 'add_cat' && $name !== '') { db_exec('INSERT INTO categories (name,slug) VALUES (?,?)', [$name, slugify($name)]); audit('category_add', null, $name); flash('success', 'Category added.'); }
        if ($a === 'add_brand' && $name !== '') { db_exec('INSERT INTO brands (name,slug) VALUES (?,?)', [$name, slugify($name)]); audit('brand_add', null, $name); flash('success', 'Brand added.'); }
        if ($a === 'del_cat') { db_exec('DELETE FROM categories WHERE id=?', [(int)$_POST['id']]); audit('category_delete', 'category:' . (int)$_POST['id']); flash('success', 'Category deleted. Its products are now uncategorised.'); }
        if ($a === 'del_brand') { db_exec('DELETE FROM brands WHERE id=?', [(int)$_POST['id']]); audit('brand_delete', 'brand:' . (int)$_POST['id']); flash('success', 'Brand deleted.'); }
    } catch (PDOException $ex) { flash('error', 'That name already exists.'); }
    redirect('admin/taxonomy.php');
}
$cats = db_all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) n FROM categories c ORDER BY name');
$brands = db_all('SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id=b.id) n FROM brands b ORDER BY name');
admin_header('Categories & brands', 'tax'); ?>
<div class="grid g2">
<?php foreach ([['Categories', 'cat', $cats], ['Brands', 'brand', $brands]] as [$title, $k, $rows]): ?>
<section class="card panel"><h2><?= e($title) ?></h2>
<form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="add_<?= $k ?>"><input name="name" type="text" placeholder="New name" required style="flex:1"><button class="btn btn-primary btn-sm">Add</button></form>
<table class="table" style="margin-top:1rem"><tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= (int)$r['n'] ?> products</td><td><form method="post" data-confirm="Delete <?= e($r['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="del_<?= $k ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></section>
<?php endforeach; ?></div>
<?php admin_footer();
