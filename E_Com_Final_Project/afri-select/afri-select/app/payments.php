<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/payments.php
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
function paystack_request($method, $path, $body = null) {
    $secret = cfg('paystack.secret_key');
    if (!$secret) return null;
    $ch = curl_init('https://api.paystack.co' . $path);
    $headers = ['Authorization: Bearer ' . $secret, 'Content-Type: application/json'];
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $res = curl_exec($ch);
    if ($res === false) { error_log('Paystack cURL error: ' . curl_error($ch)); curl_close($ch); return null; }
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($httpCode < 200 || $httpCode >= 300) return null;
    $j = json_decode($res, true);
    return is_array($j) ? $j : null;
}
// The amount and currency Paystack is actually asked to charge. The payments row stores these,
// and verification compares Paystack's answer against that row, so a converted charge stays verifiable.
function paystack_charge_amount($totalCents, $orderCurrency) {
    $cur = strtoupper((string)cfg('paystack.charge_currency', ''));
    $rate = (float)cfg('paystack.usd_to_charge_rate', 0);
    if ($cur === '' || $cur === strtoupper($orderCurrency)) return [(int)$totalCents, strtoupper($orderCurrency)];
    if ($rate <= 0) throw new RuntimeException('PAYMENT_INIT');
    return [(int)round($totalCents * $rate), $cur];
}
// Starts a payment attempt and returns the URL the customer should be sent to.
function payment_init(array $order) {
    $provider = $order['payment_method'];
    if (!in_array($provider, ['paystack', 'demo'], true) || ($provider === 'demo' && cfg('env') !== 'development')) throw new RuntimeException('PAYMENT_INIT');
    $pdo = pdo();
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT id,order_ref,email,total_cents,currency,payment_status,order_status,payment_method FROM orders WHERE id=? FOR UPDATE');
        $lock->execute([(int)$order['id']]); $fresh = $lock->fetch();
        if (!$fresh || !in_array($fresh['payment_status'], ['pending', 'failed'], true) || $fresh['order_status'] === 'cancelled' || $fresh['payment_method'] !== $provider) {
            throw new RuntimeException('PAYMENT_NOT_AVAILABLE');
        }
        $active = $pdo->prepare("SELECT reference,checkout_url FROM payments WHERE order_id=? AND status='initiated' ORDER BY id DESC LIMIT 1 FOR UPDATE");
        $active->execute([(int)$order['id']]); $existing = $active->fetch();
        if ($existing) {
            $pdo->commit();
            if (!empty($existing['checkout_url'])) return $existing['checkout_url'];
            throw new RuntimeException('PAYMENT_INIT_IN_PROGRESS');
        }
        $ref = 'AFR' . date('ymdHis') . strtoupper(bin2hex(random_bytes(12)));
        [$chargeCents, $chargeCur] = $provider === 'paystack' ? paystack_charge_amount((int)$fresh['total_cents'], $fresh['currency']) : [(int)$fresh['total_cents'], $fresh['currency']];
        $ins = $pdo->prepare('INSERT INTO payments (order_id,provider,reference,amount_cents,currency) VALUES (?,?,?,?,?)');
        $ins->execute([$fresh['id'], $provider, $ref, $chargeCents, $chargeCur]);
        $paymentId = (int)$pdo->lastInsertId();
        $pdo->commit();
        $order = array_merge($order, $fresh);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof RuntimeException) throw $e;
        throw new RuntimeException('PAYMENT_INIT');
    }
    if ($provider === 'paystack') {
        $res = paystack_request('POST', '/transaction/initialize', [
            'email' => $order['email'], 'amount' => $chargeCents, 'currency' => $chargeCur,
            'reference' => $ref, 'callback_url' => abs_url('paystack_callback.php'), 'metadata' => ['order_ref' => $order['order_ref']],
            'channels' => cfg('paystack.channels', ['card', 'mobile_money']),   // brief: at least card and mobile money
        ]);
        if (!$res || empty($res['status']) || empty($res['data']['authorization_url'])) {
            db_exec("UPDATE payments SET status='failed' WHERE id=? AND status='initiated'", [$paymentId]);
            throw new RuntimeException('PAYMENT_INIT');
        }
        $url = (string)$res['data']['authorization_url'];
        if (!preg_match('~^https://checkout\.paystack\.com/[A-Za-z0-9_-]+$~', $url)) {
            db_exec("UPDATE payments SET status='failed' WHERE id=? AND status='initiated'", [$paymentId]);
            throw new RuntimeException('PAYMENT_INIT');
        }
        db_exec("UPDATE payments SET checkout_url=? WHERE id=? AND status='initiated'", [$url, $paymentId]);
        return $url;
    }
    $url = abs_url('pay_demo.php?pref=' . rawurlencode($ref));
    db_exec("UPDATE payments SET checkout_url=? WHERE id=? AND status='initiated'", [$url, $paymentId]);
    return $url;
}
// Idempotent: safe to call from the callback, the webhook, and the demo page. Sends the receipt exactly once.
function payment_mark_paid($paymentId, $orderId, $raw) {
    $pdo = pdo();
    $newlyPaid = false;
    $pdo->beginTransaction();
    try {
        $o = $pdo->prepare('SELECT payment_status,order_status FROM orders WHERE id=? FOR UPDATE');
        $o->execute([$orderId]); $orderState = $o->fetch();
        if (!$orderState) throw new RuntimeException('ORDER_NOT_FOUND');
        $n = $pdo->prepare("UPDATE payments SET status='success', verified_at=COALESCE(verified_at,NOW()), raw_response=? WHERE id=? AND order_id=? AND status<>'success'");
        $n->execute([mb_substr((string)$raw, 0, 500), $paymentId, $orderId]);
        if ($n->rowCount() === 1) {
            if (in_array($orderState['payment_status'], ['pending', 'failed'], true)) {
                $o = $pdo->prepare("UPDATE orders SET payment_status='paid' WHERE id=? AND payment_status IN ('pending','failed')");
                $o->execute([$orderId]);
            }
            if (in_array($orderState['payment_status'], ['pending', 'failed'], true)) {
                $newlyPaid = true;
                $pdo->prepare('INSERT INTO order_events (order_id,title,detail) VALUES (?,?,?)')->execute([$orderId, 'Payment received', 'Your payment was confirmed.']);
                if ($orderState['order_status'] === 'cancelled') {
                    $pdo->prepare('INSERT INTO order_events (order_id,title,detail,internal) VALUES (?,?,?,1)')
                        ->execute([$orderId, 'ATTENTION', 'Payment arrived after the order was cancelled. Review and refund or re-open manually.']);
                }
            } else {
                $pdo->prepare('INSERT INTO order_events (order_id,title,detail,internal) VALUES (?,?,?,1)')
                    ->execute([$orderId, 'ATTENTION', 'A second payment attempt succeeded after the order had already been paid or refunded. Review for a duplicate charge and refund if required.']);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    if ($newlyPaid) {
        send_order_receipt((int)$orderId);
        try { audit('payment_verified', 'order:' . (int)$orderId, 'provider verification succeeded'); } catch (Throwable $e) {}
    }
    return true;
}
// Never trust a redirect alone: ask Paystack, then compare status, amount, currency and reference.
function payment_verify_and_mark($reference) {
    $pay = db_one('SELECT * FROM payments WHERE reference=?', [$reference]);
    if (!$pay) return false;
    if ($pay['status'] === 'success') return true;
    if ($pay['provider'] !== 'paystack') return false;
    $res = paystack_request('GET', '/transaction/verify/' . rawurlencode($reference));
    $d = $res['data'] ?? null;
    if (!$res || empty($res['status']) || !is_array($d)) return false;
    $ok = ($d['status'] ?? '') === 'success'
        && (int)($d['amount'] ?? -1) === (int)$pay['amount_cents']
        && strtoupper((string)($d['currency'] ?? '')) === strtoupper($pay['currency'])
        && ($d['reference'] ?? '') === $reference;
    if ($ok) {
        $summary = json_encode(['status' => 'success', 'amount' => (int)$d['amount'], 'currency' => strtoupper((string)$d['currency']), 'reference' => (string)$d['reference']]);
        payment_mark_paid((int)$pay['id'], (int)$pay['order_id'], $summary);
        return true;
    }
    if (in_array($d['status'] ?? '', ['failed', 'abandoned'], true)) db_exec("UPDATE payments SET status='failed' WHERE id=? AND status='initiated'", [$pay['id']]);
    return false;
}
