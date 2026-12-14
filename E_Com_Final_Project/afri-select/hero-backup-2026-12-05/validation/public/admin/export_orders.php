<?php
// Downloads orders as CSV for Excel/Sheets. Uses the same filters as the Orders page.
require __DIR__ . '/../../app/bootstrap.php';
require_role(['staff', 'admin']);
$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : ''; $pay = is_string($_GET['pay'] ?? null) ? $_GET['pay'] : '';
$where = ['1=1']; $par = [];
if (in_array($status, ['new','confirmed','preparing','ready','dispatched','completed','cancelled'], true)) { $where[] = 'order_status=?'; $par[] = $status; }
if (in_array($pay, ['pending','paid','failed','refunded'], true)) { $where[] = 'payment_status=?'; $par[] = $pay; }
$rows = db_all('SELECT order_ref, created_at, customer_name, email, phone, fulfilment, city, subtotal_cents, delivery_cents, discount_cents, total_cents, currency, payment_method, payment_status, order_status FROM orders WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 5000', $par);
audit('orders_export', null, count($rows) . ' rows' . ($status ? ' status=' . $status : '') . ($pay ? ' pay=' . $pay : ''));

// A cell starting with = + - @ (or tab/CR) would run as a formula in Excel: prefix it with an apostrophe.
function csv_safe($v) { $v = (string)$v; return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) ? "'" . $v : $v; }
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="afrix-orders-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store, private');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM so Excel shows names and emoji correctly
fputcsv($out, ['Order', 'Date', 'Customer', 'Email', 'Phone', 'Fulfilment', 'City', 'Subtotal', 'Delivery', 'Discount', 'Total', 'Currency', 'Payment method', 'Payment status', 'Order status']);
foreach ($rows as $r) {
    fputcsv($out, array_map('csv_safe', [$r['order_ref'], $r['created_at'], $r['customer_name'], $r['email'], $r['phone'], $r['fulfilment'], $r['city'],
        number_format($r['subtotal_cents'] / 100, 2, '.', ''), number_format($r['delivery_cents'] / 100, 2, '.', ''), number_format($r['discount_cents'] / 100, 2, '.', ''),
        number_format($r['total_cents'] / 100, 2, '.', ''), $r['currency'], $r['payment_method'], payment_status_label($r['payment_status']), order_status_label($r['order_status'])]));
}
fclose($out);
