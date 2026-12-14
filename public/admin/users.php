<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/admin/users.php  (page: Users & staff)
 * AI contribution: 22% generated or assisted by AI  |  78% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Staff creation with forced MFA enrollment drafted with AI.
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
 *   - I decided that staff MFA is mandatory because admin access to customer data needs strong protection.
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
require __DIR__ . '/../../app/bootstrap.php';
require_role(['admin']);

$me = current_user();
if (is_post()) {
    csrf_verify();
    $a = $_POST['action'] ?? '';
    if ($a === 'create_staff') {
        $n = clean_line($_POST['name'] ?? '', 120); $em = strtolower(clean_line($_POST['email'] ?? '', 190)); $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $passwordError = password_policy_error($pw, $n, $em);
        if (!valid_person_name($n)) flash('error', 'Enter the staff member\'s full name using letters only.');
        elseif (!valid_email_address($em)) flash('error', 'Enter a valid email address, such as name@example.com.');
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
<section class="card panel"><h2>Add a staff member</h2><form method="post" data-validate><?= csrf_field() ?><input type="hidden" name="action" value="create_staff">
<div class="field"><label for="staff-name">Name</label><input id="staff-name" name="name" type="text" autocomplete="off" placeholder="e.g. John Lado"<?= field_attrs('person_name') ?>></div><div class="field"><label for="staff-email">Email</label><input id="staff-email" name="email" type="email" autocomplete="off" placeholder="name@example.com"<?= field_attrs('email') ?>></div>
<div class="field"><label for="staff-password">Temporary password</label><input id="staff-password" name="password" type="password" minlength="12" maxlength="1024" autocomplete="new-password" required data-strength aria-describedby="pw-rules"></div><?= password_rules_list() ?>
<button class="btn btn-primary btn-sm">Create staff account</button><p class="hint">Staff can manage orders, products and reviews. Only administrators manage users, discount codes, refunds, notifications and the audit log.</p></form></section>
<section class="card panel"><h2>Accounts</h2><div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Role</th><th>Orders</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $u): ?><tr><td><?= e($u['name']) ?><br><small class="hint"><?= e($u['email']) ?></small></td><td><?= e($u['role']) ?></td><td><?= (int)$u['orders'] ?></td><td><?= badge($u['status'], $u['status'] === 'active' ? 'ok' : 'bad') ?></td>
<td><?php if ($u['role'] !== 'admin' && (int)$u['id'] !== (int)$me['id']): ?><form method="post" data-confirm="Change this account's status?"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-ghost btn-sm"><?= $u['status'] === 'active' ? 'Disable' : 'Enable' ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section></div>
<?php admin_footer();
