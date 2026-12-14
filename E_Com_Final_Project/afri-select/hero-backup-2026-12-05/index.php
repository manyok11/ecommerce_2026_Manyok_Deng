<?php
require __DIR__ . '/../app/bootstrap.php';
expire_unpaid_orders_maybe();
$cats = db_all("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.status='active') n FROM categories c ORDER BY c.name");
$featured = db_all("SELECT p.*, b.name brand_name FROM products p LEFT JOIN brands b ON b.id=p.brand_id WHERE p.status='active' ORDER BY p.created_at DESC, p.id DESC LIMIT 8");
$brands = db_all("SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id=b.id AND p.status='active') n FROM brands b ORDER BY b.name");
page_header('Home', 'home'); ?>
<section class="hero">
  <div>
    <span class="eyebrow"><?= e(cfg('business_name')) ?> &middot; Juba, South Sudan</span>
    <h1>Genuine electronics &amp; appliances, ready to order.</h1>
    <p>Browse the range, compare specifications and add the accessories our team has verified as compatible. Shop as a guest or sign in to keep every order in one place.</p>
    <div class="row">
      <a class="btn btn-gold" href="<?= e(url('shop.php')) ?>">Shop the range</a>
      <a class="btn btn-outline" href="<?= e(url('track.php')) ?>">Track an order</a>
    </div>
    <div class="assure">
      <span><?= icon('check') ?> Genuine products</span>
      <span><?= icon('check') ?> Verified accessories</span>
      <span><?= icon('check') ?> Warranty shown before checkout</span>
    </div>
  </div>
  <div class="orbit-carousel" data-orbit-carousel data-tone="emerald" role="region" aria-roledescription="carousel" aria-label="AFRIX shopping benefits">
    <div class="orbit-stage" aria-hidden="true">
      <div class="orbit orbit-one"></div>
      <div class="orbit orbit-two"></div>
      <div class="orbit orbit-three"></div>
      <div class="orbit-center">
        <span class="orbit-center-mark"><?= logo_svg(48) ?></span>
        <strong>AFRIX</strong>
        <small>SELECT · JUBA</small>
      </div>
      <div class="orbit-node-layer">
        <div class="orbit-node node-tv" data-orbit-node="0"><?= icon('tv') ?></div>
        <div class="orbit-node node-fridge" data-orbit-node="1"><?= icon('fridge') ?></div>
        <div class="orbit-node node-laptop" data-orbit-node="2"><?= icon('laptop') ?></div>
        <div class="orbit-node node-printer" data-orbit-node="3"><?= icon('printer') ?></div>
      </div>
      <span class="orbit-pill pill-top"><?= icon('shield') ?><span>Genuine goods</span></span>
      <span class="orbit-pill pill-right"><?= icon('link') ?><span>Verified pairings</span></span>
      <span class="orbit-pill pill-bottom"><?= icon('truck') ?><span>Juba delivery</span></span>
    </div>
    <div class="orbit-caption" aria-live="polite" aria-atomic="true">
      <span class="orbit-caption-kicker" data-orbit-kicker>THE AFRIX STANDARD</span>
      <strong data-orbit-title>Genuine products</strong>
      <span data-orbit-copy>Thoughtfully selected electronics and appliances, with clear details before you order.</span>
    </div>
    <div class="orbit-controls">
      <button class="orbit-arrow" type="button" data-orbit-prev aria-label="Previous benefit">&larr;</button>
      <div class="orbit-dots" aria-label="Choose a benefit">
        <button class="orbit-dot is-active" type="button" data-orbit-go="0" aria-label="Show genuine products" aria-current="true"></button>
        <button class="orbit-dot" type="button" data-orbit-go="1" aria-label="Show verified accessories"></button>
        <button class="orbit-dot" type="button" data-orbit-go="2" aria-label="Show warranty details"></button>
        <button class="orbit-dot" type="button" data-orbit-go="3" aria-label="Show delivery and collection"></button>
      </div>
      <button class="orbit-arrow" type="button" data-orbit-next aria-label="Next benefit">&rarr;</button>
    </div>
  </div>
</section>

<section class="trust">
  <div class="trust-item"><?= icon('shield') ?><div><b>Secure checkout</b><span>Prices, stock and payments checked on the server.</span></div></div>
  <div class="trust-item"><?= icon('truck') ?><div><b>Delivery or collection</b><span>Doorstep delivery in Juba or showroom pickup.</span></div></div>
  <div class="trust-item"><?= icon('link') ?><div><b>Compatible add-ons</b><span>Accessories verified by the store, never guessed.</span></div></div>
  <div class="trust-item"><?= icon('award') ?><div><b>Support &amp; warranty</b><span>Genuine spare parts and after-sales help.</span></div></div>
