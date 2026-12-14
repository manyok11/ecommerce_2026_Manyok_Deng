<?php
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
        'name' => clean_text($_POST['name'] ?? '', 120),
        'email' => strtolower(clean_text($_POST['email'] ?? '', 190)),
        'phone' => clean_text($_POST['phone'] ?? '', 30),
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
        if (mb_strlen($values['name']) < 2) $errors[] = 'Enter your name.';
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if ($values['phone'] !== '' && !valid_phone($values['phone'])) $errors[] = 'Enter a valid phone number, or leave the field empty.';
        if (mb_strlen($values['message']) < 10) $errors[] = 'Please add a little more detail to your enquiry.';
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
    <form method="post" action="<?= e(url('contact.php')) ?>">
      <?= csrf_field() ?>
      <div class="contact-honeypot" aria-hidden="true"><label for="company_website">Company website</label><input id="company_website" name="company_website" type="text" tabindex="-1" autocomplete="off"></div>
      <div class="field"><label for="contact-name">Your name</label><input id="contact-name" name="name" type="text" maxlength="120" autocomplete="name" value="<?= e($values['name']) ?>" required></div>
      <div class="grid g2">
        <div class="field"><label for="contact-email">Email address</label><input id="contact-email" name="email" type="email" maxlength="190" autocomplete="email" value="<?= e($values['email']) ?>" required></div>
        <div class="field"><label for="contact-phone">Phone (optional)</label><input id="contact-phone" name="phone" type="tel" maxlength="30" autocomplete="tel" value="<?= e($values['phone']) ?>"></div>
      </div>
      <div class="field"><label for="contact-topic">What is this about?</label>
        <select id="contact-topic" name="topic">
          <?php foreach (['General enquiry', 'Product availability', 'Order support', 'Service enquiry', 'Business or institutional purchase'] as $topic): ?>
          <option value="<?= e($topic) ?>" <?= $values['topic'] === $topic ? 'selected' : '' ?>><?= e($topic) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label for="contact-message">Message</label><textarea id="contact-message" name="message" maxlength="3000" required><?= e($values['message']) ?></textarea></div>
      <button class="btn btn-primary" type="submit">Send enquiry</button>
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
