<?php
// ONE-TIME installer: creates the first administrator. DELETE THIS FILE after use.
require __DIR__ . '/../app/bootstrap.php';
$key = (string)cfg('setup_key', '');
if (db_val("SELECT id FROM users WHERE role='admin' LIMIT 1") || $key === '' || strlen($key) < 16) { http_response_code(404); exit('Not found'); }
$msg = '';
if (is_post()) {
    csrf_verify();
    $n = clean_text($_POST['name'] ?? '', 120); $em = strtolower(clean_text($_POST['email'] ?? '', 190)); $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $setupThrottle = 'setup:' . hash('sha256', client_ip());
    if (!throttle_allowed($setupThrottle, 5, 30)) $msg = 'Too many setup attempts. Try again later.';
    else throttle_hit($setupThrottle);
    if ($msg === '' && !hash_equals($key, is_string($_POST['key'] ?? null) ? $_POST['key'] : '')) $msg = 'Invalid setup key.';
    elseif ($msg === '' && (mb_strlen($n) < 2 || !filter_var($em, FILTER_VALIDATE_EMAIL))) $msg = 'Enter a name and valid email.';
    elseif ($msg === '' && ($passwordError = password_policy_error($pw)) !== '') $msg = $passwordError;
    elseif ($msg === '') {
        db_exec("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?, 'admin')", [$n, $em, password_hash_secure($pw)]);
        $msg = 'Administrator created. Now DELETE public/setup.php from the server and clear setup_key in config.php, then sign in.';
    }
}
page_header('Setup'); ?>
<div class="card panel auth"><h1>Create first administrator</h1><?php if ($msg): ?><div class="flash flash-info"><?= e($msg) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<div class="field"><label>Setup key (from config.php)</label><input name="key" type="password" required></div>
<div class="field"><label>Name</label><input name="name" type="text" required></div>
<div class="field"><label>Email</label><input name="email" type="email" required></div>
<div class="field"><label>Password (12+ characters)</label><input name="password" type="password" minlength="12" maxlength="1024" required></div>
<button class="btn btn-primary btn-block">Create administrator</button></form></div>
<?php page_footer();
