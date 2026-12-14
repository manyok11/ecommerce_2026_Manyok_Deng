<?php
/*
 * AI use (CS442 Task 1.4): AI-assisted. Written with Claude (Anthropic) under the student's direction;
 * the student chose what to declare, reviewed it and is responsible for the figures and wording below.
 *
 * AI declaration shown at the top of every page (CS442 brief, Task 1.4).
 * EDIT THIS FILE to make the declaration accurate. Everything the bar shows comes from here:
 *   - AI_DECL_AI_PERCENT : your honest estimate of the share of the work generated or assisted by AI.
 *                          The independent share is worked out as 100 minus this, so the two always add up to 100.
 *   - ai_decl_pages()    : per page, which parts AI helped with, why, and what that means;
 *                          and which parts you did yourself and why.
 * A page can override the overall percentage with an 'ai' value of its own.
 */

const AI_DECL_AI_PERCENT = 70;     // <-- set your own honest overall estimate (0-100)
const AI_DECL_TOOL = 'Claude (Anthropic), used as a coding assistant';

// Wording shared by most pages. Page entries below add page-specific detail.
function ai_decl_common() {
    return [
        'ai_parts' => [
            'Page layout, styling and animations (HTML/CSS/JS) were generated with AI from my descriptions and screenshots, then adjusted after my review.',
            'Server-side validation, security checks and database queries were drafted with AI and tested by me.',
        ],
        'ai_why' => 'To deliver a professional, secure result within the project deadline and to learn modern practice (validation, CSRF protection, access control) from worked examples.',
        'ai_implications' => 'AI output can contain mistakes or insecure patterns, so every feature was tested in the browser, with JavaScript disabled, and with automated security tests. I remain responsible for the code and must be able to explain it.',
        'mine' => [
            'Choice of the real business (AFRI General Trading, Juba), its requirements and the agreed functionalities with the owner.',
            'Content, product data, design direction and every change request (what to build, what to fix, how it should look).',
            'Testing against the lecturer\'s checklist, reviewing results and deciding what was acceptable.',
        ],
        'mine_why' => 'These parts depend on knowing the business, its customers and the course requirements, which only I could provide and judge.',
    ];
}

// Per-page detail, keyed by script name (public/... or admin/...).
function ai_decl_pages() {
    return [
        'index.php'        => ['title' => 'Home', 'ai_parts' => ['Hero with the rotating category orbit, trust cards and motion effects.']],
        'shop.php'         => ['title' => 'Shop', 'ai_parts' => ['Search, filters, sorting and pagination queries.']],
        'product.php'      => ['title' => 'Product', 'ai_parts' => ['Image gallery, specifications layout, compatible accessories and review form validation.']],
        'compare.php'      => ['title' => 'Compare', 'ai_parts' => ['Side-by-side comparison table.']],
        'cart.php'         => ['title' => 'Cart', 'ai_parts' => ['Cart with live price and stock checks on the server.']],
        'checkout.php'     => ['title' => 'Checkout', 'ai_parts' => ['Checkout form validation (HTML, JavaScript and PHP), stock locking in a database transaction and the Paystack payment hand-off.']],
        'pay_demo.php'     => ['title' => 'Demo payment', 'ai_parts' => ['Development-only payment simulator.']],
        'paystack_callback.php' => ['title' => 'Payment result', 'ai_parts' => ['Server-side verification of the Paystack payment (status, amount, currency, reference).']],
        'order.php'        => ['title' => 'Order', 'ai_parts' => ['Order timeline and private order link checks.']],
        'track.php'        => ['title' => 'Track order', 'ai_parts' => ['Order lookup by reference and email with rate limiting.']],
        'login.php'        => ['title' => 'Sign in', 'ai_parts' => ['Sign-in with a generic error message, rate limiting and the "account not activated" flow.']],
        'register.php'     => ['title' => 'Register', 'ai_parts' => ['Registration with the modern password policy, strength meter, eye toggle and email activation.']],
        'verify.php'       => ['title' => 'Activate account', 'ai_parts' => ['One-time activation token handling.']],
        'forgot.php'       => ['title' => 'Forgot password', 'ai_parts' => ['Password reset request with a hashed single-use token.']],
        'reset.php'        => ['title' => 'Reset password', 'ai_parts' => ['New password form and token checks.']],
        'mfa.php'          => ['title' => 'Two-step sign-in', 'ai_parts' => ['Authenticator (TOTP) code checks.']],
        'account.php'      => ['title' => 'My account', 'ai_parts' => ['Account dashboard, profile, addresses and password change.']],
        'about.php'        => ['title' => 'About', 'ai_parts' => ['Photo collage layout.']],
        'lg-products.php'  => ['title' => 'LG products', 'ai_parts' => ['LG category panel and live catalogue figures.']],
        'service.php'      => ['title' => 'Service center', 'ai_parts' => ['Help panel and step cards.']],
        'journal.php'      => ['title' => 'Blog & gallery', 'ai_parts' => ['Photo mosaic and buying-guide cards.']],
        'contact.php'      => ['title' => 'Contact', 'ai_parts' => ['Contact form with validation and rate limiting.']],
        'policy.php'       => ['title' => 'Policies', 'ai_parts' => ['Policy page layout. Policy wording was drafted with AI and must be confirmed by the business owner.']],
        'setup.php'        => ['title' => 'Setup', 'ai_parts' => ['One-time administrator setup.']],
        'admin/index.php'  => ['title' => 'Admin dashboard', 'ai_parts' => ['Dashboard statistics, charts and command palette.']],
        'admin/orders.php' => ['title' => 'Admin orders', 'ai_parts' => ['Order list, filters and CSV export.']],
        'admin/order_view.php' => ['title' => 'Admin order', 'ai_parts' => ['Order status changes, refunds and receipts.']],
        'admin/products.php'   => ['title' => 'Admin products', 'ai_parts' => ['Product list and search.']],
        'admin/product_edit.php' => ['title' => 'Edit product', 'ai_parts' => ['Product form, image upload checks and compatibility links.']],
        'admin/taxonomy.php'   => ['title' => 'Categories & brands', 'ai_parts' => ['Category and brand editing.']],
        'admin/reviews.php'    => ['title' => 'Reviews', 'ai_parts' => ['Review moderation.']],
        'admin/discounts.php'  => ['title' => 'Discounts', 'ai_parts' => ['Discount code rules.']],
        'admin/users.php'      => ['title' => 'Users & staff', 'ai_parts' => ['User and staff management with role checks.']],
        'admin/notifications.php' => ['title' => 'Notifications', 'ai_parts' => ['Email/SMS log.']],
        'admin/audit.php'      => ['title' => 'Audit log', 'ai_parts' => ['Audit trail of staff actions.']],
    ];
}

