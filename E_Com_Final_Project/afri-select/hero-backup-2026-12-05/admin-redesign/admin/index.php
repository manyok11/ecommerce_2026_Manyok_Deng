<?php
require __DIR__ . '/../../app/bootstrap.php';
require_role(['staff', 'admin']);

$stat = [
  'new' => (int)db_val("SELECT COUNT(*) FROM orders WHERE order_status='new'"),
  'today' => (int)db_val('SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()'),
  'rev' => (int)db_val("SELECT COALESCE(SUM(total_cents),0) FROM orders WHERE payment_status='paid' AND order_status<>'cancelled' AND created_at >= (NOW() - INTERVAL 30 DAY)"),
  'low' => (int)db_val("SELECT COUNT(*) FROM products WHERE status='active' AND stock<=5"),
];
$recent = db_all('SELECT * FROM orders ORDER BY id DESC LIMIT 8');
$low = db_all("SELECT id,name,sku,stock FROM products WHERE status='active' AND stock<=5 ORDER BY stock ASC LIMIT 8");
$top = db_all("SELECT oi.name, SUM(oi.qty) q FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.payment_status='paid' AND o.order_status<>'cancelled' GROUP BY oi.name ORDER BY q DESC LIMIT 5");
admin_header('Dashboard', 'dash'); ?>
<div class="stats">
  <div class="card stat"><div class="n"><?= $stat['new'] ?></div><span>New orders awaiting action</span></div>
  <div class="card stat"><div class="n"><?= $stat['today'] ?></div><span>Orders today</span></div>
  <div class="card stat"><div class="n"><?= e(money($stat['rev'])) ?></div><span>Paid sales, last 30 days</span></div>
  <div class="card stat"><div class="n"><?= $stat['low'] ?></div><span>Low-stock products (5 or fewer)</span></div>
</div>
<div class="grid g2">
 <section class="card panel"><div class="row between"><h2>Recent orders</h2><a href="<?= e(url('admin/orders.php')) ?>">All orders</a></div>
  <?php if (!$recent): ?><p>No orders yet.</p><?php else: ?><div class="table-wrap"><table class="table"><tbody><?php foreach ($recent as $o): ?><tr><td><a href="<?= e(url('admin/order_view.php?id=' . (int)$o['id'])) ?>"><?= e($o['order_ref']) ?></a></td><td><?= e($o['customer_name']) ?></td><td><?= e(money($o['total_cents'])) ?></td><td><?= order_badge($o['order_status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
 <section class="card panel"><h2>Low stock</h2><?php if (!$low): ?><p>All good. No products are running low.</p><?php else: ?><table class="table"><tbody><?php foreach ($low as $p): ?><tr><td><a href="<?= e(url('admin/product_edit.php?id=' . (int)$p['id'])) ?>"><?= e($p['name']) ?></a></td><td><?= e($p['sku']) ?></td><td><?= badge((int)$p['stock'] . ' left', $p['stock'] < 1 ? 'bad' : 'warn') ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
 <h3 style="margin-top:1.2rem">Best sellers (paid orders)</h3><?php if (!$top): ?><p>No paid sales yet.</p><?php else: ?><ol><?php foreach ($top as $t): ?><li><?= e($t['name']) ?> <small>(<?= (int)$t['q'] ?> sold)</small></li><?php endforeach; ?></ol><?php endif; ?></section>
</div>
<?php admin_footer();
