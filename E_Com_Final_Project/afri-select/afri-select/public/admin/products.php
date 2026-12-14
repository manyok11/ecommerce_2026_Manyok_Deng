<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/admin/products.php  (page: Admin products)
 * AI contribution: 20% generated or assisted by AI  |  80% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Product table with archive/publish toggle drafted with AI.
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
 *   - I decided that archiving (not deleting) is safer so order history stays intact.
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

if (is_post()) {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0); $a = $_POST['action'] ?? '';
    if ($a === 'toggle') {
        $p = db_one('SELECT status,name FROM products WHERE id=?', [$id]);
        if ($p) { $new = $p['status'] === 'active' ? 'archived' : 'active'; db_exec('UPDATE products SET status=? WHERE id=?', [$new, $id]); audit('product_' . $new, 'product:' . $id, $p['name']); flash('success', 'Product ' . $new . '.'); }
    }
    redirect('admin/products.php');
}
$q = clean_text($_GET['q'] ?? '', 80); $st = $_GET['status'] ?? '';
$where = ['1=1']; $par = [];
if ($q !== '') { $l = '%' . addcslashes($q, '%_\\') . '%'; $where[] = '(p.name LIKE ? OR p.sku LIKE ?)'; array_push($par, $l, $l); }
if (in_array($st, ['draft', 'active', 'archived'], true)) { $where[] = 'p.status=?'; $par[] = $st; }
$W = implode(' AND ', $where);
$pg = paginate((int)db_val("SELECT COUNT(*) FROM products p WHERE $W", $par), 20, (int)($_GET['page'] ?? 1));
$rows = db_all("SELECT p.*, c.name cat, b.name brand FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE $W ORDER BY p.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $par);
admin_header('Products', 'products'); ?>
<div class="row between"><form class="row" method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name or SKU"><select name="status"><option value="">All</option><?php foreach (['draft', 'active', 'archived'] as $s): ?><option <?= $st === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><button class="btn btn-ghost btn-sm">Filter</button></form>
<a class="btn btn-primary" href="<?= e(url('admin/product_edit.php')) ?>">Add product</a></div>
<div class="table-wrap card" style="margin-top:1rem"><table class="table"><thead><tr><th></th><th>Product</th><th>SKU</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $p): ?><tr><td><img src="<?= e(product_img($p['image'])) ?>" alt=""></td><td><b><?= e($p['name']) ?></b><br><small class="hint"><?= e(trim(($p['brand'] ?? '') . ' ' . ($p['cat'] ?? ''))) ?></small></td><td><?= e($p['sku']) ?></td><td><?= e(money($p['price_cents'])) ?></td><td><?= $p['stock'] <= 5 ? badge((int)$p['stock'], $p['stock'] < 1 ? 'bad' : 'warn') : (int)$p['stock'] ?></td><td><?= badge($p['status'], $p['status'] === 'active' ? 'ok' : 'neutral') ?></td>
<td class="row"><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/product_edit.php?id=' . (int)$p['id'])) ?>">Edit</a>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-ghost btn-sm"><?= $p['status'] === 'active' ? 'Archive' : 'Publish' ?></button></form></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7">No products found.</td></tr><?php endif; ?></tbody></table></div>
<?php pager($pg, array_filter(['q' => $q, 'status' => $st])); admin_footer();
