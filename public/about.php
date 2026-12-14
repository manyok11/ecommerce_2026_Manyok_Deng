<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/about.php  (page: About)
 * AI contribution: 15% generated or assisted by AI  |  85% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Photo collage layout was drafted with AI.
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
 *   - All the about-us content, the story of AFRI General Trading and what makes the business different
 *     — I wrote all of that.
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
page_header('About Us', 'about'); ?>
<section class="page-intro svc-hero about-hero">
  <div class="svc-hero-copy">
    <span class="eyebrow">About <?= e(cfg('business_name')) ?></span>
    <h1>Local knowledge. Practical technology.</h1>
    <p><?= e(cfg('business_name')) ?> serves customers in Juba with electronics, home appliances, computers, printers and related accessories. AFRIX brings selected products and online ordering together in one place.</p>
    <div class="row"><a class="btn btn-gold" href="<?= e(url('shop.php')) ?>" data-magnetic>Explore the shop</a><a class="btn btn-ghost" href="<?= e(url('contact.php')) ?>">Contact the team</a></div>
  </div>
  <div class="about-collage" aria-hidden="true">
    <figure class="ac-photo ac-main"><img src="<?= e(asset('img/categories/hero-living.jpg')) ?>" alt="" width="720" height="900" fetchpriority="high"></figure>
    <figure class="ac-photo ac-top"><img src="<?= e(asset('img/categories/hero-kitchen.jpg')) ?>" alt="" width="900" height="600" loading="lazy"></figure>
    <figure class="ac-photo ac-bottom"><img src="<?= e(asset('img/categories/laptops.jpg')) ?>" alt="" width="900" height="600" loading="lazy"></figure>
    <span class="ac-badge ac-badge-loc"><span class="ac-badge-ico"><?= icon('pin') ?></span><span><b>Based in Juba</b><small>South Sudan</small></span></span>
    <span class="ac-badge ac-badge-cat"><span class="ac-badge-ico gold"><?= icon('check') ?></span><span><b>Genuine products</b><small>Verified by our team</small></span></span>
    <span class="ac-ring"></span>
  </div>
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
