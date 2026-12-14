<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/setup.php
 * AI contribution: 28% generated or assisted by AI  |  72% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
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
// ONE-TIME installer: creates the first administrator. DELETE THIS FILE after use.
require __DIR__ . '/../app/bootstrap.php';
$key = (string)cfg('setup_key', '');
if (db_val("SELECT id FROM users WHERE role='admin' LIMIT 1") || $key === '' || strlen($key) < 16) { http_response_code(404); exit('Not found'); }
$msg = '';
if (is_post()) {
    csrf_verify();
    $n = clean_line($_POST['name'] ?? '', 120); $em = strtolower(clean_line($_POST['email'] ?? '', 190)); $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $setupThrottle = 'setup:' . hash('sha256', client_ip());
    if (!throttle_allowed($setupThrottle, 5, 30)) $msg = 'Too many setup attempts. Try again later.';
    else throttle_hit($setupThrottle);
    if ($msg === '' && !hash_equals($key, is_string($_POST['key'] ?? null) ? $_POST['key'] : '')) $msg = 'Invalid setup key.';
    elseif ($msg === '' && (!valid_person_name($n) || !valid_email_address($em))) $msg = 'Enter a name and valid email.';
    elseif ($msg === '' && ($passwordError = password_policy_error($pw, $n, $em)) !== '') $msg = $passwordError;
    elseif ($msg === '') {
        db_exec("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?, 'admin')", [$n, $em, password_hash_secure($pw)]);
        $msg = 'Administrator created. Now DELETE public/setup.php from the server and clear setup_key in config.php, then sign in.';
    }
}
page_header('Setup'); ?>
<div class="card panel auth"><h1>Create first administrator</h1><?php if ($msg): ?><div class="flash flash-info"><?= e($msg) ?></div><?php endif; ?>
<form method="post" data-validate><?= csrf_field() ?>
<div class="field"><label>Setup key (from config.php)</label><input name="key" type="password" required></div>
<div class="field"><label for="setup-name">Name</label><input id="setup-name" name="name" type="text"<?= field_attrs('person_name') ?>></div>
<div class="field"><label for="setup-email">Email</label><input id="setup-email" name="email" type="email"<?= field_attrs('email') ?>></div>
<div class="field"><label for="setup-password">Password</label><input id="setup-password" name="password" type="password" minlength="12" maxlength="1024" autocomplete="new-password" required data-strength aria-describedby="pw-rules"></div><?= password_rules_list() ?>
<button class="btn btn-primary btn-block">Create administrator</button></form></div>
<?php page_footer();
