<?php
require __DIR__ . '/../../app/bootstrap.php';
require_role(['admin']);

$rows = db_all('SELECT a.*, u.email FROM audit_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 300');
admin_header('Audit log', 'audit'); ?>
<div class="table-wrap card"><table class="table"><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Target</th><th>Detail</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e($r['email'] ?? 'system') ?></td><td><?= e($r['action']) ?></td><td><?= e($r['target']) ?></td><td><?= e($r['detail']) ?></td><td><?= e($r['ip']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php admin_footer();
