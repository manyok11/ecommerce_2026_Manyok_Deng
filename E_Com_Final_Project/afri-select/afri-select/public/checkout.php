<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/checkout.php  (page: Checkout)
 * AI contribution: 30% generated or assisted by AI  |  70% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The stock-locking transaction (SELECT FOR UPDATE) and the Paystack payment hand-off were drafted
 *     with AI, as these are advanced PHP/MySQL patterns I learned through the process.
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
 *   - I decided the checkout flow: guest vs sign-in choice, delivery vs collection, cash on delivery
 *     option — all based on how customers in Juba actually buy.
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
header('Cache-Control: no-store, private');
$user = current_user();
$c = cart_lines();
foreach ($c['issues'] as $i) flash('info', $i);
if (!$c['lines']) { flash('info', 'Your cart is empty.'); redirect('cart.php'); }

// Step 1: guest or sign in
if (!$user && is_post() && ($_POST['action'] ?? '') === 'guest') { csrf_verify(); $_SESSION['checkout_guest'] = true; redirect('checkout.php'); }
if (!$user && empty($_SESSION['checkout_guest'])) {
    page_header('Checkout'); ?>
    <h1>How would you like to check out?</h1>
    <div class="choice">
      <div class="card"><h2>Continue as guest</h2><p>Buy without creating an account. You can create one after your purchase.</p>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="guest"><button class="btn btn-primary btn-block" type="submit">Continue as guest</button></form></div>
      <div class="card"><h2>I have an account</h2><p>Sign in to use your saved details and see this order in your history. Your cart will be kept.</p>
        <a class="btn btn-ghost btn-block" href="<?= e(url('login.php?next=checkout.php')) ?>">Sign in &amp; checkout</a>
        <p class="hint" style="text-align:center">New here? <a href="<?= e(url('register.php?next=checkout.php')) ?>">Create an account</a> (optional)</p></div>
    </div><?php page_footer(); exit;
}

$addr = $user ? db_one('SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC, id DESC LIMIT 1', [$user['id']]) : null;
if (empty($_SESSION['checkout_nonce'])) $_SESSION['checkout_nonce'] = bin2hex(random_bytes(32));
$v = ['name' => $user['name'] ?? '', 'email' => $user['email'] ?? '', 'phone' => $user['phone'] ?? '', 'fulfilment' => 'delivery',
      'address' => $addr['line1'] ?? '', 'city' => $addr['city'] ?? '', 'notes' => '', 'pay' => 'online', 'sms' => 0];
