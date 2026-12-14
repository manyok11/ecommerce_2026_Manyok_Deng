<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/notify.php
 * AI contribution: 28% generated or assisted by AI  |  72% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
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
    if ($driver === 'smtp') {
        $err = smtp_send($to, $subject, $body);
        notify_record($orderId, $userId, 'email', $to, $subject, $err === null ? 'sent' : 'failed', $err);
        return $err === null;
    }
    if ($driver === 'mail') {
        $from = mail_safe(cfg('notify.email.from', cfg('contact.email'))); $fromName = mail_safe(cfg('notify.email.from_name', cfg('site_name')));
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

// Minimal SMTP client (STARTTLS on 587 or SSL on 465, AUTH LOGIN). Returns null on success, error string on failure.
function smtp_send($to, $subject, $body) {
    $c = cfg('notify.email', []);
    $host = (string)($c['host'] ?? ''); $port = (int)($c['port'] ?? 587); $secure = strtolower((string)($c['secure'] ?? 'tls'));
    $user = (string)($c['username'] ?? ''); $pass = (string)($c['password'] ?? '');
    $from = mail_safe($c['from'] ?? $user); $fromName = mail_safe($c['from_name'] ?? cfg('site_name'));
    if ($host === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) return 'SMTP is not configured';
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) return 'SMTP connect failed';
    stream_set_timeout($fp, 15);
    $read = function () use ($fp) { $out = ''; while (($line = fgets($fp, 515)) !== false) { $out .= $line; if (isset($line[3]) && $line[3] === ' ') break; } return $out; };
    $cmd = function ($line, $expect) use ($fp, $read) { if ($line !== null) fwrite($fp, $line . "\r\n"); $r = $read(); return (int)substr($r, 0, 3) === $expect ? null : 'SMTP ' . substr(trim($r), 0, 3); };
    $helo = preg_replace('~[^A-Za-z0-9.\-]~', '', parse_url((string)cfg('site_url'), PHP_URL_HOST) ?: 'localhost');
    $err = $cmd(null, 220) ?? $cmd("EHLO $helo", 250);
    if ($err === null && $secure === 'tls') {
        $err = $cmd('STARTTLS', 220);
        if ($err === null && !@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0))) $err = 'SMTP TLS failed';
        if ($err === null) $err = $cmd("EHLO $helo", 250);
    }
    if ($err === null && $user !== '') $err = $cmd('AUTH LOGIN', 334) ?? $cmd(base64_encode($user), 334) ?? $cmd(base64_encode($pass), 235);
    if ($err === null) $err = $cmd("MAIL FROM:<$from>", 250) ?? $cmd("RCPT TO:<$to>", 250) ?? $cmd('DATA', 354);
    if ($err === null) {
        $domain = substr(strrchr($from, '@'), 1);
        $headers = 'Date: ' . date('r') . "\r\nFrom: " . mb_encode_mimeheader($fromName, 'UTF-8', 'B') . " <$from>\r\nTo: <$to>\r\n"
                 . 'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8', 'B') . "\r\nMessage-ID: <" . bin2hex(random_bytes(12)) . "@$domain>\r\n"
                 . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
        $text = preg_replace("~\r?\n~", "\r\n", (string)$body);
        $text = preg_replace('~^\.~m', '..', $text);                // dot-stuffing
        $err = $cmd($headers . "\r\n" . $text . "\r\n.", 250);
    }
    @fwrite($fp, "QUIT\r\n"); fclose($fp);
    return $err;
}

/** True when emails really leave the server (used to warn staff if they do not). */
function email_is_connected() { return in_array(cfg('notify.email.driver', 'log'), ['smtp', 'mail'], true); }
