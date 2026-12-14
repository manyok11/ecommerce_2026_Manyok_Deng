<?php
require __DIR__ . '/../app/bootstrap.php';
$lgBrandId = (int)(db_val("SELECT id FROM brands WHERE slug='lg' OR LOWER(name)='lg' ORDER BY (slug='lg') DESC LIMIT 1") ?? 0);
$products = db_all(
    "SELECT p.*, b.name brand_name FROM products p
     JOIN brands b ON b.id=p.brand_id
     WHERE p.status='active' AND (b.slug='lg' OR LOWER(b.name)='lg')
     ORDER BY p.created_at DESC, p.id DESC LIMIT 24"
);
page_header('LG Products', 'lg'); ?>
<section class="page-intro page-intro-lg">
  <span class="eyebrow">LG product range</span>
  <h1>Explore LG products</h1>
  <p>Browse LG products currently listed in the AFRIX catalogue. Product specifications, stock status, warranty details and available fulfilment options are shown on each product page.</p>
  <a class="btn btn-gold" href="<?= e(url('shop.php?brand=' . $lgBrandId)) ?>">View LG products in the shop</a>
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
