<?php
// AI use (CS442 Task 1.4): AI-assisted file. Code generated and/or refined with Claude (Anthropic) under the student's direction; requirements, review and testing by the student. See AI_DECLARATION.md.
function mail_safe($s) { return trim(str_replace(["\r", "\n", '%0a', '%0d'], ' ', (string)$s)); }
function notify_log($text) {
    $dir = APP_ROOT . '/storage';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $f = $dir . '/notifications.log.php';
    if (!file_exists($f)) @file_put_contents($f, "<?php http_response_code(404); exit; ?>\n");   // file is not readable over the web
    @file_put_contents($f, '[' . date('c') . '] ' . $text . "\n", FILE_APPEND | LOCK_EX);
}
function notify_record($orderId, $userId, $channel, $to, $subject, $status, $error = null) {
    try { db_exec('INSERT INTO notifications (order_id,user_id,channel,recipient,subject,status,error) VALUES (?,?,?,?,?,?,?)',
        [$orderId, $userId, $channel, mb_substr($to, 0, 190), $subject ? mb_substr($subject, 0, 190) : null, $status, $error ? mb_substr($error, 0, 255) : null]); }
    catch (Throwable $e) { error_log('notify_record: ' . $e->getMessage()); }
}
function send_email($to, $subject, $body, $orderId = null, $userId = null) {
    $to = mail_safe($to); $subject = mail_safe($subject);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $driver = cfg('notify.email.driver', 'log');
    if ($driver === 'mail') {
        $from = mail_safe(cfg('notify.email.from', 'no-reply@example.com')); $fromName = mail_safe(cfg('notify.email.from_name', cfg('site_name')));
        $headers = "From: " . mb_encode_mimeheader($fromName, 'UTF-8', 'B') . " <$from>\r\nReply-To: $from\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
        $ok = @mail($to, mb_encode_mimeheader($subject, 'UTF-8', 'B'), $body, $headers);
        notify_record($orderId, $userId, 'email', $to, $subject, $ok ? 'sent' : 'failed', $ok ? null : 'mail() returned false');
        return $ok;
    }
    notify_log("EMAIL to $to | $subject | body=omitted");
    notify_record($orderId, $userId, 'email', $to, $subject, 'logged');
    return true;
}
function sms_normalize($phone) {
    $p = preg_replace('~[^0-9+]~', '', (string)$phone);
    if (strpos($p, '00') === 0) $p = '+' . substr($p, 2);
    if ($p !== '' && $p[0] !== '+') $p = cfg('notify.sms.default_country_code', '+211') . ltrim($p, '0');
    return preg_match('~^\+[0-9]{8,15}$~', $p) ? $p : '';
}
function send_sms($phone, $message, $orderId = null, $userId = null) {
    $to = sms_normalize($phone);
    if ($to === '') return false;
    $message = mb_substr(mail_safe($message), 0, 300);
    $driver = cfg('notify.sms.driver', 'log');
    if ($driver === 'africastalking') {
        $base = cfg('notify.sms.sandbox', true) ? 'https://api.sandbox.africastalking.com' : 'https://api.africastalking.com';
        $post = ['username' => cfg('notify.sms.username'), 'to' => $to, 'message' => $message];
        if (cfg('notify.sms.sender_id')) $post['from'] = cfg('notify.sms.sender_id');
        $ch = curl_init($base . '/version1/messaging');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['apiKey: ' . cfg('notify.sms.api_key'), 'Accept: application/json']]);
        $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        $ok = $res !== false && $code >= 200 && $code < 300;
        notify_record($orderId, $userId, 'sms', $to, null, $ok ? 'sent' : 'failed', $ok ? null : 'HTTP ' . $code);
        return $ok;
    }
    notify_log("SMS to $to | message=omitted");
    notify_record($orderId, $userId, 'sms', $to, null, 'logged');
    return true;
}
function receipt_text($o, $items) {
    $L = ['Hello ' . $o['customer_name'] . ',', '', 'Thank you for your order with ' . cfg('business_name') . '.', '', 'Order reference: ' . $o['order_ref'], 'Date: ' . date('Y-m-d H:i'), ''];
    foreach ($items as $i) $L[] = $i['qty'] . ' x ' . $i['name'] . '  -  ' . money($i['line_total_cents']);
    $L[] = '';
    $L[] = 'Subtotal: ' . money($o['subtotal_cents']);
    if ((int)$o['discount_cents'] > 0) $L[] = 'Discount (' . $o['discount_code'] . '): -' . money($o['discount_cents']);
    $L[] = 'Delivery: ' . ($o['delivery_cents'] ? money($o['delivery_cents']) : 'Free');
    $L[] = 'Total: ' . money($o['total_cents']);
    $L[] = 'Payment: ' . ($o['payment_method'] === 'cod' ? 'Pay on ' . ($o['fulfilment'] === 'delivery' ? 'delivery' : 'collection') : payment_status_label($o['payment_status']));
    $L[] = '';
    $L[] = $o['fulfilment'] === 'delivery' ? 'Delivery to: ' . $o['address_line'] . ', ' . $o['city'] : 'Collect from: ' . cfg('collection_address');
    $L[] = '';
    $L[] = 'Track your order any time at ' . abs_url('track.php') . ' using your order reference and this email address.';
    $L[] = '';
    $L[] = cfg('business_name') . ' | ' . cfg('contact.phone') . ' | ' . cfg('contact.email');
    return implode("\n", $L);
}
// Sends the receipt once (atomic claim). Never throws: notifications must not break checkout or payment.
function send_order_receipt($orderId) {
    try {
        if (db_exec('UPDATE orders SET receipt_sent_at=NOW() WHERE id=? AND receipt_sent_at IS NULL', [$orderId]) !== 1) return false;
        $o = db_one('SELECT * FROM orders WHERE id=?', [$orderId]);
        if (!$o) return false;
        $ok = send_email($o['email'], 'Your ' . cfg('site_name') . ' order ' . $o['order_ref'], receipt_text($o, order_items_of($orderId)), $orderId, $o['user_id']);
        if ($o['sms_optin']) send_sms($o['phone'], cfg('site_name') . ': order ' . $o['order_ref'] . ' received. Total ' . money($o['total_cents']) . '. Track: ' . abs_url('track.php'), $orderId, $o['user_id']);
        if (!$ok) db_exec('UPDATE orders SET receipt_sent_at=NULL WHERE id=?', [$orderId]);
        return $ok;
    } catch (Throwable $e) { error_log('send_order_receipt: ' . $e->getMessage()); return false; }
}
function notify_status_change($orderId, $status) {
    $map = ['ready' => 'is ready for collection', 'dispatched' => 'is out for delivery', 'completed' => 'has been completed', 'cancelled' => 'has been cancelled'];
    if (!isset($map[$status])) return;
    try {
        $o = db_one('SELECT * FROM orders WHERE id=?', [$orderId]);
        if (!$o) return;
        $line = 'Your order ' . $o['order_ref'] . ' ' . $map[$status] . '.';
        send_email($o['email'], cfg('site_name') . ' order update: ' . $o['order_ref'], "Hello " . $o['customer_name'] . ",\n\n$line\n\nTrack it at " . abs_url('track.php') . "\n\n" . cfg('business_name'), $orderId, $o['user_id']);
        if ($o['sms_optin'] && in_array($status, ['ready', 'dispatched', 'cancelled'], true)) send_sms($o['phone'], cfg('site_name') . ': ' . $line, $orderId, $o['user_id']);
    } catch (Throwable $e) { error_log('notify_status_change: ' . $e->getMessage()); }
}
