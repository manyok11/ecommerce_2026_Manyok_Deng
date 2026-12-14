<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/contact.php  (page: Contact)
 * AI contribution: 20% generated or assisted by AI  |  80% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Honeypot spam field and rate limiting drafted with AI.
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
 *   - Real phone number, email and address came from me — I verified them with the business owner.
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
$values = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'topic' => clean_text($_GET['topic'] ?? '', 100),
    'message' => '',
];
$errors = [];

if (is_post()) {
    csrf_verify();
    $values = [
        'name' => clean_line($_POST['name'] ?? '', 120),
        'email' => strtolower(clean_line($_POST['email'] ?? '', 190)),
        'phone' => clean_line($_POST['phone'] ?? '', 20),
        'topic' => clean_text($_POST['topic'] ?? '', 100),
        'message' => clean_text($_POST['message'] ?? '', 3000),
    ];
    $throttleKey = 'contact:' . hash('sha256', client_ip());
    if (!throttle_allowed($throttleKey, 5, 30)) {
        $errors[] = 'Too many enquiries were submitted from this connection. Please contact us by phone or email.';
    } else {
        throttle_hit($throttleKey);
        if (trim((string)($_POST['company_website'] ?? '')) !== '') {
            flash('success', 'Thank you. Your enquiry has been received.');
            redirect('contact.php');
        }
        if (!valid_person_name($values['name'])) $errors[] = 'Enter your name using letters only (for example Mary Deng).';
        if (!valid_email_address($values['email'])) $errors[] = 'Enter a valid email address, such as name@example.com.';
        if ($values['phone'] !== '' && !valid_phone($values['phone'])) $errors[] = 'Enter a valid phone number, or leave the field empty.';
        if (!valid_free_text($values['message'], 10, 3000)) $errors[] = 'Please write your message in words (at least 10 characters).';
        if (!$errors) {
            $body = "Website enquiry for " . cfg('business_name') . "\n\n"
                . "Name: " . $values['name'] . "\n"
                . "Email: " . $values['email'] . "\n"
                . "Phone: " . ($values['phone'] ?: 'Not provided') . "\n"
                . "Topic: " . ($values['topic'] ?: 'General enquiry') . "\n\n"
                . "Message:\n" . $values['message'];
            if (send_email(cfg('contact.email'), 'AFRIX website enquiry: ' . ($values['topic'] ?: 'General'), $body)) {
                $message = 'Thank you. Your enquiry has been recorded.';
                if (cfg('notify.email.driver', 'log') === 'log') {
                    $message .= ' This installation is using log-only email, so it was not delivered to the business inbox. You can also contact the team using the details on this page.';
                } else {
                    $message .= ' The team will follow up using the contact details you provided.';
                }
                flash('success', $message);
                redirect('contact.php');
            }
            $errors[] = 'We could not send your enquiry right now. Please use the phone or email details on this page.';
        }
    }
}

page_header('Contact Us', 'contact'); ?>
<section class="page-intro page-intro-contact">
  <span class="eyebrow">Contact <?= e(cfg('business_name')) ?></span>
  <h1>How can we help?</h1>
  <p>Ask about a product, order, service enquiry or business purchase. The AFRI General Trading team is based at LG Building in Juba.</p>
</section>

<section class="contact-layout section">
  <div class="card panel contact-form">
    <h2>Send an enquiry</h2>
    <p class="hint">Please do not include passwords, payment card details or other sensitive information.</p>
    <?php if ($errors): ?><div class="flash flash-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="<?= e(url('contact.php')) ?>" data-validate>
      <?= csrf_field() ?>
      <div class="contact-honeypot" aria-hidden="true"><label for="company_website">Company website</label><input id="company_website" name="company_website" type="text" tabindex="-1" autocomplete="off"></div>
      <div class="field"><label for="contact-name">Your name</label><input id="contact-name" name="name" type="text" autocomplete="name" placeholder="e.g. Mary Deng" value="<?= e($values['name']) ?>"<?= field_attrs('person_name') ?>></div>
      <div class="grid g2">
        <div class="field"><label for="contact-email">Email address</label><input id="contact-email" name="email" type="email" autocomplete="email" inputmode="email" placeholder="name@example.com" value="<?= e($values['email']) ?>"<?= field_attrs('email') ?>></div>
        <div class="field"><label for="contact-phone">Phone (optional)</label><input id="contact-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="+211 925 706 610" value="<?= e($values['phone']) ?>"<?= field_attrs('phone', false) ?>></div>
      </div>
      <div class="field"><label for="contact-topic">What is this about?</label>
        <select id="contact-topic" name="topic">
          <?php foreach (['General enquiry', 'Product availability', 'Order support', 'Service enquiry', 'Business or institutional purchase'] as $topic): ?>
          <option value="<?= e($topic) ?>" <?= $values['topic'] === $topic ? 'selected' : '' ?>><?= e($topic) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label for="contact-message">Message</label><textarea id="contact-message" name="message" minlength="10" maxlength="3000" required placeholder="Tell us the product, model or question..."><?= e($values['message']) ?></textarea></div>
      <button class="btn btn-primary" type="submit" data-loading="Sending...">Send enquiry</button>
    </form>
  </div>
  <aside class="contact-details">
    <div class="card panel">
      <span class="eyebrow eyebrow-dark">Reach us directly</span>
      <h2>AFRI General Trading</h2>
      <p><?= icon('pin') ?> <?= e(cfg('contact.address')) ?></p>
      <p><?= icon('phone') ?> <a href="tel:<?= e(preg_replace('/\s+/', '', cfg('contact.phone'))) ?>"><?= e(cfg('contact.phone')) ?></a></p>
      <p><?= icon('mail') ?> <a href="mailto:<?= e(cfg('contact.email')) ?>"><?= e(cfg('contact.email')) ?></a></p>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('service.php')) ?>">Service &amp; support information</a>
    </div>
    <div class="contact-note"><strong>Shopping online?</strong><span>For an existing purchase, include your order reference so the team can find the right details.</span><a href="<?= e(url('track.php')) ?>">Track your order &rarr;</a></div>
  </aside>
</section>
<?php page_footer();
