<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/lg-products.php  (page: LG products)
 * AI contribution: 18% generated or assisted by AI  |  82% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Category panel layout was drafted with AI.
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
 *   - AFRI General Trading is an LG partner — I decided this page was important and what it should say.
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
$lgBrandId = (int)(db_val("SELECT id FROM brands WHERE slug='lg' OR LOWER(name)='lg' ORDER BY (slug='lg') DESC LIMIT 1") ?? 0);
$products = db_all(
    "SELECT p.*, b.name brand_name FROM products p
     JOIN brands b ON b.id=p.brand_id
     WHERE p.status='active' AND (b.slug='lg' OR LOWER(b.name)='lg')
     ORDER BY p.created_at DESC, p.id DESC LIMIT 24"
);
// Real figures for the header panel (all from the catalogue, nothing hard-coded).
$lgCats = db_all("SELECT c.id, c.name, c.icon, COUNT(*) n FROM products p JOIN brands b ON b.id=p.brand_id JOIN categories c ON c.id=p.category_id
                  WHERE p.status='active' AND (b.slug='lg' OR LOWER(b.name)='lg') GROUP BY c.id, c.name, c.icon ORDER BY n DESC, c.name LIMIT 4");
$inStock = count(array_filter($products, fn($x) => (int)$x['stock'] > 0));
$maxWarranty = $products ? max(array_map(fn($x) => (int)$x['warranty_months'], $products)) : 0;
page_header('LG Products', 'lg'); ?>
<section class="page-intro page-intro-lg svc-hero">
  <div class="svc-hero-copy">
    <span class="eyebrow">LG product range</span>
    <h1>Explore LG products</h1>
    <p>Browse LG products currently listed in the AFRIX catalogue. Product specifications, stock status, warranty details and available fulfilment options are shown on each product page.</p>
    <div class="row"><a class="btn btn-gold" href="<?= e(url('shop.php?brand=' . $lgBrandId)) ?>" data-magnetic>View LG products in the shop</a><a class="btn btn-ghost" href="<?= e(url('compare.php')) ?>"><?= icon('compare') ?> Compare models</a></div>
  </div>
  <aside class="svc-panel lg-panel fx-spot" aria-label="LG at AFRIX">
    <span class="svc-panel-kicker">LG at AFRIX</span>
    <?php if ($lgCats): ?>
    <div class="svc-tiles">
      <?php foreach ($lgCats as $c): $img = cat_image($c['icon']); ?>
      <a class="svc-tile lg-tile" href="<?= e(url('shop.php?brand=' . $lgBrandId . '&cat=' . (int)$c['id'])) ?>">
        <span class="lg-thumb" aria-hidden="true"><?php if ($img): ?><img src="<?= e($img) ?>" alt="" width="44" height="44" loading="lazy"><?php else: ?><?= icon(cat_icon($c['icon'])) ?><?php endif; ?></span>
        <b><?= e($c['name']) ?></b><small><?= (int)$c['n'] ?> LG model<?= (int)$c['n'] === 1 ? '' : 's' ?></small>
      </a>
      <?php endforeach; ?>
      <?php if (count($lgCats) % 2 === 1): ?>
      <a class="svc-tile lg-tile lg-tile-all" href="<?= e(url('shop.php?brand=' . $lgBrandId)) ?>"><span class="lg-thumb" aria-hidden="true"><?= icon('grid') ?></span><b>All LG products</b><small>Every category</small></a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <dl class="lg-stats">
      <div><dt><?= count($products) ?></dt><dd>LG products</dd></div>
      <div><dt><?= $inStock ?></dt><dd>in stock now</dd></div>
      <div><dt><?= $maxWarranty ? (int)$maxWarranty : '&ndash;' ?></dt><dd><?= $maxWarranty ? 'months longest warranty' : 'warranty shown per item' ?></dd></div>
    </dl>
  </aside>
</section>

<section class="section">
  <div class="section-head">
    <div><span class="eyebrow">Current catalogue</span><h2>LG products</h2></div>
    <span class="hint"><?= count($products) ?> listed</span>
  </div>
  <?php if ($products): ?>
    <div class="products"><?php foreach ($products as $product) product_card($product); ?></div>
  <?php else: ?>
    <div class="card panel"><h3>No LG products are listed right now</h3><p>Check the full shop or contact the team to ask about availability.</p><div class="row"><a class="btn btn-primary btn-sm" href="<?= e(url('shop.php')) ?>">Browse all products</a><a class="btn btn-ghost btn-sm" href="<?= e(url('contact.php')) ?>">Ask the team</a></div></div>
  <?php endif; ?>
</section>
<?php page_footer();
