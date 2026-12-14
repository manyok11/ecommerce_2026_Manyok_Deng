<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/cart.php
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
function cart_get() { return isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : []; }
function cart_count() { return array_sum(cart_get()); }
function cart_add($id, $qty) {
    $p = db_one("SELECT id,stock FROM products WHERE id=? AND status='active'", [$id]);
    if (!$p || $p['stock'] < 1) return false;
    $cart = cart_get();
    $cart[$id] = min((int)$p['stock'], ($cart[$id] ?? 0) + max(1, $qty), 20);
    $_SESSION['cart'] = $cart;
    return true;
}
function cart_set($id, $qty) {
    $cart = cart_get();
    if (!isset($cart[$id])) return;                 // ignore forged ids; new items go through cart_add()
    if ($qty <= 0) unset($cart[$id]); else $cart[$id] = min($qty, 20);
    $_SESSION['cart'] = $cart;
}
// Returns lines with LIVE prices/stock from the database (never trust browser prices)
function cart_lines() {
    $cart = cart_get();
    if (!$cart) return ['lines' => [], 'subtotal' => 0, 'issues' => []];
    $ids = array_map('intval', array_keys($cart));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_all("SELECT id,name,slug,sku,price_cents,stock,image FROM products WHERE status='active' AND id IN ($in)", $ids);
    $by = [];
    foreach ($rows as $r) $by[$r['id']] = $r;
    $lines = []; $sub = 0; $issues = [];
    foreach ($cart as $id => $qty) {
        if (!isset($by[$id])) { unset($_SESSION['cart'][$id]); $issues[] = 'An item in your cart is no longer available and was removed.'; continue; }
        $p = $by[$id];
        if ($p['stock'] < 1) { unset($_SESSION['cart'][$id]); $issues[] = $p['name'] . ' is out of stock and was removed.'; continue; }
        if ($qty > $p['stock']) { $qty = (int)$p['stock']; $_SESSION['cart'][$id] = $qty; $issues[] = 'Quantity for ' . $p['name'] . ' was reduced to the available stock (' . $qty . ').'; }
        $line = $p['price_cents'] * $qty;
        $sub += $line;
        $lines[] = $p + ['qty' => $qty, 'line_cents' => $line];
    }
    return ['lines' => $lines, 'subtotal' => $sub, 'issues' => $issues];
}
function delivery_fee($subtotal, $fulfilment) {
    if ($fulfilment !== 'delivery') return 0;
    $free = (int)cfg('free_delivery_over_cents', 0);
    if ($free > 0 && $subtotal >= $free) return 0;
    return (int)cfg('delivery_fee_cents', 0);
}
