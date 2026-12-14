<?php
require __DIR__ . '/../../app/bootstrap.php';
require_role(['staff', 'admin']);

$status = $_GET['status'] ?? ''; $pay = $_GET['pay'] ?? ''; $q = clean_text($_GET['q'] ?? '', 80);
$where = ['1=1']; $par = [];
if (in_array($status, ['new','confirmed','preparing','ready','dispatched','completed','cancelled'], true)) { $where[] = 'order_status=?'; $par[] = $status; }
if (in_array($pay, ['pending','paid','failed','refunded'], true)) { $where[] = 'payment_status=?'; $par[] = $pay; }
if ($q !== '') { $l = '%' . addcslashes($q, '%_\\') . '%'; $where[] = '(order_ref LIKE ? OR customer_name LIKE ? OR email LIKE ? OR phone LIKE ?)'; array_push($par, $l, $l, $l, $l); }
$W = implode(' AND ', $where);
$total = (int)db_val("SELECT COUNT(*) FROM orders WHERE $W", $par);
$pg = paginate($total, 20, (int)($_GET['page'] ?? 1));
$rows = db_all("SELECT * FROM orders WHERE $W ORDER BY id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $par);
admin_header('Orders', 'orders', 'Track, filter and update every order in one place.'); ?>
<form class="card filters" method="get" style="grid-template-columns:2fr 1fr 1fr auto auto">
 <div><label>Search</label><input type="search" name="q" value="<?= e($q) ?>" placeholder="Reference, name, email, phone"></div>
 <div><label>Order status</label><select name="status"><option value="">All</option><?php foreach (['new','confirmed','preparing','ready','dispatched','completed','cancelled'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(order_status_label($s)) ?></option><?php endforeach; ?></select></div>
 <div><label>Payment</label><select name="pay"><option value="">All</option><?php foreach (['pending','paid','failed','refunded'] as $s): ?><option value="<?= $s ?>" <?= $pay === $s ? 'selected' : '' ?>><?= e(payment_status_label($s)) ?></option><?php endforeach; ?></select></div>
 <button class="btn btn-primary btn-sm">Filter</button>
 <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/export_orders.php?' . http_build_query(array_filter(['status' => is_string($status) ? $status : '', 'pay' => is_string($pay) ? $pay : ''])))) ?>" title="Download these orders as a spreadsheet"><?= icon('download') ?> Export CSV</a></form>
<div class="table-wrap card" style="margin-top:1rem"><table class="table"><thead><tr><th>Order</th><th>Customer</th><th>Type</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead><tbody>
<?php foreach ($rows as $o): ?><tr><td><a href="<?= e(url('admin/order_view.php?id=' . (int)$o['id'])) ?>"><?= e($o['order_ref']) ?></a></td><td><?= e($o['customer_name']) ?><br><small class="hint"><?= $o['user_id'] ? 'Registered' : 'Guest' ?></small></td><td><?= e(ucfirst($o['fulfilment'])) ?></td><td><?= e(money($o['total_cents'])) ?></td><td><?= pay_badge($o['payment_status']) ?><br><small class="hint"><?= e(strtoupper($o['payment_method'])) ?></small></td><td><?= order_badge($o['order_status']) ?></td><td><?= e(substr($o['created_at'], 0, 16)) ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7">No orders match.</td></tr><?php endif; ?></tbody></table></div>
<?php pager($pg, array_filter(['q' => $q, 'status' => $status, 'pay' => $pay])); admin_footer();
