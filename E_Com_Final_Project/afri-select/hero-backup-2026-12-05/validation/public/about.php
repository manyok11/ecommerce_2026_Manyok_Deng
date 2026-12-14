<?php
require __DIR__ . '/../app/bootstrap.php';
page_header('About Us', 'about'); ?>
<section class="page-intro">
  <span class="eyebrow">About <?= e(cfg('business_name')) ?></span>
  <h1>Local knowledge. Practical technology.</h1>
  <p><?= e(cfg('business_name')) ?> serves customers in Juba with electronics, home appliances, computers, printers and related accessories. AFRIX brings selected products and online ordering together in one place.</p>
  <div class="row"><a class="btn btn-gold" href="<?= e(url('shop.php')) ?>">Explore the shop</a><a class="btn btn-ghost" href="<?= e(url('contact.php')) ?>">Contact the team</a></div>
</section>

<section class="section">
  <div class="section-head"><div><span class="eyebrow">What we do</span><h2>Products for homes and organizations</h2></div></div>
  <div class="info-grid">
    <article class="info-card"><?= icon('home') ?><h3>Home appliances</h3><p>Explore televisions, refrigerators, air conditioners and other appliances listed in the current catalogue.</p></article>
    <article class="info-card"><?= icon('laptop') ?><h3>Computing &amp; printing</h3><p>Browse computers, printers and related supplies for home, office and institutional use.</p></article>
    <article class="info-card"><?= icon('plug') ?><h3>Related accessories</h3><p>Find accessories and product pairings that the store has reviewed for compatibility.</p></article>
  </div>
</section>

<section class="band">
  <span class="eyebrow">A more convenient way to shop</span>
  <h2>From product discovery to order tracking.</h2>
  <p>AFRIX lets customers search, compare specifications, check listed availability, place orders and follow order progress. Delivery, collection, warranty and payment details are shown according to the options configured by the business.</p>
  <div class="row"><a class="btn btn-gold" href="<?= e(url('shop.php')) ?>">Browse products</a><a class="btn btn-outline" href="<?= e(url('track.php')) ?>">Track an order</a></div>
</section>
<?php page_footer();
