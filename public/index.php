<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/index.php  (page: Home)
 * AI contribution: 20% generated or assisted by AI  |  80% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The rotating orbit animation on the hero section was built with AI from my description of what I
 *     wanted.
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
 *   - I wrote the trust cards copy, chose the category layout and decided which products appear on the
 *     home page.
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
$cats = db_all("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.status='active') n FROM categories c ORDER BY c.name");
$featured = db_all("SELECT p.*, b.name brand_name, c.icon cat_icon, c.name cat_name FROM products p LEFT JOIN brands b ON b.id=p.brand_id LEFT JOIN categories c ON c.id=p.category_id WHERE p.status='active' ORDER BY p.created_at DESC, p.id DESC LIMIT 8");
$brands = db_all("SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id=b.id AND p.status='active') n FROM brands b ORDER BY b.name");

// Hero data: live stock count and brand count.
$inStock = (int)db_val("SELECT COUNT(*) FROM products WHERE status='active' AND stock>0");
$catImg = ['tv' => 'televisions', 'fridge' => 'refrigerators', 'wind' => 'air-conditioners', 'laptop' => 'laptops', 'printer' => 'printers', 'plug' => 'accessories'];
page_header('Home', 'home'); ?>
<section class="home-hero" aria-labelledby="home-title">
  <div class="home-hero-copy">
    <span class="eyebrow eyebrow-dark"><?= e(cfg('business_name')) ?> &middot; Juba, South Sudan</span>
    <h1 id="home-title">Genuine electronics &amp; appliances, <span class="accent">ready to order.</span></h1>
    <p class="lede">Browse the range, compare specifications and add the accessories our team has verified as compatible. Order as a guest in a few steps, or create an account to keep every order in one place.</p>
    <div class="row hero-cta">
      <a class="btn btn-primary btn-lg" href="<?= e(url('shop.php')) ?>">Shop the range <span aria-hidden="true">&rarr;</span></a>
      <a class="btn btn-ghost btn-lg" href="<?= e(url('track.php')) ?>">Track an order</a>
    </div>
    <dl class="hero-facts">
      <div><dt><?= (int)$inStock ?></dt><dd>products in stock</dd></div>
      <div><dt><?= count($brands) ?></dt><dd>trusted brands</dd></div>
      <div><dt>Guest</dt><dd>checkout, no account needed</dd></div>
    </dl>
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
        <div class="orbit-node node-tv" data-orbit-node="0"><img src="<?= e(asset('img/categories/televisions.jpg')) ?>" alt="" width="90" height="90"></div>
        <div class="orbit-node node-fridge" data-orbit-node="1"><img src="<?= e(asset('img/categories/refrigerators.jpg')) ?>" alt="" width="90" height="90"></div>
        <div class="orbit-node node-laptop" data-orbit-node="2"><img src="<?= e(asset('img/categories/laptops.jpg')) ?>" alt="" width="90" height="90"></div>
        <div class="orbit-node node-printer" data-orbit-node="3"><img src="<?= e(asset('img/categories/printers.jpg')) ?>" alt="" width="90" height="90"></div>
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

<section class="trust" aria-label="Why shop with AFRIX">
  <?php $trust = [
      ['shield', 'emerald', 'Secure checkout', 'Prices, stock and payments checked on the server.', 'policy.php?p=privacy', 'How we protect you'],
      ['truck', 'gold', 'Delivery or collection', 'Doorstep delivery in Juba or showroom pickup.', 'policy.php?p=warranty', 'Delivery &amp; insurance'],
      ['link', 'blue', 'Compatible add-ons', 'Accessories verified by the store, never guessed.', 'shop.php', 'Browse products'],
      ['award', 'coral', 'Support &amp; warranty', 'Genuine spare parts and after-sales help.', 'service.php', 'Service center'],
  ];
  foreach ($trust as $i => [$ic, $tone, $title, $text, $href, $cta]): ?>
  <a class="trust-item fx-spot" data-tone="<?= $tone ?>" href="<?= e(url($href)) ?>" data-reveal style="--i:<?= $i ?>">
    <span class="trust-ico" aria-hidden="true"><?= icon($ic) ?></span>
    <span class="trust-text"><b><?= $title ?></b><span><?= e($text) ?></span><em class="trust-cta"><?= $cta ?> <span aria-hidden="true">&rarr;</span></em></span>
  </a>
  <?php endforeach; ?>
</section>

<section class="section" id="brands">
  <div class="section-head">
    <div><span class="eyebrow">Shop by category</span>
      <h2>Everything for home and business</h2>
      <p>From televisions and refrigerators to laptops, printers and the accessories that go with them.</p></div>
    <a href="<?= e(url('shop.php')) ?>">View all products &rarr;</a>
  </div>
  <?php if ($cats): ?>
  <div class="cat-grid">
    <?php foreach ($cats as $c): $img = $catImg[$c['icon']] ?? null; ?>
    <a class="cat-card" href="<?= e(url('shop.php?cat=' . (int)$c['id'])) ?>">
      <span class="cat-media"><?php if ($img): ?><img loading="lazy" src="<?= e(asset('img/categories/' . $img . '.jpg')) ?>" alt="" width="400" height="300"><?php else: ?><?= icon(cat_icon($c['icon'])) ?><?php endif; ?></span>
      <span class="cat-body"><b><?= e($c['name']) ?></b><span><?= (int)$c['n'] ?> product<?= (int)$c['n'] === 1 ? '' : 's' ?> available</span></span>
      <span class="cat-go" aria-hidden="true">&rarr;</span>
    </a>
    <?php endforeach; ?>
  </div>
  <?php else: ?><div class="card panel">Categories will appear here once products are published.</div><?php endif; ?>
</section>

<section class="promo-pair" aria-label="Featured collections">
  <a class="promo" href="<?= e(url('shop.php?q=' . rawurlencode('LG'))) ?>">
    <img loading="lazy" src="<?= e(asset('img/categories/hero-kitchen.jpg')) ?>" alt="" width="900" height="600">
    <span class="promo-copy"><span class="eyebrow">For the home</span><b>Kitchen &amp; living, by LG</b><span>Refrigerators, televisions and cooling with warranty details shown upfront.</span><span class="promo-link">Shop LG &rarr;</span></span>
  </a>
  <a class="promo" href="<?= e(url('shop.php?q=' . rawurlencode('HP'))) ?>">
    <img loading="lazy" src="<?= e(asset('img/categories/laptops.jpg')) ?>" alt="" width="900" height="600">
    <span class="promo-copy"><span class="eyebrow">For work &amp; study</span><b>Computing &amp; printing, by HP</b><span>Laptops, printers and the supplies that match them.</span><span class="promo-link">Shop HP &rarr;</span></span>
  </a>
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
