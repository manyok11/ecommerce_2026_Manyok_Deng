<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/admin/taxonomy.php  (page: Categories & brands)
 * AI contribution: 20% generated or assisted by AI  |  80% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Category and brand CRUD drafted with AI.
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
 *   - The categories (TVs, Fridges, Laptops, etc.) came from the actual AFRI General Trading product
 *     range.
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

$catIcons = ['tv' => 'Televisions', 'fridge' => 'Refrigerators', 'wind' => 'Air conditioning', 'laptop' => 'Laptops', 'printer' => 'Printers', 'plug' => 'Accessories', 'box' => 'General'];
if (is_post()) {
    csrf_verify();
    $a = $_POST['action'] ?? ''; $name = clean_line($_POST['name'] ?? '', 100);
    if ($name !== '' && !preg_match('~^[\p{L}\p{N}][\p{L}\p{N} &\'.,()/+\-]{1,99}$~u', $name)) { flash('error', 'Names must be 2 to 100 characters: letters, numbers, spaces and & \' . , ( ) / + - only.'); redirect('admin/taxonomy.php'); } $id = (int)($_POST['id'] ?? 0);
    $ic = is_string($_POST['icon'] ?? null) && isset($catIcons[$_POST['icon']]) ? $_POST['icon'] : 'box';
    try {
        if ($a === 'add_cat' && $name !== '') { db_exec('INSERT INTO categories (name,slug,icon) VALUES (?,?,?)', [$name, slugify($name), $ic]); audit('category_add', null, $name); flash('success', 'Category "' . $name . '" added.'); }
        elseif ($a === 'add_brand' && $name !== '') { db_exec('INSERT INTO brands (name,slug) VALUES (?,?)', [$name, slugify($name)]); audit('brand_add', null, $name); flash('success', 'Brand "' . $name . '" added.'); }
        elseif ($a === 'edit_cat' && $id && $name !== '') {
            $old = db_val('SELECT name FROM categories WHERE id=?', [$id]);
            if ($old === null) flash('error', 'That category no longer exists.');
            else { db_exec('UPDATE categories SET name=?, slug=?, icon=? WHERE id=?', [$name, slugify($name), $ic, $id]); audit('category_rename', 'category:' . $id, $old . ' -> ' . $name); flash('success', 'Category saved as "' . $name . '".'); }
        }
        elseif ($a === 'edit_brand' && $id && $name !== '') {
            $old = db_val('SELECT name FROM brands WHERE id=?', [$id]);
            if ($old === null) flash('error', 'That brand no longer exists.');
            else { db_exec('UPDATE brands SET name=?, slug=? WHERE id=?', [$name, slugify($name), $id]); audit('brand_rename', 'brand:' . $id, $old . ' -> ' . $name); flash('success', 'Brand saved as "' . $name . '".'); }
        }
        elseif ($a === 'del_cat' && $id) { db_exec('DELETE FROM categories WHERE id=?', [$id]); audit('category_delete', 'category:' . $id); flash('success', 'Category deleted. Its products are now uncategorised.'); }
        elseif ($a === 'del_brand' && $id) { db_exec('DELETE FROM brands WHERE id=?', [$id]); audit('brand_delete', 'brand:' . $id); flash('success', 'Brand deleted.'); }
        elseif (in_array($a, ['add_cat', 'add_brand', 'edit_cat', 'edit_brand'], true)) flash('error', 'Enter a name first.');
    } catch (PDOException $ex) { flash('error', 'That name is already used. Choose a different one.'); }
    redirect('admin/taxonomy.php');
}
$cats = db_all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) n FROM categories c ORDER BY name');
$brands = db_all('SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id=b.id) n FROM brands b ORDER BY name');
admin_header('Categories & brands', 'tax', 'Organise the catalogue. Renaming updates every product in it automatically.'); ?>
<div class="tax-grid">
<?php foreach ([['Categories', 'cat', $cats, 'layers'], ['Brands', 'brand', $brands, 'award']] as [$title, $k, $rows, $hIcon]): ?>
<section class="card panel tax-card fx-spot" data-reveal>
  <div class="panel-head"><div class="tax-title"><span class="kpi-ico"><?= icon($hIcon) ?></span><div><h2><?= e($title) ?></h2><p class="hint"><?= count($rows) ?> total &middot; <?= array_sum(array_column($rows, 'n')) ?> products assigned</p></div></div></div>
  <form method="post" class="tax-add"><?= csrf_field() ?><input type="hidden" name="action" value="add_<?= $k ?>">
    <label class="sr-only" for="new-<?= $k ?>">New <?= $k === 'cat' ? 'category' : 'brand' ?> name</label>
    <input id="new-<?= $k ?>" name="name" type="text" maxlength="100" placeholder="Add a new <?= $k === 'cat' ? 'category' : 'brand' ?>&hellip;" required>
    <?php if ($k === 'cat'): ?><label class="sr-only" for="new-cat-icon">Icon</label><select id="new-cat-icon" name="icon"><?php foreach ($catIcons as $iv => $il): ?><option value="<?= e($iv) ?>"><?= e($il) ?> icon</option><?php endforeach; ?></select><?php endif; ?>
    <button class="btn btn-primary btn-sm" type="submit" data-magnetic><?= icon('plus') ?> Add</button>
  </form>
  <?php if (!$rows): ?><div class="empty-state"><?= icon($hIcon) ?><p>None yet. Add the first one above.</p></div><?php endif; ?>
  <ul class="tax-list">
  <?php foreach ($rows as $r): $rid = $k . '-' . (int)$r['id']; $n = (int)$r['n']; ?>
    <li class="tax-item">
      <div class="tax-row">
        <span class="tax-chip" aria-hidden="true"><?= $k === 'cat' ? icon(cat_icon($r['icon'] ?? 'box')) : e(admin_initials($r['name'])) ?></span>
        <span class="tax-name"><b><?= e($r['name']) ?></b><small><?= $n ?> product<?= $n === 1 ? '' : 's' ?></small></span>
        <span class="tax-actions">
          <button class="mini-btn" type="button" data-edit-toggle="edit-<?= e($rid) ?>" aria-expanded="false" aria-controls="edit-<?= e($rid) ?>"><?= icon('pencil') ?> Edit</button>
          <form method="post" data-confirm="Delete <?= e($r['name']) ?>?<?= $n ? ' Its ' . $n . ' product' . ($n === 1 ? '' : 's') . ' will be left without a ' . ($k === 'cat' ? 'category' : 'brand') . '.' : '' ?>"><?= csrf_field() ?><input type="hidden" name="action" value="del_<?= $k ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="mini-btn mini-danger" type="submit" aria-label="Delete <?= e($r['name']) ?>"><?= icon('x') ?> Delete</button></form>
        </span>
      </div>
      <form method="post" class="tax-edit" id="edit-<?= e($rid) ?>" hidden><?= csrf_field() ?><input type="hidden" name="action" value="edit_<?= $k ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <label class="sr-only" for="name-<?= e($rid) ?>">Name</label><input id="name-<?= e($rid) ?>" name="name" type="text" maxlength="100" value="<?= e($r['name']) ?>" required>
        <?php if ($k === 'cat'): ?><label class="sr-only" for="icon-<?= e($rid) ?>">Icon</label><select id="icon-<?= e($rid) ?>" name="icon"><?php foreach ($catIcons as $iv => $il): ?><option value="<?= e($iv) ?>" <?= ($r['icon'] ?? 'box') === $iv ? 'selected' : '' ?>><?= e($il) ?> icon</option><?php endforeach; ?></select><?php endif; ?>
        <button class="btn btn-primary btn-sm" type="submit">Save</button><button class="btn btn-ghost btn-sm" type="button" data-edit-cancel>Cancel</button>
      </form>
    </li>
  <?php endforeach; ?>
  </ul>
</section>
<?php endforeach; ?>
</div>
<?php admin_footer();
