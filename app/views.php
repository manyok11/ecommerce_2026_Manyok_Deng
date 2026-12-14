<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/views.php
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
function logo_svg($size = 38) {
    return '<svg class="logo-mark" width="' . (int)$size . '" height="' . (int)$size . '" viewBox="0 0 48 48" aria-hidden="true">'
        . '<rect width="48" height="48" rx="13" fill="#123C32"/>'
        . '<circle cx="19" cy="24" r="9" fill="none" stroke="#FFFFFF" stroke-width="4"/>'
        . '<circle cx="29" cy="24" r="9" fill="none" stroke="#F2C66D" stroke-width="4"/></svg>';
}
// Icons: own line set; truck, tools, compare, users, wind (air vent), award, wallet, hotel and fridge follow Lucide (ISC licence, lucide.dev).
function icon($name) {
    $p = [
        'cart' => '<circle cx="9" cy="20" r="1.6"/><circle cx="18" cy="20" r="1.6"/><path d="M2 3h3l2.4 11.2a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 2-1.5L21 7H6"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'compare' => '<path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/>',
        'truck' => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'box' => '<path d="m3 7 9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'phone' => '<path d="M5 4h3.2l1.6 4-2 1.4a13 13 0 0 0 5.8 5.8l1.4-2 4 1.6V19a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 3 6.2 2 2 0 0 1 5 4z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.5 7.5 8.5 6 8.5-6"/>',
        'pin' => '<path d="M12 21s7-6.3 7-11a7 7 0 1 0-14 0c0 4.7 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/>',
        'home' => '<path d="M4 11l8-6.5 8 6.5"/><path d="M6.5 9.8V20h11V9.8"/><path d="M10.5 20v-5h3v5"/>',
        'hotel' => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4M10 10h4M10 14h4M10 18h4"/>',
        'building' => '<rect x="5" y="3" width="14" height="18" rx="1.6"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'sparkle' => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 15.5l.7 2 2 .7-2 .7-.7 2-.7-2-2-.7 2-.7z"/>',
        'award' => '<path d="m15.48 12.89 1.51 8.53a.5.5 0 0 1-.81.47l-3.58-2.69a1 1 0 0 0-1.2 0l-3.59 2.69a.5.5 0 0 1-.81-.47l1.51-8.53"/><circle cx="12" cy="8" r="6"/>',
        'tools' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94z"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.4 2.5 15.6 0 18M12 3c-2.5 2.4-2.5 15.6 0 18"/>',
        'tv' => '<rect x="3" y="5" width="18" height="12" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'fridge' => '<path d="M5 6a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2Z"/><path d="M5 10h14"/><path d="M15 7v6"/>',
        'wind' => '<path d="M6 12H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 8h12"/><path d="M18.3 17.7a2.5 2.5 0 0 1-3.16 3.83 2.53 2.53 0 0 1-1.14-2V12"/><path d="M6.6 15.6A2 2 0 1 0 10 17v-5"/>',
        'laptop' => '<rect x="4" y="5" width="16" height="10" rx="1.8"/><path d="M2 19h20l-1.4-2.5H3.4z"/>',
        'printer' => '<path d="M7 8V4h10v4"/><rect x="4" y="8" width="16" height="8" rx="2"/><rect x="7" y="14" width="10" height="6"/>',
        'plug' => '<path d="M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0z"/><path d="M12 17v4"/>',
        'alert' => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.4v.1"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.6v.1"/>',
        'grid' => '<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><rect x="13.5" y="13.5" width="7" height="7" rx="2"/>',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
        'tag' => '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="8" cy="8" r="1.4"/>',
        'star' => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
        'layers' => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
        'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>',
        'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3"/>',
        'logout' => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 16l-4-4 4-4M6 12h10"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'pencil' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
        'trend' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'download' => '<path d="M12 4v11M7 10l5 5 5-5"/><path d="M5 20h14"/>',
        'wallet' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'command' => '<path d="M9 6a3 3 0 1 0-3 3h12a3 3 0 1 0-3-3v12a3 3 0 1 0 3-3H6a3 3 0 1 0 3 3z"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}
function cat_icon($name) {
    $map = ['tv' => 'tv', 'fridge' => 'fridge', 'wind' => 'wind', 'laptop' => 'laptop', 'printer' => 'printer', 'plug' => 'plug'];
    return $map[$name] ?? 'box';
}
function cat_image($icon) {
    $map = ['tv' => 'televisions', 'fridge' => 'refrigerators', 'wind' => 'air-conditioners', 'laptop' => 'laptops', 'printer' => 'printers', 'plug' => 'accessories'];
    return isset($map[$icon]) ? asset('img/categories/' . $map[$icon] . '.jpg') : null;
}
function product_img($img) { return $img ? url('image.php?name=' . rawurlencode($img)) : asset('img/placeholder.svg'); }

function page_header($title = '', $active = '', $ogDesc = '', $ogImage = '') {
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
    $navCats = db_all("SELECT c.id, c.name, c.icon, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.status='active') n FROM categories c HAVING n > 0 ORDER BY c.name LIMIT 8");
    $coDesc = ['about' => 'Our story and the AFRIX standard', 'service' => 'Repairs, installation and spare parts', 'journal' => 'News, guides and store gallery', 'contact' => 'Visit, call or send an enquiry'];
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
<meta name="description" content="<?= e($ogDesc ?: cfg('site_name') . ' — genuine electronics and home appliances from ' . cfg('business_name') . ', Juba. Verified compatible accessories, warranty and delivery details shown before checkout.') ?>">
<meta property="og:site_name" content="<?= e(cfg('site_name')) ?>">
<meta property="og:title" content="<?= e($title ? $title . ' | ' . cfg('site_name') : cfg('site_name')) ?>">
<meta property="og:description" content="<?= e($ogDesc ?: 'Genuine electronics and home appliances from ' . cfg('business_name') . ', Juba.') ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= e(abs_url(ltrim(($_SERVER['SCRIPT_NAME'] ?? '/'), '/'))) ?>">
<?php if ($ogImage): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
<link rel="canonical" href="<?= e(abs_url(ltrim(($_SERVER['SCRIPT_NAME'] ?? '/'), '/'))) ?>">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
<link rel="preload" href="<?= e(asset('fonts/inter-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(asset('fonts/fraunces-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/extras.css')) ?>">
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/extras.js')) ?>" defer></script>
<script src="<?= e(asset('js/forms.js')) ?>" defer></script>
<script src="<?= e(asset('js/fx.js')) ?>" defer></script>
</head>
<body class="has-side">
<a class="skip" href="#main">Skip to content</a>
<div class="app-bg" aria-hidden="true"></div>
<aside class="side fx-spot" id="side" aria-label="Site navigation">
  <div class="side-glow" aria-hidden="true"></div>
  <div class="side-head">
    <a class="brand" href="<?= e(url('index.php')) ?>"><span class="side-logo"><?= logo_svg(32) ?></span><span><?= e(cfg('site_name')) ?><small><?= e(cfg('business_name')) ?></small></span></a>
    <button class="side-close" type="button" aria-label="Close menu" data-side-close><?= icon('x') ?></button><a class="side-close noscript-close" href="#main" aria-label="Close menu"><?= icon('x') ?></a>
  </div>
  <nav class="side-nav">
    <span class="side-label">Shop</span>
    <?php foreach ($sideShop as $k => $n): ?>
    <a class="<?= $active === $k ? 'active' : '' ?>" href="<?= e(url($n[1])) ?>"<?= $active === $k ? ' aria-current="page"' : '' ?>><span class="side-ico"><?= icon($n[2]) ?></span><span class="side-text"><?= e($n[0]) ?></span><?php if ($k === 'compare' && $cmpN): ?><em class="side-count"><?= (int)$cmpN ?></em><?php endif; ?></a>
    <?php endforeach; ?>
    <span class="side-label">Company</span>
    <?php foreach ($sideCo as $k => $n): ?>
    <a class="<?= $active === $k ? 'active' : '' ?>" href="<?= e(url($n[1])) ?>"<?= $active === $k ? ' aria-current="page"' : '' ?>><span class="side-ico"><?= icon($n[2]) ?></span><span class="side-text"><?= e($n[0]) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="side-bottom">
    <?php if ($u): $isCust = $u['role'] === 'customer'; ?>
      <div class="side-user">
        <a class="side-user-link" href="<?= e(url($isCust ? 'account.php' : 'admin/index.php')) ?>"><span class="side-avatar" aria-hidden="true"><?= e(admin_initials($u['name'])) ?></span><span class="side-user-meta"><b><?= e(explode(' ', (string)$u['name'])[0]) ?></b><small><?= $isCust ? 'My account' : 'Admin workspace' ?></small></span></a>
        <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="side-icon-btn" type="submit" title="Sign out" aria-label="Sign out"><?= icon('logout') ?></button></form>
      </div>
    <?php else: ?>
      <div class="side-cta"><span class="side-cta-ico" aria-hidden="true"><?= icon('user') ?></span><b>Shopping as a guest</b><span>No account needed to order. Create one to track every order in one place.</span>
        <div class="side-cta-row"><a class="btn btn-gold btn-sm" href="<?= e(url('register.php')) ?>" data-magnetic>Create account</a><a class="btn btn-sm side-signin" href="<?= e(url('login.php')) ?>" data-magnetic>Sign in</a></div></div>
    <?php endif; ?>
    <a class="side-help" href="tel:<?= e(preg_replace('/\s+/', '', cfg('contact.phone'))) ?>"><span class="side-ico"><?= icon('phone') ?></span><span><small>Need help? Call us</small><?= e(cfg('contact.phone')) ?></span></a>
  </div>
</aside>
<div class="side-scrim" data-side-close hidden></div>
<header class="topnav">
  <div class="topnav-in">
    <a class="topnav-menu" href="#side" role="button" aria-label="Open menu" aria-controls="side" aria-expanded="false" data-side-open><?= icon('menu') ?></a>
    <a class="brand topnav-brand" href="<?= e(url('index.php')) ?>"><?= logo_svg(32) ?><span><?= e(cfg('site_name')) ?></span></a>
    <nav class="nav-links" aria-label="Main">
      <div class="nav-dd" data-dd>
        <button class="nav-link<?= in_array($active, ['shop', 'home'], true) ? ' is-active' : '' ?>" type="button" aria-expanded="false" aria-controls="dd-shop" data-dd-btn>Shop <span class="nav-caret" aria-hidden="true"></span></button>
        <div class="nav-panel nav-mega" id="dd-shop">
          <div class="mega-cats">
            <span class="mega-label">Shop by category</span>
            <div class="mega-grid">
            <?php foreach ($navCats as $c): $img = cat_image($c['icon']); ?>
              <a class="mega-cat" href="<?= e(url('shop.php?cat=' . (int)$c['id'])) ?>"><span class="mega-thumb"><?php if ($img): ?><img src="<?= e($img) ?>" alt="" width="48" height="48" loading="lazy"><?php else: ?><?= icon(cat_icon($c['icon'])) ?><?php endif; ?></span><span><b><?= e($c['name']) ?></b><small><?= (int)$c['n'] ?> product<?= (int)$c['n'] === 1 ? '' : 's' ?></small></span></a>
            <?php endforeach; ?>
            </div>
          </div>
          <div class="mega-side">
            <span class="mega-label">Quick links</span>
            <a class="mega-link" href="<?= e(url('shop.php')) ?>"><?= icon('box') ?>All products</a>
            <a class="mega-link" href="<?= e(url('shop.php?instock=1')) ?>"><?= icon('check') ?>In stock now</a>
            <a class="mega-link" href="<?= e(url('lg-products.php')) ?>"><?= icon('tv') ?>LG products</a>
            <a class="mega-link" href="<?= e(url('compare.php')) ?>"><?= icon('compare') ?>Compare products</a>
            <a class="mega-promo" href="<?= e(url('shop.php?q=LG')) ?>"><img src="<?= e(asset('img/categories/hero-kitchen.jpg')) ?>" alt="" width="260" height="140" loading="lazy"><span><small>For the home</small><b>Kitchen &amp; living by LG</b></span></a>
          </div>
        </div>
      </div>
      <a class="nav-link<?= $active === 'lg' ? ' is-active' : '' ?>" href="<?= e(url('lg-products.php')) ?>"<?= $active === 'lg' ? ' aria-current="page"' : '' ?>>LG Products</a>
      <a class="nav-link<?= $active === 'compare' ? ' is-active' : '' ?>" href="<?= e(url('compare.php')) ?>"<?= $active === 'compare' ? ' aria-current="page"' : '' ?>>Compare<?php if ($cmpN): ?> <span class="nav-badge"><?= (int)$cmpN ?></span><?php endif; ?></a>
      <div class="nav-dd" data-dd>
        <button class="nav-link<?= isset($coDesc[$active]) ? ' is-active' : '' ?>" type="button" aria-expanded="false" aria-controls="dd-co" data-dd-btn>Company <span class="nav-caret" aria-hidden="true"></span></button>
        <div class="nav-panel nav-list" id="dd-co">
          <?php foreach ($sideCo as $k => $n): ?>
          <a class="list-item<?= $active === $k ? ' is-active' : '' ?>" href="<?= e(url($n[1])) ?>"><span class="list-ico"><?= icon($n[2]) ?></span><span><b><?= e($n[0]) ?></b><small><?= e($coDesc[$k]) ?></small></span></a>
          <?php endforeach; ?>
        </div>
      </div>
    </nav>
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
    <div><h4>Policies</h4><a href="<?= e(url('policy.php?p=terms')) ?>">Terms &amp; Conditions</a><a href="<?= e(url('policy.php?p=privacy')) ?>">Privacy Policy</a><a href="<?= e(url('policy.php?p=returns')) ?>">Returns &amp; Refunds</a><a href="<?= e(url('policy.php?p=warranty')) ?>">Warranty &amp; Insurance</a></div>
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

function admin_initials($name) {
    $parts = preg_split('~\s+~u', trim((string)$name)) ?: [];
    $i = '';
    foreach (array_slice($parts, 0, 2) as $p) $i .= mb_strtoupper(mb_substr($p, 0, 1));
    return $i !== '' ? $i : 'A';
}
function admin_header($title, $active = '', $subtitle = '') {
    header('Cache-Control: no-store, private');
    $u = current_user();
    header('Content-Type: text/html; charset=utf-8');
    $isAdmin = $u['role'] === 'admin';
    $pendingReviews = (int)db_val("SELECT COUNT(*) FROM reviews WHERE status='pending'");
    $newOrders = (int)db_val("SELECT COUNT(*) FROM orders WHERE order_status='new'");
    $groups = [
        'Overview'  => [['dash', 'Dashboard', 'admin/index.php', 'grid', 0]],
        'Sales'     => array_values(array_filter([['orders', 'Orders', 'admin/orders.php', 'receipt', $newOrders],
                        $isAdmin ? ['discounts', 'Discount codes', 'admin/discounts.php', 'tag', 0] : null])),
        'Catalogue' => [['products', 'Products', 'admin/products.php', 'box', 0], ['tax', 'Categories & brands', 'admin/taxonomy.php', 'layers', 0],
                        ['reviews', 'Reviews', 'admin/reviews.php', 'star', $pendingReviews]],
    ];
    if ($isAdmin) $groups['People & system'] = [['users', 'Users & staff', 'admin/users.php', 'users', 0], ['notes', 'Notifications', 'admin/notifications.php', 'bell', 0], ['audit', 'Audit log', 'admin/audit.php', 'clipboard', 0]];
    ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Admin</title>
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>"><link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>"><link rel="stylesheet" href="<?= e(asset('css/extras.css')) ?>"><link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<script src="<?= e(asset('js/app.js')) ?>" defer></script><script src="<?= e(asset('js/fx.js')) ?>" defer></script><script src="<?= e(asset('js/forms.js')) ?>" defer></script><script src="<?= e(asset('js/admin.js')) ?>" defer></script></head>
<body class="admin ax" data-admin-base="<?= e(url('admin/')) ?>">
<div class="ax-bg" aria-hidden="true"></div>
<aside class="ax-side" id="sidebar" aria-label="Admin navigation">
  <div class="ax-side-glow" aria-hidden="true"></div>
  <div class="ax-brand-row">
    <a class="ax-brand" href="<?= e(url('admin/index.php')) ?>"><span class="ax-logo"><?= logo_svg(30) ?></span><span><b><?= e(cfg('site_name')) ?></b><small>Admin workspace</small></span></a>
    <button class="ax-icon-btn ax-close" type="button" data-side-toggle aria-label="Close menu"><?= icon('x') ?></button>
  </div>
  <button class="ax-search-btn" type="button" data-cmd-open><?= icon('search') ?><span>Search or jump to&hellip;</span><kbd>Ctrl K</kbd></button>
  <nav class="ax-nav">
  <?php foreach ($groups as $label => $items): ?>
    <div class="ax-nav-group"><span class="ax-nav-label"><?= e($label) ?></span>
    <?php foreach ($items as [$key, $name, $path, $ic, $count]): ?>
      <a class="ax-link<?= $active === $key ? ' is-active' : '' ?>" href="<?= e(url($path)) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><span class="ax-link-ico"><?= icon($ic) ?></span><span class="ax-link-text"><?= e($name) ?></span><?php if ($count): ?><span class="ax-count" aria-label="<?= (int)$count ?> waiting"><?= (int)$count ?></span><?php endif; ?></a>
    <?php endforeach; ?></div>
  <?php endforeach; ?>
  </nav>
  <div class="ax-user">
    <span class="ax-avatar" aria-hidden="true"><?= e(admin_initials($u['name'])) ?></span>
    <span class="ax-user-meta"><b><?= e($u['name']) ?></b><small><?= e(ucfirst($u['role'])) ?> &middot; <?= e($u['email']) ?></small></span>
    <span class="ax-user-actions">
      <a class="ax-icon-btn" href="<?= e(url('index.php')) ?>" title="View storefront" aria-label="View storefront"><?= icon('external') ?></a>
      <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="ax-icon-btn" type="submit" title="Sign out" aria-label="Sign out"><?= icon('logout') ?></button></form>
    </span>
  </div>
</aside>
<div class="ax-scrim" data-side-toggle hidden></div>
<div class="admin-main ax-main">
  <header class="ax-top">
    <button class="ax-icon-btn ax-menu" type="button" data-side-toggle aria-label="Open menu" aria-controls="sidebar"><?= icon('menu') ?></button>
    <div class="ax-title"><span class="ax-crumb">Admin <span aria-hidden="true">/</span> <?= e($title) ?></span><h1><?= e($title) ?></h1><?php if ($subtitle !== ''): ?><p><?= e($subtitle) ?></p><?php endif; ?></div>
    <div class="ax-top-actions">
      <button class="ax-pill-btn" type="button" data-cmd-open aria-label="Open quick search"><?= icon('search') ?><span>Quick search</span><kbd>Ctrl K</kbd></button>
      <a class="btn btn-primary btn-sm ax-new" href="<?= e(url('admin/product_edit.php')) ?>" data-magnetic><?= icon('plus') ?> New product</a>
    </div>
  </header>
  <div class="admin-body ax-body"><?php if (!empty($_SESSION['mfa_waived'])): ?><div class="ax-devnote" role="note"><?= icon('shield') ?><span><b>Development mode:</b> signed in without two-step verification. Set <code>dev_skip_staff_mfa</code> to <code>false</code> in <code>app/config.php</code> to require it again.</span></div><?php endif; ?><?= flash_render() ?>
<?php
}
function admin_footer() { ?></div></div>
<div class="cmd" id="cmd" hidden role="dialog" aria-modal="true" aria-label="Quick search">
  <div class="cmd-scrim" data-cmd-close></div>
  <div class="cmd-panel">
    <div class="cmd-input"><?= icon('search') ?><input id="cmd-q" type="text" placeholder="Search orders, products, customers or pages&hellip;" autocomplete="off" spellcheck="false" maxlength="80" aria-controls="cmd-list"><kbd>Esc</kbd></div>
    <ul class="cmd-list" id="cmd-list" role="listbox"></ul>
    <div class="cmd-foot"><span><kbd>&uarr;</kbd><kbd>&darr;</kbd> move</span><span><kbd>Enter</kbd> open</span><span><kbd>Esc</kbd> close</span></div>
  </div>
</div>
</body></html><?php }

// Wraps an input with its label, optional hint, and inline error message linked via aria-describedby.
function form_field($name, $label, $inputHtml, $errors = [], $hint = '', $extraIds = '') {
    $err = $errors[$name] ?? '';
    $ids = trim(($hint !== '' ? "$name-hint " : '') . ($extraIds !== '' ? "$extraIds " : '') . ($err !== '' ? "$name-error" : ''));
    if ($ids !== '') $inputHtml = preg_replace('~^<(input|textarea|select)\b~', '<$1 aria-describedby="' . e($ids) . '"' . ($err !== '' ? ' aria-invalid="true"' : ''), $inputHtml, 1);
    return '<div class="field' . ($err !== '' ? ' has-error' : '') . '"><label for="' . e($name) . '">' . e($label) . '</label>' . $inputHtml
        . ($hint !== '' ? '<div class="hint" id="' . e($name) . '-hint">' . e($hint) . '</div>' : '')
        . ($err !== '' ? '<div class="field-error" id="' . e($name) . '-error" role="alert">' . e($err) . '</div>' : '') . '</div>';
}
// Live password checklist shown under new-password fields (updated by forms.js; rules enforced in PHP).
function password_rules_list() {
    return '<ul class="pw-rules" id="pw-rules" aria-label="Password requirements"><li data-rule="len">At least 12 characters</li><li data-rule="upper">A capital letter (A-Z)</li>'
        . '<li data-rule="lower">A small letter (a-z)</li><li data-rule="num">A number (0-9)</li><li data-rule="sym">A symbol, such as ! @ # $ %</li><li data-rule="edge">No spaces at the start or end</li></ul>';
}
