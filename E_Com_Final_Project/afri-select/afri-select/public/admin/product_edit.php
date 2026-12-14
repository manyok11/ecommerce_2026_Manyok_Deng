<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/admin/product_edit.php  (page: Edit product)
 * AI contribution: 28% generated or assisted by AI  |  72% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The image upload validation (MIME type check with finfo, getimagesize verification, storage outside
 *     web root) was drafted with AI as file upload security is a topic I was learning.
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
 *   - I decided the product fields (specs as key:value pairs, compatibility links, warranty months,
 *     installation flag) based on what AFRI General Trading needs to describe its products.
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
$p = $id ? db_one('SELECT * FROM products WHERE id=?', [$id]) : null;
if ($id && !$p) { http_response_code(404); exit('Product not found'); }
$v = $p ?: ['name' => '', 'sku' => '', 'category_id' => null, 'brand_id' => null, 'short_desc' => '', 'description' => '', 'price_cents' => 0, 'stock' => 0, 'warranty_months' => 0, 'installation_available' => 0, 'image' => null, 'status' => 'draft'];
$specText = ''; $compatIds = [];
if ($p) {
    foreach (db_all('SELECT spec_key,spec_value FROM product_specs WHERE product_id=? ORDER BY sort_order,id', [$id]) as $s) $specText .= $s['spec_key'] . ': ' . $s['spec_value'] . "\n";
    $compatIds = array_map('intval', array_column(db_all('SELECT accessory_id FROM product_compat WHERE product_id=?', [$id]), 'accessory_id'));
}
$errors = [];
if (is_post()) {
    csrf_verify();
    $stockInput = is_string($_POST['stock'] ?? null) ? $_POST['stock'] : '';
    $warrantyInput = is_string($_POST['warranty_months'] ?? null) ? $_POST['warranty_months'] : '';
    $specInput = is_string($_POST['specs'] ?? null) ? $_POST['specs'] : '';
    $f = ['name' => clean_text($_POST['name'] ?? '', 190), 'sku' => strtoupper(clean_text($_POST['sku'] ?? '', 60)), 'short_desc' => clean_text($_POST['short_desc'] ?? '', 255),
          'description' => clean_text($_POST['description'] ?? '', 5000), 'price' => to_cents($_POST['price'] ?? '0'),
          'stock' => preg_match('/^[0-9]{1,9}$/', $stockInput) ? (int)$stockInput : -1,
          'warranty' => preg_match('/^[0-9]{1,4}$/', $warrantyInput) ? (int)$warrantyInput : -1,
          'install' => ($_POST['installation_available'] ?? '') === '1' ? 1 : 0,
          'cat' => (int)($_POST['category_id'] ?? 0) ?: null, 'brand' => (int)($_POST['brand_id'] ?? 0) ?: null,
          'status' => in_array($_POST['status'] ?? '', ['draft', 'active', 'archived'], true) ? $_POST['status'] : 'draft'];
    if (!valid_free_text($f['name'], 3, 190)) $errors[] = 'Enter a product name of 3 to 190 characters.';
    if ($f['sku'] === '' || !preg_match('~^[A-Z0-9._-]+$~', $f['sku'])) $errors[] = 'SKU is required (letters, numbers, dot, dash, underscore).';
    if ($f['price'] < 1 || $f['price'] > 4294967295) $errors[] = 'Enter a valid price between 0.01 and 42,949,672.95.';
    if ($f['stock'] < 0 || $f['stock'] > 100000000) $errors[] = 'Enter a valid non-negative stock quantity.';
    if ($f['warranty'] < 0 || $f['warranty'] > 1200) $errors[] = 'Warranty must be between 0 and 1,200 months.';
    if ($f['cat'] && !db_val('SELECT id FROM categories WHERE id=?', [$f['cat']])) $errors[] = 'Choose a valid category.';
    if ($f['brand'] && !db_val('SELECT id FROM brands WHERE id=?', [$f['brand']])) $errors[] = 'Choose a valid brand.';
    if (strlen($specInput) > 12000) $errors[] = 'Specifications are too long.';
    if (db_val('SELECT id FROM products WHERE sku=? AND id<>?', [$f['sku'], $id])) $errors[] = 'That SKU is already used.';
    if (!$errors) {
        $slug = slugify($f['name']);
        if (db_val('SELECT id FROM products WHERE slug=? AND id<>?', [$slug, $id])) $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        if ($p) {
            db_exec('UPDATE products SET category_id=?,brand_id=?,name=?,sku=?,short_desc=?,description=?,price_cents=?,stock=?,warranty_months=?,installation_available=?,status=? WHERE id=?',
                [$f['cat'], $f['brand'], $f['name'], $f['sku'], $f['short_desc'], $f['description'], $f['price'], $f['stock'], $f['warranty'], $f['install'], $f['status'], $id]);
        } else {
            db_exec('INSERT INTO products (category_id,brand_id,name,slug,sku,short_desc,description,price_cents,stock,warranty_months,installation_available,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [$f['cat'], $f['brand'], $f['name'], $slug, $f['sku'], $f['short_desc'], $f['description'], $f['price'], $f['stock'], $f['warranty'], $f['install'], $f['status']]);
            $id = (int)pdo()->lastInsertId();
        }
        db_exec('DELETE FROM product_specs WHERE product_id=?', [$id]);
        $n = 0;
        foreach (preg_split('~\r?\n~', $specInput) as $line) {
            if ($n >= 30 || strpos($line, ':') === false) continue;
            [$k, $val] = array_map('trim', explode(':', $line, 2));
            if ($k !== '' && $val !== '') { db_exec('INSERT INTO product_specs (product_id,spec_key,spec_value,sort_order) VALUES (?,?,?,?)', [$id, mb_substr($k, 0, 80), mb_substr($val, 0, 190), $n]); $n++; }
        }
        db_exec('DELETE FROM product_compat WHERE product_id=?', [$id]);
        $meId = (int)current_user()['id'];
        foreach (array_unique(array_map('intval', (array)($_POST['compat'] ?? []))) as $aid) {
            if ($aid && $aid !== $id && db_val('SELECT id FROM products WHERE id=?', [$aid])) db_exec('INSERT IGNORE INTO product_compat (product_id,accessory_id,verified_by) VALUES (?,?,?)', [$id, $aid, $meId]);
        }
        // ---- images: delete ticked ones, add new ones (max 8), choose the cover ----
        foreach (array_map('intval', (array)($_POST['delete_images'] ?? [])) as $imgId) {
            $im = db_one('SELECT id,filename FROM product_images WHERE id=? AND product_id=?', [$imgId, $id]);
            if ($im) { db_exec('DELETE FROM product_images WHERE id=?', [$imgId]); delete_image_file($im['filename']); }
        }
        $have = (int)db_val('SELECT COUNT(*) FROM product_images WHERE product_id=?', [$id]);
        $upErrs = [];
        foreach (normalize_files('images') as $file) {
            if ($have >= MAX_PRODUCT_IMAGES) { $upErrs[] = 'Maximum ' . MAX_PRODUCT_IMAGES . ' images per product.'; break; }
            $err = '';
            $name = save_image_upload($file, $err);
            if ($name) { db_exec('INSERT INTO product_images (product_id,filename,sort_order) VALUES (?,?,?)', [$id, $name, $have]); $have++; }
            elseif ($err) $upErrs[] = $err;
        }
        $coverId = (int)($_POST['cover'] ?? 0);
        $cover = $coverId ? db_val('SELECT filename FROM product_images WHERE id=? AND product_id=?', [$coverId, $id]) : null;
        if (!$cover) {
            $cur = db_val('SELECT image FROM products WHERE id=?', [$id]);
            $stillThere = $cur ? db_val('SELECT id FROM product_images WHERE product_id=? AND filename=?', [$id, $cur]) : null;
            $cover = $stillThere ? $cur : db_val('SELECT filename FROM product_images WHERE product_id=? ORDER BY sort_order,id LIMIT 1', [$id]);
        }
        db_exec('UPDATE products SET image=? WHERE id=?', [$cover ?: null, $id]);
        audit($p ? 'product_update' : 'product_create', 'product:' . $id, $f['name']);
        foreach (array_unique($upErrs) as $ue) flash('error', $ue);
        flash('success', 'Product saved.'); redirect('admin/product_edit.php?id=' . $id);
    }
    $v = array_merge($v, ['name' => $f['name'], 'sku' => $f['sku'], 'short_desc' => $f['short_desc'], 'description' => $f['description'], 'price_cents' => $f['price'], 'stock' => $f['stock'], 'warranty_months' => $f['warranty'], 'installation_available' => $f['install'], 'category_id' => $f['cat'], 'brand_id' => $f['brand'], 'status' => $f['status']]);
    $specText = (string)($_POST['specs'] ?? ''); $compatIds = array_map('intval', (array)($_POST['compat'] ?? []));
}
$images = $id ? db_all('SELECT id,filename FROM product_images WHERE product_id=? ORDER BY sort_order,id', [$id]) : [];
$cats = db_all('SELECT id,name FROM categories ORDER BY name'); $brands = db_all('SELECT id,name FROM brands ORDER BY name');
$others = db_all('SELECT id,name,sku FROM products WHERE id<>? ORDER BY name', [$id]);
admin_header($p ? 'Edit product' : 'New product', 'products'); ?>
<?php foreach ($errors as $er): ?><div class="flash flash-error"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="grid g2" style="align-items:start" data-validate><?= csrf_field() ?>
<section class="card panel"><h2>Details</h2>
 <div class="field"><label for="p-name">Name</label><input id="p-name" name="name" type="text" minlength="3" maxlength="190" value="<?= e($v['name']) ?>" required></div>
 <div class="grid g2"><div class="field"><label for="p-sku">SKU</label><input id="p-sku" name="sku" type="text" value="<?= e($v['sku']) ?>" autocapitalize="characters"<?= field_attrs('sku') ?>></div>
 <div class="field"><label>Status</label><select name="status"><?php foreach (['draft', 'active', 'archived'] as $s): ?><option <?= $v['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div></div>
 <div class="grid g2"><div class="field"><label>Category</label><select name="category_id"><option value="0">None</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$v['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
 <div class="field"><label>Brand</label><select name="brand_id"><option value="0">None</option><?php foreach ($brands as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (int)$v['brand_id'] === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div></div>
 <div class="grid g2"><div class="field"><label>Price (<?= e(cfg('currency')) ?>)</label><input name="price" type="text" inputmode="decimal" value="<?= e(number_format($v['price_cents'] / 100, 2, '.', '')) ?>" required></div>
 <div class="field"><label>Stock</label><input name="stock" type="number" min="0" value="<?= (int)$v['stock'] ?>"></div></div>
 <div class="grid g2"><div class="field"><label>Warranty (months)</label><input name="warranty_months" type="number" min="0" value="<?= (int)$v['warranty_months'] ?>"></div>
 <div class="field"><label>&nbsp;</label><label style="font-weight:500"><input type="checkbox" name="installation_available" value="1" <?= $v['installation_available'] ? 'checked' : '' ?>> Installation available</label></div></div>
 <div class="field"><label for="p-short">Short description</label><input id="p-short" name="short_desc" type="text" maxlength="255" value="<?= e($v['short_desc']) ?>"></div>
 <div class="field"><label for="p-desc">Description</label><textarea id="p-desc" name="description" maxlength="5000"><?= e($v['description']) ?></textarea></div>
</section>
<section class="card panel"><h2>Images, specs and compatibility</h2>
 <div class="field"><label>Product images (up to <?= (int)MAX_PRODUCT_IMAGES ?>; JPG, PNG or WebP, 2 MB each)</label>
  <?php if ($images): ?><div class="img-admin"><?php foreach ($images as $im): ?><figure><img src="<?= e(product_img($im['filename'])) ?>" alt="">
    <label><input type="radio" name="cover" value="<?= (int)$im['id'] ?>" <?= $im['filename'] === $v['image'] ? 'checked' : '' ?>> Cover</label>
    <label><input type="checkbox" name="delete_images[]" value="<?= (int)$im['id'] ?>"> Delete</label></figure><?php endforeach; ?></div><?php endif; ?>
  <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple><div class="hint">Select several files at once. The cover image is shown in listings.</div></div>
 <div class="field"><label>Specifications (one per line, "Name: value")</label><textarea name="specs" placeholder="Screen size: 55 inch&#10;Resolution: 4K UHD"><?= e($specText) ?></textarea></div>
 <div class="field"><label>Verified compatible accessories / related items</label><select name="compat[]" multiple size="9"><?php foreach ($others as $o): ?><option value="<?= (int)$o['id'] ?>" <?= in_array((int)$o['id'], $compatIds, true) ? 'selected' : '' ?>><?= e($o['name'] . ' (' . $o['sku'] . ')') ?></option><?php endforeach; ?></select><div class="hint">Only select items you have personally checked work with this product. Hold Ctrl/Cmd to select several.</div></div>
 <button class="btn btn-primary" type="submit">Save product</button> <a class="btn btn-ghost" href="<?= e(url('admin/products.php')) ?>">Cancel</a>
</section></form>
<?php admin_footer();
