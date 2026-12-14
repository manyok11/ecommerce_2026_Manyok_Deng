<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/admin/index.php  (page: Admin dashboard)
 * AI contribution: 30% generated or assisted by AI  |  70% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The revenue bar chart (SVG, zero-filled daily series) and the sparkline KPI cards were drafted with
 *     AI — custom SVG charting without a library is complex.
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
 *   - I chose which KPIs to show (revenue, orders, average order, customers) because these are what a
 *     small business owner in Juba actually wants to see at a glance.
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
require __DIR__ . '/../../app/bootstrap.php';
require_role(['staff', 'admin']);
$me = current_user();

// ---- Figures ---------------------------------------------------------------------------------------------
$paid = "payment_status='paid' AND order_status<>'cancelled'";
$rev30  = (int)db_val("SELECT COALESCE(SUM(total_cents),0) FROM orders WHERE $paid AND created_at >= (CURDATE() - INTERVAL 29 DAY)");
$revPrev = (int)db_val("SELECT COALESCE(SUM(total_cents),0) FROM orders WHERE $paid AND created_at >= (CURDATE() - INTERVAL 59 DAY) AND created_at < (CURDATE() - INTERVAL 29 DAY)");
$paidN30 = (int)db_val("SELECT COUNT(*) FROM orders WHERE $paid AND created_at >= (CURDATE() - INTERVAL 29 DAY)");
$ord30  = (int)db_val("SELECT COUNT(*) FROM orders WHERE order_status<>'cancelled' AND created_at >= (CURDATE() - INTERVAL 29 DAY)");
$ordPrev = (int)db_val("SELECT COUNT(*) FROM orders WHERE order_status<>'cancelled' AND created_at >= (CURDATE() - INTERVAL 59 DAY) AND created_at < (CURDATE() - INTERVAL 29 DAY)");
$aov = $paidN30 ? intdiv($rev30, $paidN30) : 0;
$newOrders = (int)db_val("SELECT COUNT(*) FROM orders WHERE order_status='new'");
$pendingPay = (int)db_val("SELECT COUNT(*) FROM orders WHERE payment_status='pending' AND payment_method<>'cod' AND order_status<>'cancelled'");
$customers = (int)db_val("SELECT COUNT(*) FROM users WHERE role='customer'");
$newCustomers = (int)db_val("SELECT COUNT(*) FROM users WHERE role='customer' AND created_at >= (CURDATE() - INTERVAL 29 DAY)");