$errors = [];
if (is_post() && ($_POST['action'] ?? '') === 'place') {
    csrf_verify();
    $submittedNonce = is_string($_POST['checkout_nonce'] ?? null) ? $_POST['checkout_nonce'] : '';
    if (empty($_SESSION['checkout_nonce']) || !hash_equals($_SESSION['checkout_nonce'], $submittedNonce)) {
        flash('error', 'This checkout page was already submitted or has expired. Please review your cart and try again.');
        redirect('cart.php');
    }
    $limits = ['name' => 120, 'email' => 190, 'phone' => 20, 'address' => 190, 'city' => 100];   // never longer than the DB columns
    foreach ($limits as $k => $max) $v[$k] = clean_line($_POST[$k] ?? '', $max);   // trims and collapses repeated spaces
    $v['notes'] = clean_text($_POST['notes'] ?? '', 500);
    $v['fulfilment'] = ($_POST['fulfilment'] ?? '') === 'collection' ? 'collection' : 'delivery';
    $v['pay'] = ($_POST['pay'] ?? '') === 'cod' ? 'cod' : 'online';
    $v['sms'] = !empty($_POST['sms_optin']) ? 1 : 0;
    if (!valid_person_name($v['name'])) $errors['name'] = 'Enter your full name using letters only (for example Mary Deng).';
    if (!valid_email_address($v['email'])) $errors['email'] = 'Enter a valid email address, such as name@example.com.';
    if (!valid_phone($v['phone'])) $errors['phone'] = 'Enter a valid phone number with 7 to 15 digits, for example +211 925 706 610.';
    if ($v['sms'] && sms_normalize($v['phone']) === '') $errors['phone'] = 'To get SMS updates, enter your number with the country code (for example +211...).';
    if ($v['fulfilment'] === 'delivery') {
        if (!valid_address($v['address'])) $errors['address'] = 'Enter your street, building or a landmark (at least 5 characters, for example Plot 12, Hai Cinema).';
        if (!valid_city($v['city'])) $errors['city'] = 'Enter your city or area using letters only, for example Juba.';
    }
    if ($v['notes'] !== '' && !valid_free_text($v['notes'], 2, 500)) $errors['notes'] = 'Notes should be plain words, up to 500 characters.';
    if (empty($_POST['agree'])) $errors['agree'] = 'Please accept the Terms & Conditions and Returns policy to place your order.';
    if ($v['pay'] === 'cod' && !cfg('allow_cash_on_delivery')) $errors['pay'] = 'Pay on delivery is not available.';
    if ($user && $v['pay'] === 'online' && !confirm_password_for_user($user['id'], $_POST['current_password'] ?? null)) $errors['reauth'] = 'Confirm your account password before starting an online payment.';
    $orderKey = 'order:' . client_ip();
    if (!$errors && !throttle_allowed($orderKey, 8, 30)) $errors['pay'] = 'Too many orders from this connection in a short time. Please wait a little and try again, or contact us.';
    if (!$errors) {
        throttle_hit($orderKey);   // stops scripts from placing many unpaid orders to tie up stock
        $method = $v['pay'] === 'cod' ? 'cod' : (cfg('payment_mode') === 'paystack' ? 'paystack' : 'demo');
        try {
            $o = create_order(['user_id' => $user['id'] ?? null, 'name' => $v['name'], 'email' => strtolower($v['email']), 'phone' => $v['phone'],
                'fulfilment' => $v['fulfilment'], 'address' => $v['fulfilment'] === 'delivery' ? $v['address'] : null, 'city' => $v['fulfilment'] === 'delivery' ? $v['city'] : null,
                'notes' => $v['notes'] ?: null, 'payment_method' => $method, 'discount_code' => $_SESSION['discount_code'] ?? null, 'sms_optin' => $v['sms']], cart_get());
        } catch (RuntimeException $ex) {
            $m = $ex->getMessage();
            if (strpos($m, 'DISCOUNT:') === 0) { unset($_SESSION['discount_code']); flash('error', substr($m, 9)); redirect('cart.php'); }
            flash('error', strpos($m, 'STOCK:') === 0 ? substr($m, 6) . ' no longer has enough stock. Please review your cart.' : 'We could not place your order. Please try again.');
            redirect('cart.php');
        }
        unset($_SESSION['checkout_nonce']);
        if ($user && !empty($_POST['save_address']) && $v['fulfilment'] === 'delivery' && !$addr) {
            db_exec('INSERT INTO addresses (user_id,label,line1,city,phone,is_default) VALUES (?,?,?,?,?,1)', [$user['id'], 'Home', $v['address'], $v['city'], $v['phone']]);
        }
        $_SESSION['cart'] = []; unset($_SESSION['checkout_guest'], $_SESSION['discount_code']);
        $_SESSION['order_grants'][$o['id']] = true;
        $_SESSION['order_tokens'][$o['ref']] = $o['token'];
        $orderRow = db_one('SELECT * FROM orders WHERE id=?', [$o['id']]);
        if ($method === 'cod') {
            send_order_receipt((int)$o['id']);   // online orders get their receipt when payment is confirmed
            flash('success', 'Order placed. You will pay on delivery or collection.');
            redirect('order.php?ref=' . rawurlencode($o['ref']) . '&t=' . $o['token']);
        }
        try { header('Location: ' . payment_init($orderRow)); exit; }
        catch (RuntimeException $ex) { flash('error', 'We could not start the payment. Your order is saved; you can retry from the order page.'); redirect('order.php?ref=' . rawurlencode($o['ref']) . '&t=' . $o['token']); }
    }
}
$disc = null;
if (!empty($_SESSION['discount_code'])) {
    $disc = discount_evaluate($_SESSION['discount_code'], $c['subtotal'], $v['email'] ?: null);
    if (!$disc['ok']) { flash('info', 'Your discount code no longer applies: ' . $disc['error']); unset($_SESSION['discount_code']); $disc = null; }
}
$discCents = $disc ? $disc['cents'] : 0;
$fee = delivery_fee($c['subtotal'], $v['fulfilment']);
page_header('Checkout'); ?>
<h1>Checkout</h1>
<?php if ($errors): ?><div class="flash flash-error">Please fix the highlighted fields below.</div><?php endif; ?>
<form method="post" class="checkout-layout" data-validate><?= csrf_field() ?><input type="hidden" name="action" value="place"><input type="hidden" name="checkout_nonce" value="<?= e($_SESSION['checkout_nonce']) ?>">
  <div>
    <section class="card panel"><h2>Contact details</h2><div class="grid g2">
      <?= form_field('name', 'Full name', '<input id="name" name="name" type="text" value="' . e($v['name']) . '" autocomplete="name" placeholder="e.g. Mary Deng"' . field_attrs('person_name') . '>', $errors, 'Letters only.') ?>
      <?= form_field('phone', 'Phone', '<input id="phone" name="phone" type="tel" value="' . e($v['phone']) . '" autocomplete="tel" inputmode="tel" placeholder="+211 925 706 610"' . field_attrs('phone') . '>', $errors, 'For delivery calls. Include +211 for SMS updates.') ?></div>
      <?= form_field('email', 'Email (for your receipt)', '<input id="email" name="email" type="email" value="' . e($v['email']) . '" autocomplete="email" inputmode="email" placeholder="name@example.com"' . field_attrs('email') . '>', $errors, '') ?>
      <label style="font-weight:500"><input type="checkbox" name="sms_optin" value="1" <?= $v['sms'] ? 'checked' : '' ?>> Send me SMS updates about this order (use your number with country code)</label>
    </section>
    <section class="card panel section"><h2>Delivery or collection</h2>
      <div data-toggle-fields="addrbox">
        <label class="option"><input type="radio" name="fulfilment" value="delivery" <?= $v['fulfilment'] === 'delivery' ? 'checked' : '' ?>><div><b>Delivery</b><span><?= (int)cfg('delivery_fee_cents') > 0 ? e(money(cfg('delivery_fee_cents'))) . ((int)cfg('free_delivery_over_cents') > 0 ? ', free over ' . e(money(cfg('free_delivery_over_cents'))) : '') : 'Free' ?></span></div></label>
        <label class="option"><input type="radio" name="fulfilment" value="collection" <?= $v['fulfilment'] === 'collection' ? 'checked' : '' ?>><div><b>Collect from the store</b><span>Free. <?= e(cfg('collection_address')) ?></span></div></label>
      </div>
      <div id="addrbox"><div class="grid g2">
        <?= form_field('address', 'Delivery address', '<input id="address" name="address" type="text" value="' . e($v['address']) . '" autocomplete="street-address" placeholder="Plot 12, Hai Cinema" data-required-if="fulfilment=delivery"' . field_attrs('address', false) . '>', $errors, 'Street, building or a nearby landmark.') ?>
        <?= form_field('city', 'City / area', '<input id="city" name="city" type="text" value="' . e($v['city']) . '" autocomplete="address-level2" placeholder="Juba" data-required-if="fulfilment=delivery"' . field_attrs('city', false) . '>', $errors, '') ?></div>
        <?php if ($user && !$addr): ?><label style="font-weight:500"><input type="checkbox" name="save_address" value="1"> Save this address to my account</label><?php endif; ?></div>
      <div style="margin-top:1rem"><?= form_field('notes', 'Order notes (optional)', '<textarea id="notes" name="notes" maxlength="500" placeholder="Gate colour, best time to call...">' . e($v['notes']) . '</textarea>', $errors, 'Up to 500 characters.') ?></div>
    </section>
    <section class="card panel section"><h2>Payment</h2>
      <label class="option"><input type="radio" name="pay" value="online" <?= $v['pay'] === 'online' ? 'checked' : '' ?>><div><b>Pay online</b><span>Card or mobile money through Paystack.<?= cfg('payment_mode') !== 'paystack' ? ' (Demo mode: no real payment is taken.)' : (strtoupper((string)cfg('paystack.charge_currency', cfg('currency'))) !== strtoupper((string)cfg('currency')) ? ' Charged in ' . e(strtoupper((string)cfg('paystack.charge_currency'))) . ' at 1 ' . e(cfg('currency')) . ' = ' . e(number_format((float)cfg('paystack.usd_to_charge_rate'), 2)) . ' ' . e(strtoupper((string)cfg('paystack.charge_currency'))) . '.' : '') ?></span></div></label>
      <?php if (cfg('allow_cash_on_delivery')): ?><label class="option"><input type="radio" name="pay" value="cod" <?= $v['pay'] === 'cod' ? 'checked' : '' ?>><div><b>Pay on delivery or collection</b><span>Pay when you receive your items.</span></div></label><?php endif; ?>
      <?php if ($user): ?><div class="field"><label for="payment-password">Confirm your password for online payment</label><input id="payment-password" name="current_password" type="password" autocomplete="current-password" <?= $v['pay'] === 'online' ? 'required' : '' ?>><?php if (isset($errors['reauth'])): ?><div class="hint" style="color:var(--danger)"><?= e($errors['reauth']) ?></div><?php endif; ?></div><?php endif; ?>
    </section>
  </div>
  <aside class="card panel summary"><h3>Order summary</h3>
    <?php foreach ($c['lines'] as $l): ?><div class="row between" style="margin-bottom:.5rem"><span><?= e($l['name']) ?> <small>&times; <?= (int)$l['qty'] ?></small></span><b><?= e(money($l['line_cents'])) ?></b></div><?php endforeach; ?>
    <dl style="margin-top:.8rem"><dt>Subtotal</dt><dd><?= e(money($c['subtotal'])) ?></dd>
    <?php if ($disc): ?><dt class="discount-line">Discount (<?= e($disc['code']) ?>)</dt><dd class="discount-line">-<?= e(money($discCents)) ?></dd><?php endif; ?>
    <dt>Delivery</dt><dd><?= $fee ? e(money($fee)) : 'Free' ?></dd><dt class="total">Total</dt><dd class="total"><?= e(money($c['subtotal'] - $discCents + $fee)) ?></dd></dl>
    <?php if (cfg('payment_mode') === 'paystack') { [$chg, $chgCur] = paystack_charge_amount($c['subtotal'] - $discCents + $fee, cfg('currency')); if ($chgCur !== strtoupper((string)cfg('currency'))): ?><p class="hint">Paying online: about <b><?= e($chgCur . ' ' . number_format($chg / 100, 2)) ?></b> through Paystack.</p><?php endif; } ?>
    <p class="hint"><?= $disc ? '' : 'Have a code? Add it in your <a href="' . e(url('cart.php')) . '">cart</a>. ' ?>The delivery fee and discount are recalculated when you place the order.</p>
    <div class="field<?= isset($errors['agree']) ? ' has-error' : '' ?>" style="margin-top:.8rem"><label class="check-row"><input type="checkbox" name="agree" value="1" required<?= !empty($_POST['agree']) ? ' checked' : '' ?>> <span>I agree to the <a href="<?= e(url('policy.php?p=terms')) ?>" target="_blank" rel="noopener">Terms</a> and <a href="<?= e(url('policy.php?p=returns')) ?>" target="_blank" rel="noopener">Returns policy</a>.</span></label><?php if (isset($errors['agree'])): ?><div class="field-error" role="alert"><?= e($errors['agree']) ?></div><?php endif; ?></div>
    <button class="btn btn-primary btn-block" type="submit" data-loading="Placing your order...">Place order</button><p class="hint"><a href="<?= e(url('cart.php')) ?>">&larr; Edit cart</a></p>
  </aside>
</form>
<?php page_footer();
