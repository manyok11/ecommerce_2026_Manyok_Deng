<?php
require __DIR__ . '/../app/bootstrap.php';
expire_unpaid_orders_maybe();
$cats = db_all("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.status='active') n FROM categories c ORDER BY c.name");
$featured = db_all("SELECT p.*, b.name brand_name, c.icon cat_icon, c.name cat_name FROM products p LEFT JOIN brands b ON b.id=p.brand_id LEFT JOIN categories c ON c.id=p.category_id WHERE p.status='active' ORDER BY p.created_at DESC, p.id DESC LIMIT 8");
$brands = db_all("SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id=b.id AND p.status='active') n FROM brands b ORDER BY b.name");

// Hero data: the flagship pick (highest-priced in-stock main product), its verified accessories and live stock.
$stock = db_one("SELECT COUNT(*) n FROM products WHERE status='active' AND stock>0");
$inStock = (int)($stock['n'] ?? 0);
$spot = db_one("SELECT p.*, b.name brand_name, c.icon cat_icon, c.name cat_name FROM products p LEFT JOIN brands b ON b.id=p.brand_id LEFT JOIN categories c ON c.id=p.category_id WHERE p.status='active' AND p.stock>0 AND COALESCE(c.icon,'')<>'plug' ORDER BY p.price_cents DESC, p.id DESC LIMIT 1");
$pairs = $spot ? db_all("SELECT p.name, p.slug, c.icon cat_icon FROM product_compat pc JOIN products p ON p.id=pc.accessory_id LEFT JOIN categories c ON c.id=p.category_id WHERE pc.product_id=? AND p.status='active' ORDER BY p.name LIMIT 2", [(int)$spot['id']]) : [];
$freeOver = (int)cfg('free_delivery_over_cents', 0);
page_header('Home', 'home'); ?>
<section class="hx" aria-labelledby="hx-title">
  <div class="hx-bg" aria-hidden="true"></div>

  <div class="hx-copy">
    <span class="hx-live hx-rise" style="--i:0">
      <span class="hx-dot" aria-hidden="true"></span>
      <?= $inStock ? (int)$inStock . ' products in stock' : 'Now taking orders' ?> <span class="hx-live-loc">&middot; Juba, South Sudan</span>
    </span>
    <h1 id="hx-title" class="hx-rise" style="--i:1">Genuine electronics &amp; appliances, <em>ready to order.</em></h1>
    <p class="hx-lede hx-rise" style="--i:2">Browse the range, compare specifications and add the accessories our team has verified as compatible. Shop as a guest or sign in to keep every order in one place.</p>

    <form class="hx-search hx-rise" style="--i:3" action="<?= e(url('shop.php')) ?>" method="get" role="search">
      <label class="sr-only" for="hx-q">Search products</label>
      <?= icon('search') ?>
      <input id="hx-q" type="search" name="q" maxlength="80" placeholder="Search TVs, fridges, laptops&hellip;" autocomplete="off">
      <button class="btn btn-gold" type="submit">Search</button>
    </form>

    <div class="hx-cta hx-rise" style="--i:4">
      <a class="btn btn-gold btn-lg" href="<?= e(url('shop.php')) ?>">Shop the range <span class="hx-arrow" aria-hidden="true">&rarr;</span></a>
      <a class="btn btn-outline btn-lg" href="<?= e(url('track.php')) ?>">Track an order</a>
    </div>

    <?php if ($cats): ?>
    <nav class="hx-cats hx-rise" style="--i:5" aria-label="Popular categories">
      <span class="hx-cats-label">Popular</span>
      <?php $chipCats = $cats; usort($chipCats, fn($a, $b) => (($a['icon'] === 'plug') <=> ($b['icon'] === 'plug')) ?: strcmp($a['name'], $b['name'])); ?>
      <?php foreach (array_slice($chipCats, 0, 6) as $c): ?>
      <a href="<?= e(url('shop.php?cat=' . (int)$c['id'])) ?>"><?= icon(cat_icon($c['icon'])) ?><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>
  </div>

  <ul class="hx-bento" role="list">
    <?php if ($spot): $spotUrl = url('product.php?s=' . rawurlencode($spot['slug'])); ?>
    <li class="hx-card hx-spot hx-rise" style="--i:2" data-glow>
      <div class="hx-spot-art" aria-hidden="true">
        <?php if (!empty($spot['image'])): ?>
          <img src="<?= e(product_img($spot['image'])) ?>" alt="" width="320" height="240">
        <?php else: ?>
          <span class="hx-ring hx-ring-1"></span><span class="hx-ring hx-ring-2"></span>
          <span class="hx-spot-icon"><?= icon(cat_icon($spot['cat_icon'] ?? '')) ?></span>
        <?php endif; ?>
        <span class="hx-tag">Flagship pick</span>
      </div>
      <div class="hx-spot-body">
        <?php if (!empty($spot['brand_name'])): ?><span class="eyebrow eyebrow-dark"><?= e($spot['brand_name']) ?><?= !empty($spot['cat_name']) ? ' &middot; ' . e($spot['cat_name']) : '' ?></span><?php endif; ?>
        <h2 class="hx-spot-name"><a href="<?= e($spotUrl) ?>"><?= e($spot['name']) ?></a></h2>
        <div class="hx-spot-row">
          <strong class="hx-price"><?= e(money($spot['price_cents'])) ?></strong>
          <span class="hx-stock"><span class="hx-dot" aria-hidden="true"></span><?= (int)$spot['stock'] ?> in stock</span>
        </div>
        <span class="hx-more" aria-hidden="true">View product &rarr;</span>
      </div>
    </li>
    <?php endif; ?>

    <li class="hx-card hx-stat hx-rise" style="--i:3" data-glow>
      <span class="hx-ico"><?= icon('shield') ?></span>
      <strong class="hx-num"><?= count($cats) ?></strong>
      <span class="hx-label">categories of genuine, traceable stock</span>
    </li>

    <li class="hx-card hx-stat hx-rise" style="--i:4" data-glow>
      <span class="hx-ico"><?= icon('truck') ?></span>
      <?php if ($freeOver > 0): ?>
      <strong class="hx-num hx-num-sm">Free delivery</strong>
      <span class="hx-label">on Juba orders over <?= e(money($freeOver)) ?>, or collect from the showroom</span>
      <?php else: ?>
      <strong class="hx-num hx-num-sm">Juba delivery</strong>
      <span class="hx-label">to your door, or collect from the showroom</span>
      <?php endif; ?>
    </li>

    <li class="hx-card hx-pair hx-rise" style="--i:5" data-glow>
      <div class="hx-pair-head">
        <span class="hx-ico"><?= icon('link') ?></span>
        <div>
          <strong>Verified pairings</strong>
          <span>Accessories our team has checked before they are listed.</span>
        </div>
      </div>
      <?php if ($spot && $pairs): ?>
      <div class="hx-pair-chain" aria-label="Accessories verified for the <?= e($spot['name']) ?>">
        <span class="hx-chip hx-chip-main"><?= icon(cat_icon($spot['cat_icon'] ?? '')) ?><?= e($spot['name']) ?></span>
        <?php foreach ($pairs as $a): ?>
        <span class="hx-plus" aria-hidden="true">+</span>
        <a class="hx-chip" href="<?= e(url('product.php?s=' . rawurlencode($a['slug']))) ?>"><?= icon(cat_icon($a['cat_icon'] ?? '')) ?><?= e($a['name']) ?></a>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="hx-pair-chain"><span class="hx-chip"><?= icon('check') ?>Warranty shown before checkout</span><span class="hx-chip"><?= icon('check') ?>Genuine spare parts</span></div>
      <?php endif; ?>
    </li>
  </ul>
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
