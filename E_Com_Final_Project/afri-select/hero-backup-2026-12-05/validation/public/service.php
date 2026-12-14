<?php
require __DIR__ . '/../app/bootstrap.php';
page_header('Service Center', 'service'); ?>
<section class="page-intro page-intro-service">
  <span class="eyebrow">Service &amp; after-sales support</span>
  <h1>Support beyond the purchase.</h1>
  <p>Need help with installation, maintenance, a warranty question or a product issue? Contact the AFRI General Trading team in Juba to discuss your product and the support options currently available.</p>
  <div class="row"><a class="btn btn-gold" href="<?= e(url('contact.php?topic=Service%20enquiry')) ?>">Make a service enquiry</a><a class="btn btn-ghost" href="tel:<?= e(preg_replace('/\s+/', '', cfg('contact.phone'))) ?>">Call <?= e(cfg('contact.phone')) ?></a></div>
</section>

<section class="section">
  <div class="section-head"><div><span class="eyebrow">How to get help</span><h2>Start with a few details</h2></div></div>
  <div class="info-grid">
    <article class="info-card"><span class="info-number">01</span><h3>Tell us what you need</h3><p>Describe the appliance or equipment and the issue, installation or maintenance support you are asking about.</p></article>
    <article class="info-card"><span class="info-number">02</span><h3>Share the model details</h3><p>Where possible, include the product model, purchase date and a description of the issue. Do not include passwords or payment card details.</p></article>
    <article class="info-card"><span class="info-number">03</span><h3>Confirm availability</h3><p>The team can confirm whether support is available, any applicable warranty terms, timing and charges for your situation.</p></article>
  </div>
</section>

<div class="service-note">
  <?= icon('shield') ?>
  <p><strong>Service terms vary by product.</strong> Warranty coverage, eligibility, installation availability, service timing and fees must be confirmed with the business for your specific product. This page is an enquiry guide, not a service booking or warranty approval.</p>
</div>
<?php page_footer();
