<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/admin/search.php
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
// JSON results for the admin quick search (Ctrl/Cmd + K). Staff only, read-only, GET.
require __DIR__ . '/../../app/bootstrap.php';
require_role(['staff', 'admin']);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
$q = clean_text($_GET['q'] ?? '', 80);
// Limit how fast this endpoint can be called to slow down automated enumeration.
$rk = 'admsearch:' . client_ip();
if (!throttle_allowed($rk, 60, 1)) { echo json_encode(['items' => []]); exit; }
throttle_hit($rk);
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
