<?php
// JSON results for the admin quick search (Ctrl/Cmd + K). Staff only, read-only, GET.
require __DIR__ . '/../../app/bootstrap.php';
require_role(['staff', 'admin']);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
$q = clean_text($_GET['q'] ?? '', 80);
$items = [];
if (mb_strlen($q) >= 2) {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    foreach (db_all('SELECT id, order_ref, customer_name, total_cents, order_status FROM orders WHERE order_ref LIKE ? OR customer_name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY id DESC LIMIT 6', [$like, $like, $like, $like]) as $o) {
        $items[] = ['group' => 'Orders', 'title' => $o['order_ref'], 'sub' => $o['customer_name'] . ' · ' . money($o['total_cents']) . ' · ' . order_status_label($o['order_status']), 'url' => url('admin/order_view.php?id=' . (int)$o['id'])];
    }
    foreach (db_all('SELECT id, name, sku, stock, status FROM products WHERE name LIKE ? OR sku LIKE ? ORDER BY name LIMIT 6', [$like, $like]) as $p) {
        $items[] = ['group' => 'Products', 'title' => $p['name'], 'sub' => $p['sku'] . ' · ' . (int)$p['stock'] . ' in stock · ' . $p['status'], 'url' => url('admin/product_edit.php?id=' . (int)$p['id'])];
    }
    if (current_user()['role'] === 'admin') {
        foreach (db_all('SELECT id, name, email, role FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY id DESC LIMIT 5', [$like, $like]) as $u) {
            $items[] = ['group' => 'People', 'title' => $u['name'], 'sub' => $u['email'] . ' · ' . $u['role'], 'url' => url('admin/users.php')];
        }
    }
}
echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
