<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/orders.php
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
function allowed_transitions($status, $fulfilment) {
    switch ($status) {
        case 'new':        return ['confirmed', 'cancelled'];
        case 'confirmed':  return ['preparing', 'cancelled'];
        case 'preparing':  return $fulfilment === 'delivery' ? ['dispatched', 'cancelled'] : ['ready', 'cancelled'];
        case 'ready':      return ['completed'];
        case 'dispatched': return ['completed'];
        default:           return [];
    }
}
function add_order_event($orderId, $actorId, $title, $detail = null, $internal = 0) {
    db_exec('INSERT INTO order_events (order_id,actor_id,title,detail,internal) VALUES (?,?,?,?,?)',
        [$orderId, $actorId, mb_substr($title, 0, 120), $detail ? mb_substr($detail, 0, 500) : null, $internal ? 1 : 0]);
}
// Creates the order atomically: re-checks price + stock + discount with row locks, decrements stock, snapshots the items.
function create_order(array $c, array $cart) {
    $pdo = pdo();
    $pdo->beginTransaction();
    try {
        $subtotal = 0; $items = [];
        foreach ($cart as $pid => $qty) {
            if (!is_numeric($qty) || (int)$qty < 1 || (int)$qty > 20) throw new RuntimeException('CART_INVALID');
            $qty = (int)$qty;
            $st = $pdo->prepare("SELECT id,name,sku,price_cents,stock FROM products WHERE id=? AND status='active' FOR UPDATE");
            $st->execute([(int)$pid]);
            $p = $st->fetch();
            if (!$p || $p['stock'] < $qty) throw new RuntimeException('STOCK:' . ($p ? $p['name'] : 'An item'));
            $line = $p['price_cents'] * $qty;
            if ($line > 4294967295) throw new RuntimeException('TOTAL_LIMIT');
            $subtotal += $line;
            if ($subtotal > 4294967295) throw new RuntimeException('TOTAL_LIMIT');
            $items[] = [$p, (int)$qty, $line];
        }
        if (!$items) throw new RuntimeException('EMPTY');
        $delivery = delivery_fee($subtotal, $c['fulfilment']);
        $discount = 0; $codeUsed = null;
        if (!empty($c['discount_code'])) {
            $ev = discount_evaluate($c['discount_code'], $subtotal, $c['email'], true);
            if (!$ev['ok']) throw new RuntimeException('DISCOUNT:' . $ev['error']);
            $discount = $ev['cents']; $codeUsed = $ev['code'];
            $pdo->prepare('UPDATE discount_codes SET used_count = used_count + 1 WHERE code = ?')->execute([$codeUsed]);
        }
        $total = $subtotal - $discount + $delivery;
        if ($total < 0 || $total > 4294967295) throw new RuntimeException('TOTAL_LIMIT');
        $token = bin2hex(random_bytes(24));
        $ref = 'AFR-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
        $ins = $pdo->prepare('INSERT INTO orders (order_ref,user_id,customer_name,email,phone,fulfilment,address_line,city,notes,subtotal_cents,delivery_cents,discount_cents,discount_code,total_cents,currency,payment_method,sms_optin,access_token_hash)
                              VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $ins->execute([$ref, $c['user_id'], $c['name'], $c['email'], $c['phone'], $c['fulfilment'], $c['address'], $c['city'], $c['notes'],
                       $subtotal, $delivery, $discount, $codeUsed, $total, cfg('currency', 'USD'), $c['payment_method'], !empty($c['sms_optin']) ? 1 : 0, hash('sha256', $token)]);
        $orderId = (int)$pdo->lastInsertId();
        $ii = $pdo->prepare('INSERT INTO order_items (order_id,product_id,name,sku,unit_price_cents,qty,line_total_cents) VALUES (?,?,?,?,?,?,?)');
        $up = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
        foreach ($items as [$p, $qty, $line]) {
            $ii->execute([$orderId, $p['id'], $p['name'], $p['sku'], $p['price_cents'], $qty, $line]);
            $up->execute([$qty, $p['id']]);
        }
        $pdo->prepare('INSERT INTO order_events (order_id,actor_id,title,detail) VALUES (?,?,?,?)')
            ->execute([$orderId, $c['user_id'], 'Order placed', 'We received your order.']);
        $pdo->commit();
        return ['id' => $orderId, 'ref' => $ref, 'token' => $token, 'total' => $total];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
function set_order_status($id, $new, $actorId, $note = '') {
    $pdo = pdo();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id,order_status,fulfilment FROM orders WHERE id=? FOR UPDATE');
        $st->execute([$id]);
        $o = $st->fetch();
        if (!$o || !in_array($new, allowed_transitions($o['order_status'], $o['fulfilment']), true)) { $pdo->rollBack(); return false; }
        $pdo->prepare('UPDATE orders SET order_status=? WHERE id=?')->execute([$new, $id]);
        if ($new === 'cancelled') {
            $pdo->prepare('UPDATE products p JOIN order_items oi ON oi.product_id = p.id SET p.stock = p.stock + oi.qty WHERE oi.order_id = ?')->execute([$id]);
            // a cancelled order gives its discount-code use back
            $pdo->prepare('UPDATE discount_codes d JOIN orders o ON o.discount_code = d.code SET d.used_count = IF(d.used_count > 0, d.used_count - 1, 0) WHERE o.id = ?')->execute([$id]);
        }
        $pdo->prepare('INSERT INTO order_events (order_id,actor_id,title,detail) VALUES (?,?,?,?)')
            ->execute([$id, $actorId, 'Status: ' . order_status_label($new), $note !== '' ? mb_substr($note, 0, 500) : null]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    notify_status_change($id, $new);   // after commit; never throws
    return true;
}
// Releases stock held by unpaid online orders (runs occasionally; also safe to call from a cron job)
function expire_unpaid_orders($minutes = 60) {
    $minutes = (int)$minutes;
    $rows = db_all("SELECT id FROM orders WHERE payment_method IN ('paystack','demo') AND payment_status='pending' AND order_status='new'
                    AND created_at < (NOW() - INTERVAL $minutes MINUTE) LIMIT 20");
    foreach ($rows as $r) set_order_status((int)$r['id'], 'cancelled', null, 'Payment was not completed in time.');
}
function expire_unpaid_orders_maybe() { if (random_int(1, 15) === 1) expire_unpaid_orders(60); }
function order_by_ref($ref) { return db_one('SELECT * FROM orders WHERE order_ref=?', [$ref]); }
function order_items_of($id) { return db_all('SELECT * FROM order_items WHERE order_id=? ORDER BY id', [$id]); }
function order_events_of($id, $includeInternal = false) {
    return db_all('SELECT * FROM order_events WHERE order_id=? ' . ($includeInternal ? '' : 'AND internal=0 ') . 'ORDER BY id', [$id]);
}
function order_access_allowed(array $o, $token = '') {
    $u = current_user();
    if ($u && ($u['role'] === 'admin' || $u['role'] === 'staff')) return true;
    if ($u && $o['user_id'] && (int)$o['user_id'] === (int)$u['id']) return true;
    if (!empty($_SESSION['order_grants'][$o['id']])) return true;
    if ($token !== '' && hash_equals($o['access_token_hash'], hash('sha256', $token))) { $_SESSION['order_grants'][$o['id']] = true; return true; }
    return false;
}
