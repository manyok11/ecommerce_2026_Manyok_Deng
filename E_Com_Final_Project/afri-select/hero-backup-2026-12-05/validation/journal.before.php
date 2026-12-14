<?php
require __DIR__ . '/../app/bootstrap.php';
$gallery = db_all(
    "SELECT p.id,p.name,p.slug,p.image,b.name brand_name
     FROM products p LEFT JOIN brands b ON b.id=p.brand_id
     WHERE p.status='active' AND p.image IS NOT NULL AND p.image<>''
     ORDER BY p.updated_at DESC,p.id DESC LIMIT 12"
);
page_header('Blog & Gallery', 'journal'); ?>
<section class="page-intro page-intro-journal">
  <span class="eyebrow">Ideas for choosing well</span>
  <h1>Blog &amp; Gallery</h1>
  <p>Practical product-selection notes and a gallery of products currently listed by the store. Always check the live product page for the latest model, stock and warranty details.</p>
</section>

<section class="section">
  <div class="section-head"><div><span class="eyebrow">Buying guides</span><h2>A few useful things to consider</h2></div></div>
  <div class="story-grid">
    <article class="story-card"><span class="story-tag">TVs &amp; displays</span><h3>Choosing a television for your room</h3><p>Consider viewing distance, room brightness, screen size and the ports you need for your other devices.</p><a href="<?= e(url('shop.php?q=' . rawurlencode('TV'))) ?>">Explore televisions &rarr;</a></article>
    <article class="story-card"><span class="story-tag">Cooling</span><h3>Before choosing an air conditioner</h3><p>Room size, heat exposure, power supply and installation requirements can all affect which unit suits your space.</p><a href="<?= e(url('shop.php?q=' . rawurlencode('air conditioner'))) ?>">Explore air conditioners &rarr;</a></article>
    <article class="story-card"><span class="story-tag">Computing</span><h3>Check printer supplies before you buy</h3><p>Match consumables to the exact printer model and review cartridge type and page-yield information where available.</p><a href="<?= e(url('shop.php?q=' . rawurlencode('printer'))) ?>">Explore printers &rarr;</a></article>
  </div>
</section>

<section class="section">
  <div class="section-head"><div><span class="eyebrow">Product gallery</span><h2>From the current catalogue</h2><p>Images are managed with product listings and link to their details.</p></div></div>
  <?php if ($gallery): ?>
    <div class="gallery-grid">
      <?php foreach ($gallery as $item): ?>
      <a class="gallery-item" href="<?= e(url('product.php?s=' . rawurlencode($item['slug']))) ?>">
        <img src="<?= e(product_img($item['image'])) ?>" alt="<?= e($item['name']) ?>" loading="lazy" width="480" height="360">
        <span><small><?= e($item['brand_name'] ?? 'AFRIX catalogue') ?></small><strong><?= e($item['name']) ?></strong></span>
      </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="card panel"><h3>Product photos are being added</h3><p>When staff add product images to the catalogue, they will appear in this gallery.</p><a class="btn btn-primary btn-sm" href="<?= e(url('shop.php')) ?>">Browse the catalogue</a></div>
  <?php endif; ?>
</section>
<?php page_footer();
