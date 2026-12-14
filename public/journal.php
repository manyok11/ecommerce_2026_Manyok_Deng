<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/journal.php  (page: Blog & gallery)
 * AI contribution: 15% generated or assisted by AI  |  85% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Mosaic layout drafted with AI.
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
 *   - I wrote the buying guide content and chose which photos to use.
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
$gallery = db_all(
    "SELECT p.id,p.name,p.slug,p.image,b.name brand_name
     FROM products p LEFT JOIN brands b ON b.id=p.brand_id
     WHERE p.status='active' AND p.image IS NOT NULL AND p.image<>''
     ORDER BY p.updated_at DESC,p.id DESC LIMIT 12"
);
page_header('Blog & Gallery', 'journal'); ?>
<?php
$cat = fn($f) => asset('img/categories/' . $f . '.jpg');
// Header mosaic: the store's own photos (product uploads vary too much in quality to lead the page).
$mosaic = [
    ['src' => asset('img/categories/hero-living.jpg'), 'href' => url('shop.php?q=TV'), 'label' => 'Living room & TVs'],
    ['src' => $cat('refrigerators'), 'href' => url('shop.php?q=' . rawurlencode('refrigerator')), 'label' => 'Refrigerators'],
    ['src' => $cat('laptops'), 'href' => url('shop.php?q=laptop'), 'label' => 'Laptops'],
];
$guides = [
    ['emerald', 'tv', 'televisions', 'TVs &amp; displays', 'Choosing a television for your room', 'Consider viewing distance, room brightness, screen size and the ports you need for your other devices.', 'TV', 'Explore televisions'],
    ['blue', 'wind', 'air-conditioners', 'Cooling', 'Before choosing an air conditioner', 'Room size, heat exposure, power supply and installation requirements can all affect which unit suits your space.', 'air conditioner', 'Explore air conditioners'],
    ['gold', 'printer', 'printers', 'Computing', 'Check printer supplies before you buy', 'Match consumables to the exact printer model and review cartridge type and page-yield information where available.', 'printer', 'Explore printers'],
];
?>
<section class="page-intro page-intro-journal svc-hero">
  <div class="svc-hero-copy">
    <span class="eyebrow">Ideas for choosing well</span>
    <h1>Blog &amp; Gallery</h1>
    <p>Practical product-selection notes and a gallery of products currently listed by the store. Always check the live product page for the latest model, stock and warranty details.</p>
    <div class="row"><a class="btn btn-gold" href="#guides" data-magnetic>Read the buying guides</a><a class="btn btn-ghost" href="#gallery"><?= icon('grid') ?> View the gallery</a></div>
  </div>
  <div class="jr-mosaic">
    <?php foreach ($mosaic as $i => $m): ?>
    <a class="jr-tile jr-tile-<?= [1, 2, 4][$i] ?>" href="<?= e($m['href']) ?>"><img src="<?= e($m['src']) ?>" alt="<?= e($m['label']) ?>" width="480" height="360" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?>><span><?= e($m['label']) ?></span></a>
    <?php endforeach; ?>
    <span class="ac-badge jr-badge" aria-hidden="true"><span class="ac-badge-ico coral"><?= icon('sparkle') ?></span><span><b><?= count($guides) ?> buying guides</b><small><?= count($gallery) ?> photos in the gallery</small></span></span>
  </div>
</section>

<section class="section" id="guides">
  <div class="section-head"><div><span class="eyebrow">Buying guides</span><h2>A few useful things to consider</h2></div></div>
  <div class="jr-guides">
    <?php foreach ($guides as $i => [$tone, $ic, $img, $tag, $title, $text, $q, $cta]): ?>
    <article class="jr-guide fx-spot" data-tone="<?= $tone ?>" data-reveal style="--i:<?= $i ?>">
      <div class="jr-guide-media"><img src="<?= e($cat($img)) ?>" alt="" width="900" height="600" loading="lazy"><span class="jr-guide-ico" aria-hidden="true"><?= icon($ic) ?></span></div>
      <div class="jr-guide-body">
        <span class="jr-tag"><?= $tag ?></span>
        <h3><?= e($title) ?></h3>
        <p><?= e($text) ?></p>
        <a class="jr-guide-link" href="<?= e(url('shop.php?q=' . rawurlencode($q))) ?>"><?= e($cta) ?> <span aria-hidden="true">&rarr;</span></a>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="section" id="gallery">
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
