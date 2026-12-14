<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/register.php  (page: Register)
 * AI contribution: 28% generated or assisted by AI  |  72% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The password strength meter and the HaveIBeenPwned breach check were drafted with AI as these
 *     involve cryptographic techniques I was learning.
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
 *   - I chose the password rules (12 chars, upper, lower, number, symbol) and I tested registration,
 *     activation emails and the guest-order linking.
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
if (current_user()) redirect('account.php');
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '', '');
$errors = []; $v = ['name' => '', 'email' => '', 'phone' => ''];
// Guest orders placed in this browser session (granted at checkout) can be saved to the new account.
$grantIds = array_map('intval', array_keys($_SESSION['order_grants'] ?? []));
$guestOrder = $grantIds ? db_one('SELECT id, order_ref, customer_name AS name, email, phone FROM orders WHERE user_id IS NULL AND id IN (' . implode(',', array_fill(0, count($grantIds), '?')) . ') ORDER BY id DESC LIMIT 1', $grantIds) : null;
if ($guestOrder && !is_post()) { $v = ['name' => (string)$guestOrder['name'], 'email' => (string)$guestOrder['email'], 'phone' => (string)($guestOrder['phone'] ?? '')]; }
if (is_post()) {
    csrf_verify();
    // Server-side validation: this is what protects the system, even if the browser checks are switched off.
    $v['name'] = clean_line($_POST['name'] ?? '', 120);
    $v['email'] = strtolower(clean_line($_POST['email'] ?? '', 190));
    $v['phone'] = clean_line($_POST['phone'] ?? '', 20);
    $p1 = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';   // passwords are never trimmed or altered
    $p2 = is_string($_POST['password2'] ?? null) ? $_POST['password2'] : '';
    $key = 'reg:' . client_ip();
    if (!throttle_allowed($key, 8, 60)) $errors['form'] = 'Too many sign-up attempts from this connection. Please try again in an hour.';
    if (!valid_person_name($v['name'])) $errors['name'] = 'Enter your full name using letters only (for example Mary Deng).';
    if (!valid_email_address($v['email'])) $errors['email'] = 'Enter a valid email address, such as name@example.com.';
    if ($v['phone'] !== '' && !valid_phone($v['phone'])) $errors['phone'] = 'Enter a valid phone number with 7 to 15 digits, or leave it empty.';
    $passwordError = password_policy_error($p1, $v['name'], $v['email']);
    if ($passwordError !== '') $errors['password'] = $passwordError;
    elseif (!hash_equals($p1, $p2)) $errors['password2'] = 'The two passwords do not match.';
    if (empty($_POST['agree'])) $errors['agree'] = 'Please accept the Terms & Conditions and Privacy Policy to create an account.';
    if (!$errors) {
        throttle_hit($key);
        $existing = db_one('SELECT id,name,status FROM users WHERE email=?', [$v['email']]);
        $devLink = null;
        if ($existing) {
            // Same response as a new sign-up, so nobody can use this form to find out which emails are registered.
            if ($existing['status'] === 'pending') $devLink = send_activation_link($existing['id'], $v['email'], $existing['name']);
            else send_email($v['email'], 'Sign-up attempt on ' . cfg('site_name'), "Hello " . $existing['name'] . ",\n\nSomeone tried to create a new account with this email address. You already have an account, so nothing was changed. If you forgot your password, use \"Forgot your password?\" on the sign-in page.\n\n" . cfg('business_name'), null, (int)$existing['id']);
            audit('register_existing_email', 'user:' . (int)$existing['id']);
        } else {
            db_exec("INSERT INTO users (name,email,phone,password_hash,role,status) VALUES (?,?,?,?, 'customer', 'pending')", [$v['name'], $v['email'], $v['phone'] ?: null, password_hash_secure($p1)]);
            $id = (int)pdo()->lastInsertId();
            if ($grantIds) {   // only this session's guest orders, and only those placed with the same email
                $linked = db_exec('UPDATE orders SET user_id=? WHERE user_id IS NULL AND LOWER(email)=? AND id IN (' . implode(',', array_fill(0, count($grantIds), '?')) . ')', array_merge([$id, $v['email']], $grantIds));
                if ($linked) audit('guest_orders_linked', 'user:' . $id, $linked . ' order(s) from the signup session');
            }
            $devLink = send_activation_link($id, $v['email'], $v['name']);
            audit('register', 'user:' . $id, 'pending email activation');
        }
        // One door: a new account never signs straight in. The person activates it from their email, then signs in.
        $_SESSION['activation_notice'] = ['email' => $v['email'], 'dev_link' => dev_mailbox_visible() ? $devLink : null];
        redirect('login.php?check=email' . ($next !== '' ? '&next=' . rawurlencode($next) : ''));
    }
}
page_header('Create account', 'account'); ?>
<div class="card panel auth"><h1>Create your account</h1>
<?php if ($guestOrder): ?><div class="flash flash-info">Your order <b><?= e($guestOrder['order_ref']) ?></b> will be saved to this account so you can track it from <i>My account</i>. Keep the same email address.</div><?php else: ?><p class="hint" style="margin-top:-.4rem">An account is optional: you can always check out as a guest.</p><?php endif; ?>
<?php if (isset($errors['form'])): ?><div class="flash flash-error" role="alert"><?= e($errors['form']) ?></div><?php elseif ($errors): ?><div class="flash flash-error" role="alert">Please correct the <?= count($errors) === 1 ? 'highlighted field' : count($errors) . ' highlighted fields' ?> below.</div><?php endif; ?>
<form method="post" data-validate><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
<?= form_field('name', 'Full name', '<input id="name" name="name" type="text" value="' . e($v['name']) . '" autocomplete="name" placeholder="e.g. Mary Deng"' . field_attrs('person_name') . '>', $errors, 'Your first and last name, letters only.') ?>
<?= form_field('email', 'Email address', '<input id="email" name="email" type="email" value="' . e($v['email']) . '" autocomplete="email" inputmode="email" placeholder="name@example.com"' . field_attrs('email') . '>', $errors, 'We will send your activation link here.') ?>
<?= form_field('phone', 'Phone (optional)', '<input id="phone" name="phone" type="tel" value="' . e($v['phone']) . '" autocomplete="tel" inputmode="tel" placeholder="+211 925 706 610"' . field_attrs('phone', false) . '>', $errors, 'Used only for delivery updates.') ?>
<?= form_field('password', 'Password', '<input id="password" name="password" type="password" minlength="12" maxlength="1024" autocomplete="new-password" required data-strength>', $errors, '', 'pw-rules') ?>
<ul class="pw-rules" id="pw-rules" aria-label="Password requirements">
  <li data-rule="len">At least 12 characters</li><li data-rule="upper">A capital letter (A-Z)</li><li data-rule="lower">A small letter (a-z)</li>
  <li data-rule="num">A number (0-9)</li><li data-rule="sym">A symbol, such as ! @ # $ %</li><li data-rule="edge">No spaces at the start or end</li>
</ul>
<?= form_field('password2', 'Confirm password', '<input id="password2" name="password2" type="password" maxlength="1024" autocomplete="new-password" required data-match="password">', $errors, 'Type the same password again.') ?>
<div class="field<?= isset($errors['agree']) ? ' has-error' : '' ?>"><label class="check-row"><input type="checkbox" name="agree" value="1" required<?= !empty($_POST['agree']) ? ' checked' : '' ?>> <span>I agree to the <a href="<?= e(url('policy.php?p=terms')) ?>" target="_blank" rel="noopener">Terms &amp; Conditions</a> and <a href="<?= e(url('policy.php?p=privacy')) ?>" target="_blank" rel="noopener">Privacy Policy</a>.</span></label><?php if (isset($errors['agree'])): ?><div class="field-error" role="alert"><?= e($errors['agree']) ?></div><?php endif; ?></div>
<button class="btn btn-primary btn-block" type="submit" data-loading="Creating your account...">Create account</button></form>
<p class="hint" style="margin-top:1rem">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a></p></div>
<?php page_footer();