</section>

<section class="section" id="brands">
  <div class="section-head">
    <div><span class="eyebrow">Shop by category</span>
      <h2>Everything for home and business</h2>
      <p>From televisions and refrigerators to laptops, printers and the accessories that go with them.</p></div>
    <a href="<?= e(url('shop.php')) ?>">View all products &rarr;</a>
  </div>
  <?php if ($cats): ?>
  <div class="brands-showcase">
    <?php foreach ($cats as $i => $c): ?>
    <a class="brand-tile" href="<?= e(url('shop.php?cat=' . (int)$c['id'])) ?>">
      <span class="idx"><?= sprintf('%02d', $i + 1) ?></span>
      <?= icon(cat_icon($c['icon'])) ?>
      <b><?= e($c['name']) ?></b>
      <span><?= (int)$c['n'] ?> product<?= (int)$c['n'] === 1 ? '' : 's' ?> available</span>
      <span class="go">Explore <?= e($c['name']) ?> &rarr;</span>
    </a>
    <?php endforeach; ?>
  </div>
  <?php else: ?><div class="card panel">Categories will appear here once products are published.</div><?php endif; ?>
</section>

<section class="band" id="values">
  <span class="eyebrow">Why buy from <?= e(cfg('site_name')) ?></span>
  <h2>The genuine-goods standard.</h2>
  <p>Every listing is backed by real stock, clear terms and accessories we have actually checked &mdash; so what you order is what arrives.</p>
  <div class="values">
    <div class="value"><div class="num">01</div><h3>Genuine products</h3><p>Sourced through official channels, sealed and traceable, with warranty support behind them.</p></div>
    <div class="value"><div class="num">02</div><h3>Verified compatibility</h3><p>Accessory pairings are confirmed by our team before they are shown on a product page.</p></div>
    <div class="value"><div class="num">03</div><h3>Terms shown upfront</h3><p>Warranty length, delivery options and collection details are visible before you pay.</p></div>
    <div class="value"><div class="num">04</div><h3>Delivery or collection</h3><p>Choose doorstep delivery in Juba or collect from the showroom when you check out.</p></div>
  </div>
</section>

<section class="section" id="serve">
  <div class="section-head">
    <div><span class="eyebrow">Built around your needs</span>
      <h2>Who we serve</h2>
      <p><?= e(cfg('business_name')) ?> supplies genuine electronics, home appliances and business equipment across Juba, South Sudan.</p></div>
  </div>
  <div class="serve">
    <div class="serve-card"><?= icon('home') ?><h3>Homes &amp; households</h3><p>Televisions, refrigerators, washing machines and air conditioners for comfortable everyday living.</p></div>
    <div class="serve-card"><?= icon('hotel') ?><h3>Hotels &amp; hospitality</h3><p>Appliances and cooling for guest rooms, kitchens and hospitality operations.</p></div>
    <div class="serve-card"><?= icon('building') ?><h3>Businesses &amp; offices</h3><p>Computers, printers and office equipment to keep day-to-day work running.</p></div>
    <div class="serve-card"><?= icon('users') ?><h3>NGOs &amp; institutions</h3><p>Electronics and equipment procurement, with enquiries and quotations on request.</p></div>
  </div>
</section>

<section class="section">
  <div class="section-head"><h2>Latest products</h2><a href="<?= e(url('shop.php')) ?>">View all</a></div>
  <?php if (!$featured): ?><div class="card panel">No products have been published yet.</div>
  <?php else: ?><div class="products"><?php foreach ($featured as $p) product_card($p); ?></div><?php endif; ?>
</section>

<?php if ($brands): ?>
<section class="section">
  <div class="section-head"><div><span class="eyebrow">Trusted brands</span><h2>Brands we carry</h2></div><a href="<?= e(url('shop.php')) ?>">Browse the shop &rarr;</a></div>
  <div class="cats">
    <?php foreach ($brands as $b): ?><a class="chip" href="<?= e(url('shop.php?brand=' . (int)$b['id'])) ?>"><?= e($b['name']) ?> <small>(<?= (int)$b['n'] ?>)</small></a><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="cta-band">
  <div>
    <h2>Ready to order?</h2>
    <p>Create a free account to track orders, save addresses and receive service updates &mdash; or check out as a guest in a few steps.</p>
  </div>
  <div class="row"><a class="btn btn-gold" href="<?= e(url('shop.php')) ?>">Start shopping</a><a class="btn btn-outline" href="<?= e(url('register.php')) ?>">Create an account</a></div>
</section>
<?php page_footer();
