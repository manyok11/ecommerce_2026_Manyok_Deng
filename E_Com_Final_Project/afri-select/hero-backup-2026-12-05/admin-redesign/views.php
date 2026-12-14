<?php
function logo_svg($size = 38) {
    return '<svg class="logo-mark" width="' . (int)$size . '" height="' . (int)$size . '" viewBox="0 0 48 48" aria-hidden="true">'
        . '<rect width="48" height="48" rx="13" fill="#123C32"/>'
        . '<circle cx="19" cy="24" r="9" fill="none" stroke="#FFFFFF" stroke-width="4"/>'
        . '<circle cx="29" cy="24" r="9" fill="none" stroke="#F2C66D" stroke-width="4"/></svg>';
}
function icon($name) {
    $p = [
        'cart' => '<circle cx="9" cy="20" r="1.6"/><circle cx="18" cy="20" r="1.6"/><path d="M2 3h3l2.4 11.2a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 2-1.5L21 7H6"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'compare' => '<path d="M7 4v16M17 4v16M3 8l4-4 4 4M13 16l4 4 4-4"/>',
        'truck' => '<path d="M2 6h11v10H2zM13 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'box' => '<path d="m3 7 9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'phone' => '<path d="M5 4h3.2l1.6 4-2 1.4a13 13 0 0 0 5.8 5.8l1.4-2 4 1.6V19a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 3 6.2 2 2 0 0 1 5 4z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.5 7.5 8.5 6 8.5-6"/>',
        'pin' => '<path d="M12 21s7-6.3 7-11a7 7 0 1 0-14 0c0 4.7 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/>',
        'home' => '<path d="M4 11l8-6.5 8 6.5"/><path d="M6.5 9.8V20h11V9.8"/><path d="M10.5 20v-5h3v5"/>',
        'hotel' => '<path d="M4 21V6h9v15"/><path d="M13 10h7v11"/><path d="M7 9h3M7 13h3M7 17h3M16 14h1.5M16 17h1.5"/>',
        'building' => '<rect x="5" y="3" width="14" height="18" rx="1.6"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2"/>',
        'users' => '<circle cx="9" cy="9" r="3"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 6.5a3 3 0 0 1 0 5.6M15.5 20a6 6 0 0 0 5.5-6"/>',
        'sparkle' => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 15.5l.7 2 2 .7-2 .7-.7 2-.7-2-2-.7 2-.7z"/>',
        'award' => '<circle cx="12" cy="9" r="5"/><path d="M9 13.5 7.5 21l4.5-2.6L16.5 21 15 13.5"/>',
        'tools' => '<path d="M14.6 6.4a4 4 0 0 0-5.2 5.2L3.5 17.5 6.5 20.5l5.9-5.9a4 4 0 0 0 5.2-5.2l-2.4 2.4-2.1-2.1z"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.4 2.5 15.6 0 18M12 3c-2.5 2.4-2.5 15.6 0 18"/>',
        'tv' => '<rect x="3" y="5" width="18" height="12" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'fridge' => '<rect x="6" y="3" width="12" height="18" rx="2"/><path d="M6 10h12M9.5 6.5v2M9.5 13v2.5"/>',
        'wind' => '<path d="M3 8h9a2.5 2.5 0 1 0-2.5-2.5M3 12h13a2.5 2.5 0 1 1-2.5 2.5M3 16h6a2 2 0 1 1-2 2"/>',
        'laptop' => '<rect x="4" y="5" width="16" height="10" rx="1.8"/><path d="M2 19h20l-1.4-2.5H3.4z"/>',
        'printer' => '<path d="M7 8V4h10v4"/><rect x="4" y="8" width="16" height="8" rx="2"/><rect x="7" y="14" width="10" height="6"/>',
        'plug' => '<path d="M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0z"/><path d="M12 17v4"/>',
        'alert' => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.4v.1"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.6v.1"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}
function cat_icon($name) {
    $map = ['tv' => 'tv', 'fridge' => 'fridge', 'wind' => 'wind', 'laptop' => 'laptop', 'printer' => 'printer', 'plug' => 'plug'];
    return $map[$name] ?? 'box';
}
function product_img($img) { return $img ? url('image.php?name=' . rawurlencode($img)) : asset('img/placeholder.svg'); }

function page_header($title = '', $active = '') {
    $u = current_user();
    if ($u) header('Cache-Control: no-store, private');
    $cartN = cart_count(); $cmpN = count($_SESSION['compare'] ?? []);
    header('Content-Type: text/html; charset=utf-8');
    $sideShop = [
        'home' => ['Home', 'index.php', 'home'],
        'shop' => ['Shop all products', 'shop.php', 'box'],
        'lg' => ['LG Products', 'lg-products.php', 'tv'],
        'compare' => ['Compare', 'compare.php', 'compare'],
        'track' => ['Track an order', 'track.php', 'truck'],
    ];
    $sideCo = [
        'about' => ['About us', 'about.php', 'building'],
        'service' => ['Service center', 'service.php', 'tools'],
        'journal' => ['Blog & gallery', 'journal.php', 'sparkle'],
        'contact' => ['Contact us', 'contact.php', 'mail'],
    ];
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e(cfg('site_name')) ?> &middot; <?= e(cfg('business_name')) ?></title>
<meta name="description" content="<?= e(cfg('site_name')) ?> — genuine electronics and home appliances from <?= e(cfg('business_name')) ?>, Juba. Verified compatible accessories, warranty and delivery details shown before checkout.">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
<link rel="preload" href="<?= e(asset('fonts/inter-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(asset('fonts/fraunces-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/extras.css')) ?>">
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/extras.js')) ?>" defer></script>
</head>
<body class="has-side">
<a class="skip" href="#main">Skip to content</a>
<div class="app-bg" aria-hidden="true"></div>
<aside class="side" id="side" aria-label="Site navigation">
  <div class="side-head">
    <a class="brand" href="<?= e(url('index.php')) ?>"><?= logo_svg(38) ?><span><?= e(cfg('site_name')) ?><small><?= e(cfg('business_name')) ?></small></span></a>
    <button class="side-close" type="button" aria-label="Close menu" data-side-close>&times;</button>
  </div>
  <nav class="side-nav">
    <span class="side-label">Shop</span>
    <?php foreach ($sideShop as $k => $n): ?>
    <a class="<?= $active === $k ? 'active' : '' ?>" href="<?= e(url($n[1])) ?>"<?= $active === $k ? ' aria-current="page"' : '' ?>><?= icon($n[2]) ?><span><?= e($n[0]) ?></span><?php if ($k === 'compare' && $cmpN): ?><em class="side-count"><?= (int)$cmpN ?></em><?php endif; ?></a>
    <?php endforeach; ?>
    <span class="side-label">Company</span>
    <?php foreach ($sideCo as $k => $n): ?>
    <a class="<?= $active === $k ? 'active' : '' ?>" href="<?= e(url($n[1])) ?>"<?= $active === $k ? ' aria-current="page"' : '' ?>><?= icon($n[2]) ?><span><?= e($n[0]) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="side-bottom">
    <?php if ($u): ?>
      <a class="side-user" href="<?= e(url($u['role'] === 'customer' ? 'account.php' : 'admin/index.php')) ?>"><span class="side-avatar"><?= e(strtoupper(mb_substr($u['name'], 0, 1))) ?></span><span><b><?= e(explode(' ', $u['name'])[0]) ?></b><small><?= $u['role'] === 'customer' ? 'My account' : 'Admin workspace' ?></small></span></a>
    <?php else: ?>
      <div class="side-cta"><b>Shopping as a guest</b><span>No account needed to order. Create one to track every order in one place.</span>
        <div class="side-cta-row"><a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>">Create account</a><a class="btn btn-ghost btn-sm" href="<?= e(url('login.php')) ?>">Sign in</a></div></div>
    <?php endif; ?>
    <a class="side-help" href="tel:<?= e(preg_replace('/\s+/', '', cfg('contact.phone'))) ?>"><?= icon('phone') ?><span><small>Need help?</small><?= e(cfg('contact.phone')) ?></span></a>
  </div>
</aside>
<div class="side-scrim" data-side-close hidden></div>
<header class="topnav">
  <div class="topnav-in">
    <button class="topnav-menu" type="button" aria-label="Open menu" aria-controls="side" aria-expanded="false" data-side-open><?= icon('menu') ?></button>
    <a class="brand topnav-brand" href="<?= e(url('index.php')) ?>"><?= logo_svg(32) ?><span><?= e(cfg('site_name')) ?></span></a>
    <form class="nav-search" action="<?= e(url('shop.php')) ?>" method="get" role="search">
      <?= icon('search') ?><input type="search" name="q" placeholder="Search TVs, fridges, laptops..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search products" maxlength="80">
    </form>
    <div class="topnav-actions">
      <a class="topnav-icon" href="<?= e(url('track.php')) ?>" title="Track an order"><?= icon('truck') ?><span class="sr-only">Track an order</span></a>
      <?php if ($u): ?>
        <a class="topnav-icon" href="<?= e(url($u['role'] === 'customer' ? 'account.php' : 'admin/index.php')) ?>" title="My account"><?= icon('user') ?><span class="sr-only">My account</span></a>
      <?php else: ?>
        <a class="topnav-pill" href="<?= e(url('login.php')) ?>"><?= icon('user') ?><span>Sign in</span></a>
      <?php endif; ?>
      <a class="topnav-cart" href="<?= e(url('cart.php')) ?>"><?= icon('cart') ?><span>Cart</span><?php if ($cartN): ?><span class="count" aria-label="<?= (int)$cartN ?> items"><?= (int)$cartN ?></span><?php endif; ?></a>
    </div>
  </div>
</header>
<?= flash_render() ?>
<main id="main" class="container main">
<?php
}
function page_footer() {
    ?></main>
<footer class="site-footer">
  <div class="container foot">
    <div>
      <div class="brand brand-foot"><?= logo_svg(32) ?><span><?= e(cfg('site_name')) ?><small style="color:#9EC3B3">Online store &middot; Juba</small></span></div>
      <p>Genuine electronics, home appliances and computing equipment from <?= e(cfg('business_name')) ?>, with compatible accessories verified by our team before you order.</p>
      <div class="foot-badges"><span>Genuine products</span><span>Verified compatibility</span><span>Warranty shown upfront</span></div>
    </div>
    <div><h4>Shop</h4><a href="<?= e(url('shop.php')) ?>">All products</a><a href="<?= e(url('compare.php')) ?>">Compare products</a><a href="<?= e(url('cart.php')) ?>">Your cart</a><a href="<?= e(url('track.php')) ?>">Track an order</a></div>
    <div><h4>Company</h4><a href="<?= e(url('about.php')) ?>">About us</a><a href="<?= e(url('lg-products.php')) ?>">LG products</a><a href="<?= e(url('service.php')) ?>">Service center</a><a href="<?= e(url('journal.php')) ?>">Blog &amp; gallery</a><a href="<?= e(url('account.php')) ?>">My account</a></div>
    <div><h4>Contact</h4>
      <a href="tel:<?= e(preg_replace('/\s+/', '', cfg('contact.phone'))) ?>"><?= icon('phone') ?> <?= e(cfg('contact.phone')) ?></a>
      <a href="mailto:<?= e(cfg('contact.email')) ?>"><?= icon('mail') ?> <?= e(cfg('contact.email')) ?></a>
      <a href="<?= e(url('contact.php')) ?>">Send an enquiry</a>
      <span><?= icon('pin') ?> <?= e(cfg('contact.address')) ?></span>
      <span><?= icon('truck') ?> Delivery or in-store collection</span>
    </div>
  </div>
  <div class="container legal">
    <span>&copy; <?= date('Y') ?> <?= e(cfg('business_name')) ?>. All rights reserved.</span>
    <span><?= e(cfg('site_name')) ?> &middot; Secure checkout &middot; <?= e(cfg('currency')) ?></span>
  </div>
</footer>
</body></html>
<?php
}
function product_card(array $p) {
    $out = $p['stock'] < 1;
    $rt = all_ratings()[(int)$p['id']] ?? null;
    ?><article class="card product">
  <a class="thumb" href="<?= e(url('product.php?s=' . rawurlencode($p['slug']))) ?>"><img loading="lazy" src="<?= e(product_img($p['image'])) ?>" alt="<?= e($p['name']) ?>" width="400" height="300"></a>
  <div class="card-body">
    <?php if (!empty($p['brand_name'])): ?><span class="eyebrow"><?= e($p['brand_name']) ?></span><?php endif; ?>
    <h3><a href="<?= e(url('product.php?s=' . rawurlencode($p['slug']))) ?>"><?= e($p['name']) ?></a></h3>
    <?php if ($rt): ?><div><?= stars_html($rt['avg'], $rt['n']) ?></div><?php endif; ?>
    <div class="price-row"><strong class="price"><?= e(money($p['price_cents'])) ?></strong>
      <?= $out ? badge('Out of stock', 'bad') : ($p['stock'] <= 5 ? badge('Only ' . (int)$p['stock'] . ' left', 'warn') : badge('In stock', 'ok')) ?></div>
    <div class="card-actions">
      <?php if (!$out): ?>
      <form method="post" action="<?= e(url('cart.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="back" value="<?= e(basename($_SERVER['SCRIPT_NAME']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')) ?>"><button class="btn btn-primary btn-sm" type="submit">Add to cart</button></form>
      <?php endif; ?>
      <form method="post" action="<?= e(url('compare.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-ghost btn-sm" type="submit" title="Add to compare"><?= icon('compare') ?> Compare</button></form>
    </div>
  </div>
</article>
<?php
}
function pager($pg, $qs = []) {
    if ($pg['pages'] <= 1) return;
    echo '<nav class="pager" aria-label="Pages">';
    for ($i = 1; $i <= $pg['pages']; $i++) {
        $q = http_build_query($qs + ['page' => $i]);
        echo '<a class="' . ($i === $pg['page'] ? 'on' : '') . '" href="?' . e($q) . '">' . $i . '</a>';
    }
    echo '</nav>';
}

function admin_header($title, $active = '') {
    header('Cache-Control: no-store, private');
    $u = current_user();
    header('Content-Type: text/html; charset=utf-8');
    $items = [['dash', 'Dashboard', 'admin/index.php'], ['orders', 'Orders', 'admin/orders.php'], ['products', 'Products', 'admin/products.php'],
              ['reviews', 'Reviews', 'admin/reviews.php'], ['tax', 'Categories & brands', 'admin/taxonomy.php']];
    if ($u['role'] === 'admin') { $items[] = ['discounts', 'Discount codes', 'admin/discounts.php']; $items[] = ['notes', 'Notifications', 'admin/notifications.php']; $items[] = ['users', 'Users & staff', 'admin/users.php']; $items[] = ['audit', 'Audit log', 'admin/audit.php']; }
    $pendingReviews = (int)db_val("SELECT COUNT(*) FROM reviews WHERE status='pending'");
    ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Admin</title>
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>"><link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>"><link rel="stylesheet" href="<?= e(asset('css/extras.css')) ?>"><script src="<?= e(asset('js/app.js')) ?>" defer></script></head>
<body class="admin">
<aside class="sidebar" id="sidebar">
  <a class="brand brand-side" href="<?= e(url('admin/index.php')) ?>"><?= logo_svg(34) ?><span><?= e(cfg('site_name')) ?><small>Admin workspace</small></span></a>
  <nav><?php foreach ($items as $i): ?><a class="<?= $active === $i[0] ? 'active' : '' ?>" href="<?= e(url($i[2])) ?>"><?= e($i[1]) ?><?php if ($i[0] === 'reviews' && $pendingReviews): ?> <span class="count"><?= $pendingReviews ?></span><?php endif; ?></a><?php endforeach; ?></nav>
  <div class="side-foot"><a href="<?= e(url('index.php')) ?>">View storefront</a>
    <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Sign out</button></form>
    <small><?= e($u['name']) ?> (<?= e($u['role']) ?>)</small></div>
</aside>
<div class="admin-main">
  <div class="admin-top"><button class="nav-toggle" type="button" data-side-toggle aria-label="Menu"><?= icon('menu') ?></button><h1><?= e($title) ?></h1></div>
  <div class="admin-body"><?php if (!empty($_SESSION['mfa_waived'])): ?><div class="flash flash-info" role="note"><b>Development mode:</b> you signed in without two-step verification. Set <code>dev_skip_staff_mfa</code> to <code>false</code> in <code>app/config.php</code> to require it again.</div><?php endif; ?><?= flash_render() ?>
<?php
}
function admin_footer() { ?></div></div></body></html><?php }
