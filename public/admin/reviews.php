<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/admin/reviews.php  (page: Reviews)
 * AI contribution: 20% generated or assisted by AI  |  80% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Review moderation table drafted with AI.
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
 *   - I decided reviews need approval before publishing so the business can check them first.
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
require_role(['staff', 'admin']);

if (is_post()) {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0); $a = $_POST['action'] ?? '';
    $r = db_one('SELECT id,product_id FROM reviews WHERE id=?', [$id]);
    if ($r) {
        if ($a === 'publish') { db_exec("UPDATE reviews SET status='published' WHERE id=?", [$id]); audit('review_publish', 'review:' . $id); flash('success', 'Review published.'); }
        if ($a === 'reject')  { db_exec("UPDATE reviews SET status='rejected' WHERE id=?", [$id]); audit('review_reject', 'review:' . $id); flash('info', 'Review rejected.'); }
        if ($a === 'delete')  { db_exec('DELETE FROM reviews WHERE id=?', [$id]); audit('review_delete', 'review:' . $id); flash('info', 'Review deleted.'); }
        if ($a === 'reply')   { db_exec('UPDATE reviews SET staff_reply=? WHERE id=?', [clean_text($_POST['reply'] ?? '', 500) ?: null, $id]); audit('review_reply', 'review:' . $id); flash('success', 'Reply saved.'); }
    }
    redirect('admin/reviews.php?status=' . rawurlencode(is_string($_GET['status'] ?? null) ? $_GET['status'] : 'pending'));
}
$status = in_array($_GET['status'] ?? 'pending', ['pending', 'published', 'rejected', 'all'], true) ? ($_GET['status'] ?? 'pending') : 'pending';
$rows = db_all('SELECT r.*, u.name uname, p.name pname, p.slug FROM reviews r JOIN users u ON u.id=r.user_id JOIN products p ON p.id=r.product_id ' . ($status === 'all' ? '' : 'WHERE r.status=? ') . 'ORDER BY r.id DESC LIMIT 100', $status === 'all' ? [] : [$status]);
admin_header('Reviews', 'reviews'); ?>
<div class="tabs"><?php foreach (['pending', 'published', 'rejected', 'all'] as $s): ?><a class="chip <?= $status === $s ? 'on' : '' ?>" href="?status=<?= e($s) ?>"><?= e(ucfirst($s)) ?></a><?php endforeach; ?></div>
<?php if (!$rows): ?><div class="card panel">No reviews here.</div><?php endif; ?>
<?php foreach ($rows as $r): ?><div class="card panel" style="margin-bottom:1rem">
  <div class="row between"><div><b><?= e($r['pname']) ?></b> &middot; <?= stars_html($r['rating']) ?> <?= badge($r['status'], $r['status'] === 'published' ? 'ok' : ($r['status'] === 'pending' ? 'warn' : 'bad')) ?></div><small class="hint"><?= e($r['uname']) ?> &middot; <?= e(substr($r['created_at'], 0, 16)) ?></small></div>
  <h4><?= e($r['title']) ?></h4><p><?= nl2br(e($r['body'])) ?></p>
  <div class="row">
    <?php if ($r['status'] !== 'published'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="publish"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-primary btn-sm">Publish</button></form><?php endif; ?>
    <?php if ($r['status'] !== 'rejected'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-ghost btn-sm">Reject</button></form><?php endif; ?>
    <form method="post" data-confirm="Delete this review permanently?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm">Delete</button></form>
  </div>
  <form method="post" class="code-row" style="margin-top:.8rem"><?= csrf_field() ?><input type="hidden" name="action" value="reply"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="text" name="reply" maxlength="500" placeholder="Public reply from the store (optional)" value="<?= e($r['staff_reply']) ?>" style="text-transform:none"><button class="btn btn-ghost btn-sm">Save reply</button></form>
</div><?php endforeach; ?>
<?php admin_footer();