// Daily series for the last 30 days (zero-filled)
$days = [];
for ($i = 29; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = ['rev' => 0, 'n' => 0];
foreach (db_all("SELECT DATE(created_at) d, SUM(CASE WHEN $paid THEN total_cents ELSE 0 END) rev, SUM(order_status<>'cancelled') n FROM orders WHERE created_at >= (CURDATE() - INTERVAL 29 DAY) GROUP BY DATE(created_at)") as $r) {
    if (isset($days[$r['d']])) $days[$r['d']] = ['rev' => (int)$r['rev'], 'n' => (int)$r['n']];
}
$pipeline = [];
foreach (db_all("SELECT order_status s, COUNT(*) n FROM orders WHERE order_status NOT IN ('completed','cancelled') GROUP BY order_status") as $r) $pipeline[$r['s']] = (int)$r['n'];
$recent = db_all('SELECT * FROM orders ORDER BY id DESC LIMIT 6');
$low = db_all("SELECT id,name,sku,stock FROM products WHERE status='active' AND stock<=5 ORDER BY stock ASC, name LIMIT 6");
$top = db_all("SELECT oi.name, SUM(oi.qty) q, SUM(oi.qty*oi.unit_price_cents) rev FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.$paid GROUP BY oi.name ORDER BY q DESC LIMIT 5");
$activity = $me['role'] === 'admin' ? db_all("SELECT a.action, a.target, a.detail, a.created_at, u.name FROM audit_log a LEFT JOIN users u ON u.id=a.user_id WHERE a.user_id IS NOT NULL ORDER BY a.id DESC LIMIT 6") : [];

// ---- Helpers ---------------------------------------------------------------------------------------------
function dash_delta($now, $before) {
    if ($before <= 0) return $now > 0 ? ['New', 'up', 'vs. nothing in the previous 30 days'] : ['0%', 'flat', 'no change vs. previous 30 days'];
    $pct = (int)round(($now - $before) / $before * 100);
    return [($pct > 0 ? '+' : '') . $pct . '%', $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat'), 'vs. previous 30 days'];
}
function dash_spark(array $vals) {   // 14-point sparkline (decorative; the number beside it carries the meaning)
    $vals = array_slice($vals, -14); $max = max(1, max($vals)); $n = count($vals); $pts = [];
    foreach ($vals as $i => $v) $pts[] = round($i * (120 / max(1, $n - 1)), 1) . ',' . round(34 - ($v / $max) * 28, 1);
    $line = implode(' ', $pts);
    return '<svg class="spark" viewBox="0 0 120 38" preserveAspectRatio="none" aria-hidden="true"><polygon points="0,38 ' . $line . ' 120,38" class="spark-area"/><polyline points="' . $line . '" class="spark-line"/></svg>';
}
function money_short($cents) {
    $v = $cents / 100; $sym = cfg('currency_symbol', '$');
    if ($v >= 1000000) return $sym . rtrim(rtrim(number_format($v / 1000000, 1), '0'), '.') . 'M';
    if ($v >= 1000) return $sym . rtrim(rtrim(number_format($v / 1000, 1), '0'), '.') . 'k';
    return $sym . number_format($v, 0);
}
function audit_label($a) {
    $m = ['product_update' => 'updated a product', 'product_add' => 'added a product', 'product_create' => 'added a product', 'category_add' => 'added a category', 'category_delete' => 'deleted a category',
          'category_rename' => 'renamed a category', 'brand_add' => 'added a brand', 'brand_delete' => 'deleted a brand', 'brand_rename' => 'renamed a brand', 'order_status' => 'changed an order status',
          'orders_export' => 'exported orders', 'login_success' => 'signed in', 'review_publish' => 'published a review', 'discount_create' => 'created a discount code', 'mark_paid' => 'marked an order paid', 'refund_recorded' => 'recorded a refund', 'staff_create' => 'added a staff member'];
    return $m[$a] ?? str_replace('_', ' ', $a);
}

$revVals = array_column($days, 'rev'); $ordVals = array_column($days, 'n');
$dRev = dash_delta($rev30, $revPrev); $dOrd = dash_delta($ord30, $ordPrev);
$hour = (int)date('G'); $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$first = explode(' ', (string)$me['name'])[0];

// Chart geometry
$maxRev = max(1, max($revVals));
$step = $maxRev <= 10000 ? 2500 : ($maxRev <= 100000 ? 25000 : ($maxRev <= 1000000 ? 250000 : 2500000));
$top_ = (int)(ceil($maxRev / $step) * $step);
$W = 640; $H = 220; $padL = 46; $padB = 26; $padT = 10; $plotW = $W - $padL - 6; $plotH = $H - $padB - $padT;
$slot = $plotW / 30; $barW = max(4, $slot - 4);

admin_header('Dashboard', 'dash'); ?>
<?php if (!email_is_connected()): ?><div class="ax-devnote" role="alert"><?= icon('mail') ?><span><b>Email is not connected.</b> Customers will not receive activation links, receipts or password resets. Set the SMTP details under <code>notify.email</code> in <code>app/config.php</code>.</span></div><?php endif; ?>

<section class="dash-hero fx-spot" data-reveal>
  <div>
    <span class="dash-date"><?= icon('clock') ?> <?= e(date('l, j F Y')) ?></span>
    <h2><?= e($greet) ?>, <?= e($first) ?>.</h2>
    <p><?php if ($newOrders || $pendingPay || $low): ?>Here is what needs you today:
      <?= $newOrders ? '<b>' . $newOrders . ' new order' . ($newOrders === 1 ? '' : 's') . '</b>' : '' ?><?= $newOrders && ($pendingPay || $low) ? ', ' : '' ?>
      <?= $pendingPay ? '<b>' . $pendingPay . ' awaiting payment</b>' : '' ?><?= $pendingPay && $low ? ' and ' : '' ?>
      <?= $low ? '<b>' . count($low) . ' product' . (count($low) === 1 ? '' : 's') . ' low on stock</b>' : '' ?>.
    <?php else: ?>Everything is up to date. No orders or stock need attention right now.<?php endif; ?></p>
  </div>
  <div class="quick-actions">
    <a class="qa" href="<?= e(url('admin/orders.php?status=new')) ?>" data-magnetic><?= icon('receipt') ?><span>New orders</span></a>
    <a class="qa" href="<?= e(url('admin/product_edit.php')) ?>" data-magnetic><?= icon('plus') ?><span>Add product</span></a>
    <?php if ($me['role'] === 'admin'): ?><a class="qa" href="<?= e(url('admin/discounts.php')) ?>" data-magnetic><?= icon('tag') ?><span>Discounts</span></a><?php endif; ?>
    <a class="qa" href="<?= e(url('admin/export_orders.php')) ?>" data-magnetic><?= icon('download') ?><span>Export CSV</span></a>
  </div>
</section>

<div class="kpi-grid">
  <article class="kpi fx-spot" data-tilt="4" data-reveal>
    <div class="kpi-head"><span class="kpi-ico"><?= icon('wallet') ?></span><span>Revenue</span><span class="delta delta-<?= $dRev[1] ?>" title="<?= e($dRev[2]) ?>"><?= $dRev[1] === 'down' ? '&darr;' : ($dRev[1] === 'up' ? '&uarr;' : '&rarr;') ?> <?= e($dRev[0]) ?></span></div>
    <div class="kpi-val"><?= e(money($rev30)) ?></div><div class="kpi-sub">Paid sales, last 30 days</div><?= dash_spark($revVals) ?>
  </article>
  <article class="kpi fx-spot" data-tilt="4" data-reveal>
    <div class="kpi-head"><span class="kpi-ico"><?= icon('receipt') ?></span><span>Orders</span><span class="delta delta-<?= $dOrd[1] ?>" title="<?= e($dOrd[2]) ?>"><?= $dOrd[1] === 'down' ? '&darr;' : ($dOrd[1] === 'up' ? '&uarr;' : '&rarr;') ?> <?= e($dOrd[0]) ?></span></div>
    <div class="kpi-val"><?= $ord30 ?></div><div class="kpi-sub">Placed in the last 30 days</div><?= dash_spark($ordVals) ?>
  </article>
  <article class="kpi fx-spot" data-tilt="4" data-reveal>
    <div class="kpi-head"><span class="kpi-ico"><?= icon('trend') ?></span><span>Average order</span></div>
    <div class="kpi-val"><?= e(money($aov)) ?></div><div class="kpi-sub"><?= $paidN30 ?> paid order<?= $paidN30 === 1 ? '' : 's' ?> in 30 days</div>
    <div class="kpi-meter" aria-hidden="true"><span style="width:<?= min(100, $paidN30 && $ord30 ? (int)round($paidN30 / $ord30 * 100) : 0) ?>%"></span></div>
    <div class="kpi-foot"><?= $ord30 ? (int)round($paidN30 / $ord30 * 100) : 0 ?>% of orders paid</div>
  </article>
  <article class="kpi fx-spot" data-tilt="4" data-reveal>
    <div class="kpi-head"><span class="kpi-ico"><?= icon('users') ?></span><span>Customers</span><?php if ($newCustomers): ?><span class="delta delta-up" title="new in the last 30 days">&uarr; <?= $newCustomers ?> new</span><?php endif; ?></div>
    <div class="kpi-val"><?= $customers ?></div><div class="kpi-sub">Registered accounts</div>
    <div class="kpi-foot"><?= $newOrders ?> new order<?= $newOrders === 1 ? '' : 's' ?> &middot; <?= $pendingPay ?> awaiting payment</div>
  </article>
</div>

<div class="dash-grid">
  <section class="card panel dash-chart fx-spot" data-reveal>
    <div class="panel-head"><div><h2>Revenue, last 30 days</h2><p class="hint">Paid orders only. Hover a bar for the day&rsquo;s figures.</p></div><span class="chip-total"><?= e(money($rev30)) ?></span></div>
    <div class="chart-wrap">
      <svg class="bar-chart" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Daily paid revenue for the last 30 days. Total <?= e(money($rev30)) ?>.">
        <?php for ($g = 0; $g <= 2; $g++): $val = $top_ * $g / 2; $y = $padT + $plotH - ($val / $top_) * $plotH; ?>
          <line class="grid-line" x1="<?= $padL ?>" x2="<?= $W - 6 ?>" y1="<?= round($y, 1) ?>" y2="<?= round($y, 1) ?>"/>
          <text class="axis" x="<?= $padL - 8 ?>" y="<?= round($y + 4, 1) ?>" text-anchor="end"><?= e(money_short((int)$val)) ?></text>
        <?php endfor; ?>
        <?php $i = 0; foreach ($days as $d => $v): $h = $v['rev'] > 0 ? max(3, ($v['rev'] / $top_) * $plotH) : 0; $x = $padL + $i * $slot + ($slot - $barW) / 2; $y = $padT + $plotH - $h; $r = min(4, $h / 2, $barW / 2); ?>
          <g class="bar-g" data-tip="<?= e(date('D j M', strtotime($d))) ?>|<?= e(money($v['rev'])) ?> paid|<?= (int)$v['n'] ?> order<?= $v['n'] === 1 ? '' : 's' ?>">
            <rect class="bar-hit" x="<?= round($padL + $i * $slot, 1) ?>" y="<?= $padT ?>" width="<?= round($slot, 1) ?>" height="<?= $plotH ?>"/>
            <?php if ($h > 0): ?><path class="bar" d="M<?= round($x, 1) ?> <?= round($padT + $plotH, 1) ?>V<?= round($y + $r, 1) ?>q0 -<?= round($r, 1) ?> <?= round($r, 1) ?> -<?= round($r, 1) ?>h<?= round($barW - 2 * $r, 1) ?>q<?= round($r, 1) ?> 0 <?= round($r, 1) ?> <?= round($r, 1) ?>V<?= round($padT + $plotH, 1) ?>z"/><?php else: ?><rect class="bar-zero" x="<?= round($x, 1) ?>" y="<?= $padT + $plotH - 2 ?>" width="<?= round($barW, 1) ?>" height="2" rx="1"/><?php endif; ?>
          </g>
          <?php if ($i % 7 === 1): ?><text class="axis" x="<?= round($padL + $i * $slot + $slot / 2, 1) ?>" y="<?= $H - 6 ?>" text-anchor="middle"><?= e(date('j M', strtotime($d))) ?></text><?php endif; ?>
        <?php $i++; endforeach; ?>
        <line class="base-line" x1="<?= $padL ?>" x2="<?= $W - 6 ?>" y1="<?= $padT + $plotH ?>" y2="<?= $padT + $plotH ?>"/>
      </svg>
      <?php if ($rev30 === 0): ?><div class="chart-empty"><?= icon('trend') ?><span>No paid sales in the last 30 days yet. Bars appear here as payments arrive.</span></div><?php endif; ?>
    </div>
    <details class="chart-table"><summary>View as table</summary>
      <div class="table-wrap"><table class="table"><thead><tr><th>Day</th><th>Paid revenue</th><th>Orders</th></tr></thead><tbody>
      <?php foreach (array_reverse($days, true) as $d => $v): if (!$v['rev'] && !$v['n']) continue; ?><tr><td><?= e(date('D j M Y', strtotime($d))) ?></td><td><?= e(money($v['rev'])) ?></td><td><?= (int)$v['n'] ?></td></tr><?php endforeach; ?>
      <?php if (!$rev30 && !$ord30): ?><tr><td colspan="3">No orders in this period.</td></tr><?php endif; ?></tbody></table></div>
    </details>
  </section>

  <section class="card panel fx-spot" data-reveal>
    <div class="panel-head"><div><h2>Order pipeline</h2><p class="hint">Open orders by stage</p></div><a class="link-more" href="<?= e(url('admin/orders.php')) ?>">All orders &rarr;</a></div>
    <?php $stages = ['new' => 'receipt', 'confirmed' => 'check', 'preparing' => 'box', 'ready' => 'pin', 'dispatched' => 'truck']; $pmax = max(1, max($pipeline ?: [0])); ?>
    <ul class="pipeline">
      <?php foreach ($stages as $s => $ic): $n = $pipeline[$s] ?? 0; ?>
      <li><a href="<?= e(url('admin/orders.php?status=' . $s)) ?>"><span class="pl-ico"><?= icon($ic) ?></span><span class="pl-name"><?= e(order_status_label($s)) ?></span><span class="pl-bar" aria-hidden="true"><span style="width:<?= $n ? max(6, (int)round($n / $pmax * 100)) : 0 ?>%"></span></span><b><?= $n ?></b></a></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<div class="dash-grid dash-grid-3">
  <section class="card panel fx-spot" data-reveal>
    <div class="panel-head"><div><h2>Recent orders</h2></div><a class="link-more" href="<?= e(url('admin/orders.php')) ?>">View all &rarr;</a></div>
    <?php if (!$recent): ?><div class="empty-state"><?= icon('receipt') ?><p>No orders yet. They will appear here the moment a customer checks out.</p></div>
    <?php else: ?><ul class="order-list"><?php foreach ($recent as $o): ?>
      <li><a href="<?= e(url('admin/order_view.php?id=' . (int)$o['id'])) ?>"><span class="ol-avatar" aria-hidden="true"><?= e(admin_initials($o['customer_name'])) ?></span>
        <span class="ol-main"><b><?= e($o['customer_name']) ?></b><small><?= e($o['order_ref']) ?> &middot; <?= e(date('j M, H:i', strtotime($o['created_at']))) ?></small></span>
        <span class="ol-side"><b><?= e(money($o['total_cents'])) ?></b><?= order_badge($o['order_status']) ?></span></a></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>

  <section class="card panel fx-spot" data-reveal>
    <div class="panel-head"><div><h2>Stock alerts</h2><p class="hint">5 or fewer left</p></div><a class="link-more" href="<?= e(url('admin/products.php')) ?>">Products &rarr;</a></div>
    <?php if (!$low): ?><div class="empty-state ok"><?= icon('check') ?><p>All good. No products are running low.</p></div>
    <?php else: ?><ul class="stock-list"><?php foreach ($low as $p): $st = (int)$p['stock']; ?>
      <li><span class="sl-main"><b><?= e($p['name']) ?></b><small><?= e($p['sku']) ?></small><span class="sl-meter <?= $st < 1 ? 'is-out' : '' ?>" aria-hidden="true"><span style="width:<?= max(4, min(100, $st * 20)) ?>%"></span></span></span>
        <span class="sl-side"><?= badge($st < 1 ? 'Out of stock' : $st . ' left', $st < 1 ? 'bad' : 'warn') ?><a class="mini-btn" href="<?= e(url('admin/product_edit.php?id=' . (int)$p['id'])) ?>"><?= icon('pencil') ?> Restock</a></span></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>

  <section class="card panel fx-spot" data-reveal>
    <div class="panel-head"><div><h2>Best sellers</h2><p class="hint">Units sold, paid orders</p></div></div>
    <?php if (!$top): ?><div class="empty-state"><?= icon('star') ?><p>No paid sales yet. Your top products will show here.</p></div>
    <?php else: $tmax = max(1, (int)max(array_column($top, 'q'))); ?><ol class="seller-list"><?php foreach ($top as $n => $t): ?>
      <li><span class="rank"><?= $n + 1 ?></span><span class="sl-main"><b><?= e($t['name']) ?></b><span class="seller-bar" aria-hidden="true"><span style="width:<?= max(6, (int)round($t['q'] / $tmax * 100)) ?>%"></span></span></span><span class="sl-side"><b><?= (int)$t['q'] ?> sold</b><small><?= e(money((int)$t['rev'])) ?></small></span></li>
    <?php endforeach; ?></ol><?php endif; ?>
    <?php if ($activity): ?>
    <h3 class="sub-head">Team activity</h3>
    <ul class="feed"><?php foreach ($activity as $a): ?><li><span class="feed-dot" aria-hidden="true"></span><span><b><?= e(explode(' ', (string)$a['name'])[0]) ?></b> <?= e(audit_label($a['action'])) ?><?= $a['detail'] && !in_array($a['action'], ['login_success'], true) ? ': <i>' . e(mb_substr($a['detail'], 0, 40)) . '</i>' : '' ?><small><?= e(date('j M, H:i', strtotime($a['created_at']))) ?></small></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </section>
</div>
<?php admin_footer();