function ai_decl_for_current_page() {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $key = preg_match('~/(admin/)?([A-Za-z0-9_\-]+\.php)$~', $script, $m) ? $m[1] . $m[2] : '';
    $page = ai_decl_pages()[$key] ?? [];
    $common = ai_decl_common();
    $ai = max(0, min(100, (int)($page['ai'] ?? AI_DECL_AI_PERCENT)));
    return [
        'ai' => $ai, 'mine' => 100 - $ai,
        'ai_parts' => array_merge($page['ai_parts'] ?? [], $common['ai_parts']),
        'ai_why' => $page['ai_why'] ?? $common['ai_why'],
        'ai_implications' => $page['ai_implications'] ?? $common['ai_implications'],
        'mine_parts' => array_merge($page['mine'] ?? [], $common['mine']),
        'mine_why' => $page['mine_why'] ?? $common['mine_why'],
    ];
}

// The bar itself. Uses <details> so it opens and closes without JavaScript.
function ai_declaration_bar() {
    $d = ai_decl_for_current_page(); ?>
<details class="ai-decl" id="ai-declaration">
  <summary>
    <span class="ai-decl-tag">AI declaration</span>
    <span class="ai-decl-meter" role="img" aria-label="<?= (int)$d['ai'] ?> percent AI-assisted, <?= (int)$d['mine'] ?> percent independent"><span style="width:<?= (int)$d['ai'] ?>%"></span></span>
    <span class="ai-decl-nums"><b><?= (int)$d['ai'] ?>%</b> AI-assisted &middot; <b><?= (int)$d['mine'] ?>%</b> independent</span>
    <span class="ai-decl-more">Details</span>
  </summary>
  <div class="ai-decl-body">
    <div>
      <h2>Where AI was used on this page</h2>
      <ul><?php foreach ($d['ai_parts'] as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
      <p><b>Why:</b> <?= e($d['ai_why']) ?></p>
      <p><b>Implications:</b> <?= e($d['ai_implications']) ?></p>
    </div>
    <div>
      <h2>My own contribution</h2>
      <ul><?php foreach ($d['mine_parts'] as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
      <p><b>Why I did these myself:</b> <?= e($d['mine_why']) ?></p>
      <p class="ai-decl-tool">Tool: <?= e(AI_DECL_TOOL) ?>.</p>
    </div>
  </div>
</details>
<?php }
