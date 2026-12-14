<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/service.php  (page: Service center)
 * AI contribution: 15% generated or assisted by AI  |  85% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Step card layout drafted with AI.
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
 *   - The service process (bring in, assess, quote, repair) came from talking to the business owner.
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
$tel = preg_replace('/\s+/', '', cfg('contact.phone'));
$help = [   // what the Service center can help with (shown in the panel beside the heading)
    ['tools', 'emerald', 'Installation', 'Setup by our technicians'],
    ['clock', 'gold', 'Maintenance', 'Servicing and check-ups'],
    ['award', 'blue', 'Warranty claims', 'Manufacturer cover'],
    ['box', 'coral', 'Spare parts', 'Genuine replacements'],
];
$steps = [
    ['clipboard', 'emerald', 'Tell us what you need', 'Describe the appliance or equipment and the issue, installation or maintenance support you are asking about.'],
    ['tv', 'gold', 'Share the model details', 'Where possible, include the product model, purchase date and a description of the issue. Do not include passwords or payment card details.'],
    ['check', 'blue', 'Confirm availability', 'The team can confirm whether support is available, any applicable warranty terms, timing and charges for your situation.'],
];
page_header('Service Center', 'service'); ?>
<section class="page-intro page-intro-service svc-hero">
  <div class="svc-hero-copy">
    <span class="eyebrow">Service &amp; after-sales support</span>
    <h1>Support beyond the purchase.</h1>
    <p>Need help with installation, maintenance, a warranty question or a product issue? Contact the AFRI General Trading team in Juba to discuss your product and the support options currently available.</p>
    <div class="row"><a class="btn btn-gold" href="<?= e(url('contact.php?topic=Service%20enquiry')) ?>" data-magnetic>Make a service enquiry</a><a class="btn btn-ghost" href="tel:<?= e($tel) ?>"><?= icon('phone') ?> Call <?= e(cfg('contact.phone')) ?></a></div>
  </div>
  <aside class="svc-panel fx-spot" aria-label="What we can help with">
    <span class="svc-panel-kicker">What we can help with</span>
    <div class="svc-tiles">
      <?php foreach ($help as [$ic, $tone, $title, $sub]): ?>
      <div class="svc-tile" data-tone="<?= $tone ?>"><span class="svc-ico" aria-hidden="true"><?= icon($ic) ?></span><b><?= e($title) ?></b><small><?= e($sub) ?></small></div>
      <?php endforeach; ?>
    </div>
    <div class="svc-contact">
      <a href="tel:<?= e($tel) ?>"><span class="svc-ico-sm"><?= icon('phone') ?></span><span><small>Call the service desk</small><?= e(cfg('contact.phone')) ?></span></a>
      <a href="mailto:<?= e(cfg('contact.email')) ?>"><span class="svc-ico-sm"><?= icon('mail') ?></span><span><small>Email us</small><?= e(cfg('contact.email')) ?></span></a>
    </div>
  </aside>
</section>

<section class="section">
  <div class="section-head"><div><span class="eyebrow">How to get help</span><h2>Start with a few details</h2></div></div>
  <ol class="svc-steps">
    <?php foreach ($steps as $i => [$ic, $tone, $title, $text]): ?>
    <li class="svc-step fx-spot" data-tone="<?= $tone ?>" data-reveal style="--i:<?= $i ?>">
      <span class="svc-step-num" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></span>
      <span class="svc-ico" aria-hidden="true"><?= icon($ic) ?></span>
      <h3><span class="sr-only">Step <?= $i + 1 ?>: </span><?= e($title) ?></h3>
      <p><?= e($text) ?></p>
    </li>
    <?php endforeach; ?>
  </ol>
</section>

<div class="service-note svc-note" data-reveal>
  <span class="svc-note-ico" aria-hidden="true"><?= icon('shield') ?></span>
  <p><strong>Service terms vary by product.</strong> Warranty coverage, eligibility, installation availability, service timing and fees must be confirmed with the business for your specific product. This page is an enquiry guide, not a service booking or warranty approval.</p>
  <a class="btn btn-sm svc-note-link" href="<?= e(url('policy.php?p=warranty')) ?>">Warranty policy <span aria-hidden="true">&rarr;</span></a>
</div>
<?php page_footer();
