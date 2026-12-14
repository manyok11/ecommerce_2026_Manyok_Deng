<?php
require __DIR__ . '/../../app/bootstrap.php';
require_role(['admin']);

$rows = db_all('SELECT n.*, o.order_ref FROM notifications n LEFT JOIN orders o ON o.id=n.order_id ORDER BY n.id DESC LIMIT 200');
admin_header('Notifications', 'notes'); ?>
<p class="hint">Email and SMS sent by the system. Status <b>logged</b> means the driver is set to "log" (nothing was actually sent). Change drivers in <code>app/config.php</code>.</p>
<div class="table-wrap card"><table class="table"><thead><tr><th>When</th><th>Channel</th><th>To</th><th>Subject</th><th>Order</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $n): ?><tr><td><?= e(substr($n['created_at'], 0, 16)) ?></td><td><?= e($n['channel']) ?></td><td><?= e($n['recipient']) ?></td><td><?= e($n['subject']) ?></td><td><?= e($n['order_ref']) ?></td><td><?= badge($n['status'], $n['status'] === 'sent' ? 'ok' : ($n['status'] === 'failed' ? 'bad' : 'neutral')) ?><?= $n['error'] ? '<br><small class="hint">' . e($n['error']) . '</small>' : '' ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6">Nothing yet.</td></tr><?php endif; ?></tbody></table></div>
<?php admin_footer();
