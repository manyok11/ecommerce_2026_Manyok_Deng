<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/admin/discounts.php  (page: Discount codes)
 * AI contribution: 25% generated or assisted by AI  |  75% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Percent and fixed discount logic with min spend, expiry and per-customer limits drafted with AI.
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
 *   - I tested discount codes: apply, expire, one-per-customer and max uses.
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

if (is_post()) {
    csrf_verify();
    $a = $_POST['action'] ?? '';
    if ($a === 'create') {
        $code = discount_normalize($_POST['code'] ?? ''); $type = ($_POST['type'] ?? '') === 'fixed' ? 'fixed' : 'percent';
        $val = $type === 'percent' ? (int)($_POST['value'] ?? 0) : to_cents($_POST['value'] ?? '0');
        $min = to_cents($_POST['min'] ?? '0'); $max = trim((string)($_POST['max_uses'] ?? '')) === '' ? null : max(1, (int)$_POST['max_uses']);
        $start = trim((string)($_POST['starts_at'] ?? '')); $end = trim((string)($_POST['expires_at'] ?? ''));
        $okDate = function ($d) { return $d === '' || (bool)preg_match('~^\d{4}-\d{2}-\d{2}$~', $d); };
        if ($code === '') flash('error', 'Code must be 3-30 characters: letters, numbers, dash or underscore.');
        elseif ($type === 'percent' && ($val < 1 || $val > 90)) flash('error', 'A percentage discount must be between 1 and 90.');
        elseif ($type === 'fixed' && $val < 1) flash('error', 'Enter a fixed amount greater than zero.');
        elseif (!$okDate($start) || !$okDate($end)) flash('error', 'Dates must look like 2026-12-31.');
        elseif (db_val('SELECT id FROM discount_codes WHERE code=?', [$code])) flash('error', 'That code already exists.');
        else {
            db_exec('INSERT INTO discount_codes (code,type,value,min_subtotal_cents,max_uses,one_per_customer,starts_at,expires_at) VALUES (?,?,?,?,?,?,?,?)',
                [$code, $type, $val, $min, $max, !empty($_POST['one_per_customer']) ? 1 : 0, $start !== '' ? $start . ' 00:00:00' : null, $end !== '' ? $end . ' 23:59:59' : null]);
            audit('discount_create', $code); flash('success', 'Code ' . $code . ' created.');
        }
    }
    if ($a === 'toggle') { $id = (int)($_POST['id'] ?? 0); db_exec('UPDATE discount_codes SET active = 1 - active WHERE id=?', [$id]); audit('discount_toggle', 'discount:' . $id); }
    if ($a === 'delete') { $id = (int)($_POST['id'] ?? 0); if (db_exec('DELETE FROM discount_codes WHERE id=? AND used_count=0', [$id])) { audit('discount_delete', 'discount:' . $id); flash('info', 'Code deleted.'); } else flash('error', 'Codes that have been used cannot be deleted. Deactivate them instead.'); }
    redirect('admin/discounts.php');
}
$rows = db_all('SELECT * FROM discount_codes ORDER BY id DESC LIMIT 200');
admin_header('Discount codes', 'discounts'); ?>
<div class="grid g2" style="align-items:start">
<section class="card panel"><h2>New code</h2><form method="post" data-validate><?= csrf_field() ?><input type="hidden" name="action" value="create">
 <div class="field"><label for="d-code">Code</label><input id="d-code" name="code" type="text" placeholder="WELCOME10" style="text-transform:uppercase" autocomplete="off"<?= field_attrs('discount') ?>></div>
 <div class="grid g2"><div class="field"><label>Type</label><select name="type"><option value="percent">Percentage off</option><option value="fixed">Fixed amount off</option></select></div>
 <div class="field"><label>Value (% or <?= e(cfg('currency')) ?> amount)</label><input name="value" type="text" inputmode="decimal" pattern="[0-9]{1,9}([.][0-9]{1,2})?" title="A number such as 10 or 25.50" required></div></div>
 <div class="grid g2"><div class="field"><label>Minimum spend (<?= e(cfg('currency')) ?>)</label><input name="min" type="text" inputmode="decimal" value="0"></div>
 <div class="field"><label>Max total uses (blank = unlimited)</label><input name="max_uses" type="number" min="1"></div></div>
 <div class="grid g2"><div class="field"><label for="d-start">Starts (optional)</label><input id="d-start" name="starts_at" type="date"></div>
 <div class="field"><label for="d-end">Expires (optional)</label><input id="d-end" name="expires_at" type="date"></div></div>
 <label style="font-weight:500"><input type="checkbox" name="one_per_customer" value="1" checked> One use per customer (matched by email)</label>
 <div style="margin-top:1rem"><button class="btn btn-primary btn-sm">Create code</button></div></form></section>
<section class="card panel"><h2>Codes</h2><div class="table-wrap"><table class="table"><thead><tr><th>Code</th><th>Discount</th><th>Used</th><th>Valid</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $d): ?><tr><td><b><?= e($d['code']) ?></b><?= $d['active'] ? '' : ' ' . badge('off', 'bad') ?></td><td><?= $d['type'] === 'percent' ? (int)$d['value'] . '%' : e(money($d['value'])) ?><?= $d['min_subtotal_cents'] ? '<br><small class="hint">min ' . e(money($d['min_subtotal_cents'])) . '</small>' : '' ?></td>
<td><?= (int)$d['used_count'] ?><?= $d['max_uses'] !== null ? ' / ' . (int)$d['max_uses'] : '' ?></td><td><small><?= e($d['starts_at'] ? substr($d['starts_at'], 0, 10) : 'now') ?> to <?= e($d['expires_at'] ? substr($d['expires_at'], 0, 10) : 'no end') ?></small></td>
<td class="row"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>"><button class="btn btn-ghost btn-sm"><?= $d['active'] ? 'Deactivate' : 'Activate' ?></button></form>
<form method="post" data-confirm="Delete this code?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>"><button class="btn btn-danger btn-sm">Delete</button></form></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="5">No codes yet.</td></tr><?php endif; ?></tbody></table></div></section></div>
<?php admin_footer();
