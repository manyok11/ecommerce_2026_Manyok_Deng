<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/shop.php  (page: Shop)
 * AI contribution: 25% generated or assisted by AI  |  75% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The search + filter + sort + pagination query structure was drafted with AI help.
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
 *   - I decided which filters to offer (category, brand, in-stock, sort) based on how the business
 *     actually sells.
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
expire_unpaid_orders_maybe();
$q = clean_text($_GET['q'] ?? '', 80); $cat = (int)($_GET['cat'] ?? 0); $brand = (int)($_GET['brand'] ?? 0);
$sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'new'; $stock = !empty($_GET['instock']);
$sorts = ['new' => 'p.id DESC', 'price_asc' => 'p.price_cents ASC', 'price_desc' => 'p.price_cents DESC', 'name' => 'p.name ASC'];
if (!isset($sorts[$sort])) $sort = 'new';
$where = ["p.status='active'"]; $par = [];
if ($q !== '') { $like = '%' . addcslashes($q, '%_\\') . '%'; $where[] = '(p.name LIKE ? OR p.short_desc LIKE ? OR p.sku LIKE ?)'; array_push($par, $like, $like, $like); }
if ($cat) { $where[] = 'p.category_id=?'; $par[] = $cat; }
if ($brand) { $where[] = 'p.brand_id=?'; $par[] = $brand; }
if ($stock) $where[] = 'p.stock>0';
$W = implode(' AND ', $where);
$total = (int)db_val("SELECT COUNT(*) FROM products p WHERE $W", $par);
$pg = paginate($total, 12, (int)($_GET['page'] ?? 1));
$rows = db_all("SELECT p.*, b.name brand_name FROM products p LEFT JOIN brands b ON b.id=p.brand_id WHERE $W ORDER BY {$sorts[$sort]} LIMIT {$pg['per']} OFFSET {$pg['offset']}", $par);
$cats = db_all('SELECT id,name FROM categories ORDER BY name'); $brands = db_all('SELECT id,name FROM brands ORDER BY name');
page_header('Shop', 'shop'); ?>
<h1>Shop</h1>
<form class="card filters" method="get">
  <div><label for="q">Search</label><input id="q" type="search" name="q" value="<?= e($q) ?>" maxlength="80"></div>
  <div><label for="cat">Category</label><select id="cat" name="cat"><option value="0">All</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
  <div><label for="brand">Brand</label><select id="brand" name="brand"><option value="0">All</option><?php foreach ($brands as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $brand === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
  <div><label for="sort">Sort</label><select id="sort" name="sort"><option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Newest</option><option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option><option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option><option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option></select></div>
  <div class="row"><label style="margin:0"><input type="checkbox" name="instock" value="1" <?= $stock ? 'checked' : '' ?>> In stock</label><button class="btn btn-primary btn-sm" type="submit">Apply</button><a class="btn btn-ghost btn-sm" href="<?= e(url('shop.php')) ?>">Reset</a></div>
</form>
<p class="hint" style="margin:1rem 0"><?= (int)$total ?> product<?= $total === 1 ? '' : 's' ?> found</p>
<?php if (!$rows): ?>
  <div class="card panel"><h3>No matching products</h3><p>Try different keywords or clear the filters.</p><a class="btn btn-primary btn-sm" href="<?= e(url('shop.php')) ?>">Clear filters</a></div>
<?php else: ?><div class="products"><?php foreach ($rows as $p) product_card($p); ?></div>
<?php pager($pg, array_filter(['q' => $q, 'cat' => $cat, 'brand' => $brand, 'sort' => $sort, 'instock' => $stock ? 1 : null])); endif;
page_footer();
