<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/policy.php  (page: Policies)
 * AI contribution: 30% generated or assisted by AI  |  70% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Policy page layout and initial policy wording drafted with AI as a starting point.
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
 *   - I reviewed every policy and adjusted anything that did not match how AFRI General Trading actually
 *     operates. The business owner must confirm the final wording.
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
/**
 * Store policies: Terms & Conditions, Privacy, Returns & Refunds, Warranty & Delivery Insurance.
 * The ?p= value is checked against a fixed list, so changing it in the address bar can only ever
 * select one of these four pages (anything else shows the Terms page).
 */
require __DIR__ . '/../app/bootstrap.php';
$pages = [
    'terms' => 'Terms & Conditions',
    'privacy' => 'Privacy Policy',
    'returns' => 'Returns & Refunds',
    'warranty' => 'Warranty & Delivery Insurance',
];
$p = is_string($_GET['p'] ?? null) && isset($pages[$_GET['p']]) ? $_GET['p'] : 'terms';
$biz = cfg('business_name'); $site = cfg('site_name'); $mail = cfg('contact.email'); $phone = cfg('contact.phone');
page_header($pages[$p], 'policy'); ?>
<div class="policy-wrap">
  <nav class="policy-nav card" aria-label="Store policies">
    <span class="mega-label">Store policies</span>
    <?php foreach ($pages as $k => $t): ?><a class="<?= $k === $p ? 'is-on' : '' ?>" href="<?= e(url('policy.php?p=' . $k)) ?>"<?= $k === $p ? ' aria-current="page"' : '' ?>><?= e($t) ?></a><?php endforeach; ?>
  </nav>
  <article class="card panel policy-body">
    <p class="eyebrow">Last updated 12 December 2026</p>
    <h1><?= e($pages[$p]) ?></h1>
<?php if ($p === 'terms'): ?>
    <p>These terms apply when you browse or buy from <?= e($site) ?>, the online store of <?= e($biz) ?>, Juba, South Sudan. By placing an order or creating an account you agree to them.</p>
    <h2>1. Orders and prices</h2>
    <p>Prices, stock and delivery fees are checked again on our server when you place an order, so the amount you pay is always the amount shown at checkout. An order is accepted when you receive an order reference (for example AFR-261203-ABC123). We may cancel an order if an item turns out to be unavailable; any payment is then refunded in full.</p>
    <h2>2. Payment</h2>
    <p>Online payments are processed by Paystack. We never see or store your card details. Cash on delivery may be offered for some orders. Unpaid online orders are released after a short time so stock is not held indefinitely.</p>
    <h2>3. Accounts</h2>
    <p>You can order as a guest. If you create an account you must activate it from the email we send, keep your password private and tell us if you think someone else has used it. We may suspend accounts used for fraud or abuse.</p>
    <h2>4. Compatible accessories</h2>
    <p>Accessories marked as compatible have been checked by our staff against the manufacturer's information. If an accessory we marked as compatible does not fit, you may return it under our Returns policy.</p>
    <h2>5. Liability</h2>
    <p>Nothing in these terms limits your rights under the law of South Sudan. We are not responsible for delays caused by events outside our control, such as road closures or severe weather.</p>
    <h2>6. Contact</h2>
<?php elseif ($p === 'privacy'): ?>
    <p>This policy explains what personal information <?= e($biz) ?> collects through <?= e($site) ?> and how it is protected.</p>
    <h2>What we collect</h2>
    <ul><li>Your name, email, phone and delivery address, to process and deliver orders.</li><li>Your order history, if you create an account.</li><li>Security records (sign-in attempts and the IP address they came from) to protect accounts from attack.</li></ul>
    <h2>What we do not collect</h2>
    <p>We do not receive or store card numbers: payment is handled by Paystack. We do not sell your information or share it with advertisers.</p>
    <h2>How it is protected</h2>
    <ul><li>Passwords are stored only as salted one-way hashes; nobody, including our staff, can read them.</li><li>All pages use secure session cookies, protection against cross-site request forgery, and strict input checks on the server.</li><li>Staff accounts require two-step verification, and every staff action is recorded in an audit log.</li></ul>
    <h2>Your choices</h2>
    <p>You can update your details from <i>My account</i>, opt out of SMS updates at checkout, or ask us to delete your account and personal data.</p>
    <h2>Contact</h2>
<?php elseif ($p === 'returns'): ?>
    <h2>Changed your mind</h2>
    <p>Unused items in their original, unopened packaging can be returned within 7 days of delivery or collection. Bring the item and your order reference to our showroom, or contact us to arrange collection.</p>
    <h2>Faulty or wrong items</h2>
    <p>If an item arrives damaged, faulty, or is not what you ordered, tell us within 48 hours and we will repair, replace or refund it at no cost to you.</p>
    <h2>Refunds</h2>
    <p>Approved refunds go back to the original payment method within 5 to 10 working days. Cash-on-delivery orders are refunded by mobile money or bank transfer.</p>
    <h2>Items we cannot take back</h2>
    <ul><li>Items that have been installed, used or damaged after delivery (unless they are faulty).</li><li>Consumables such as printer ink and toner once the seal is opened.</li></ul>
    <h2>Contact</h2>
<?php else: ?>
    <h2>Manufacturer warranty</h2>
    <p>Every product page shows its warranty period before you buy. Warranty covers manufacturing faults under normal use. It does not cover physical damage, power surges, liquid damage or repairs by unauthorised technicians. Keep your order reference as proof of purchase.</p>
    <h2>How to make a warranty claim</h2>
    <p>Contact our Service center with your order reference and a short description of the fault. We will inspect the item and repair or replace it under the manufacturer's terms.</p>
    <h2>Delivery insurance</h2>
    <p>All deliveries are insured by <?= e($biz) ?> while in transit. If an item is lost or damaged before it reaches you, we will replace it or refund you in full. Please check items when they are delivered and report any damage within 48 hours.</p>
    <h2>Installation</h2>
    <p>Where a product page says installation is available, our technicians install it to the manufacturer's standard so the warranty stays valid.</p>
    <h2>Contact</h2>
<?php endif; ?>
    <p>Questions? Email <a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a>, call <a href="tel:<?= e(preg_replace('/\s+/', '', $phone)) ?>"><?= e($phone) ?></a> or <a href="<?= e(url('contact.php')) ?>">send us a message</a>.</p>
  </article>
</div>
<?php page_footer();
