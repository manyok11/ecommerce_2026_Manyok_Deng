<?php
require __DIR__ . '/../../app/bootstrap.php';
require_role(['admin']);

$me = current_user();
if (is_post()) {
    csrf_verify();
    $a = $_POST['action'] ?? '';
    if ($a === 'create_staff') {
        $n = clean_text($_POST['name'] ?? '', 120); $em = strtolower(clean_text($_POST['email'] ?? '', 190)); $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $passwordError = password_policy_error($pw);
        if (mb_strlen($n) < 2 || !filter_var($em, FILTER_VALIDATE_EMAIL)) flash('error', 'Enter a name and valid email.');
        elseif ($passwordError !== '') flash('error', $passwordError);
        elseif (db_val('SELECT id FROM users WHERE email=?', [$em])) flash('error', 'That email is already registered.');
        else { db_exec("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?, 'staff')", [$n, $em, password_hash_secure($pw)]); audit('staff_create', $em); flash('success', 'Staff account created. They will be required to enroll in MFA at first sign-in.'); }
    }
    if ($a === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $t = db_one('SELECT id,status,role,email FROM users WHERE id=?', [$id]);
        if (!$t || $id === (int)$me['id']) flash('error', 'You cannot change your own account here.');
        elseif ($t['role'] === 'admin') flash('error', 'Administrator accounts cannot be disabled here.');
        else { $new = $t['status'] === 'active' ? 'disabled' : 'active'; db_exec('UPDATE users SET status=? WHERE id=?', [$new, $id]); audit('user_' . $new, $t['email']); flash('success', 'Account ' . $new . '.'); }
    }
    redirect('admin/users.php');
}
$rows = db_all("SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) orders FROM users u ORDER BY FIELD(role,'admin','staff','customer'), id DESC LIMIT 300");
admin_header('Users & staff', 'users'); ?>
<div class="grid g2" style="align-items:start">
<section class="card panel"><h2>Add a staff member</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create_staff">
<div class="field"><label>Name</label><input name="name" type="text" required></div><div class="field"><label>Email</label><input name="email" type="email" required></div>
<div class="field"><label>Temporary password (12+ characters)</label><input name="password" type="password" minlength="12" maxlength="1024" autocomplete="new-password" required></div>
<button class="btn btn-primary btn-sm">Create staff account</button><p class="hint">Staff can manage orders, products and reviews. Only administrators manage users, discount codes, refunds, notifications and the audit log.</p></form></section>
<section class="card panel"><h2>Accounts</h2><div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Role</th><th>Orders</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $u): ?><tr><td><?= e($u['name']) ?><br><small class="hint"><?= e($u['email']) ?></small></td><td><?= e($u['role']) ?></td><td><?= (int)$u['orders'] ?></td><td><?= badge($u['status'], $u['status'] === 'active' ? 'ok' : 'bad') ?></td>
<td><?php if ($u['role'] !== 'admin' && (int)$u['id'] !== (int)$me['id']): ?><form method="post" data-confirm="Change this account's status?"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-ghost btn-sm"><?= $u['status'] === 'active' ? 'Disable' : 'Enable' ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section></div>
<?php admin_footer();
