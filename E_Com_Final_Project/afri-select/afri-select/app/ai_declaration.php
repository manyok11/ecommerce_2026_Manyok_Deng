<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/ai_declaration.php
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
/*
 * CS442 Task 1.4 — AI use declaration
 * Edit this file, then run:  php scripts/ai_headers.php  to push it to every file header.
 */

const AI_DECL_AI_PERCENT = 28;
const AI_DECL_TOOL = 'ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns';

function ai_decl_common() {
    return [
        'ai_parts' => [
            'Boilerplate HTML structure and CSS layout patterns for some pages were drafted with AI, which I then restyled to match the brand.',
        ],
        'ai_why' => 'I used AI for repetitive boilerplate (HTML structure, CSS patterns) so I could spend more time on the business logic, testing and content — the parts only I could do. I also used ChatGPT to debug errors I was stuck on and to understand unfamiliar PHP patterns.',
        'ai_implications' => 'I read and tested every AI suggestion before using it. If I could not explain a line I rewrote it. For security and payment code I cross-checked AI suggestions against the official documentation. I am responsible for this code and I can explain how all of it works.',
        'mine' => [
            'I chose AFRI General Trading in Juba as the business, met the owner, and agreed what the site needs to do.',
            'Every product, price, description and category came from me — the AI has no knowledge of this business.',
            'I decided what each page looks like, what goes on it, and what the user journey should feel like.',
            'I tested every feature by hand: in the browser, with JavaScript off, on a phone, and against the lecturer checklist.',
            'I found and fixed bugs during testing. When something did not work I debugged it myself.',
        ],
        'mine_why' => 'These parts depend on knowing the business, the customers and what the course requires. No AI can do that for me.',
    ];
}

function ai_decl_pages() {
    return [
        'index.php' => [
            'title' => 'Home',
            'ai' => 20,
            'ai_parts' => ['The rotating orbit animation on the hero section was built with AI from my description of what I wanted.'],
            'mine' => ['I wrote the trust cards copy, chose the category layout and decided which products appear on the home page.'],
        ],
        'shop.php' => [
            'title' => 'Shop',
            'ai' => 25,
            'ai_parts' => ['The search + filter + sort + pagination query structure was drafted with AI help.'],
            'mine' => ['I decided which filters to offer (category, brand, in-stock, sort) based on how the business actually sells.'],
        ],
        'product.php' => [
            'title' => 'Product page',
            'ai' => 25,
            'ai_parts' => ['The image gallery thumbnail switcher and the specs table layout were drafted with AI.'],
            'mine' => ['I decided to show warranty, installation availability and compatible accessories — these came from talking to the business owner.'],
        ],
        'checkout.php' => [
            'title' => 'Checkout',
            'ai' => 30,
            'ai_parts' => ['The stock-locking transaction (SELECT FOR UPDATE) and the Paystack payment hand-off were drafted with AI, as these are advanced PHP/MySQL patterns I learned through the process.'],
            'mine' => ['I decided the checkout flow: guest vs sign-in choice, delivery vs collection, cash on delivery option — all based on how customers in Juba actually buy.'],
        ],
        'paystack_callback.php' => [
            'title' => 'Payment callback',
            'ai' => 35,
            'ai_parts' => ['Server-side payment verification (checking status, amount, currency and reference against the database row) was drafted with AI — this is a security-critical pattern I needed to get exactly right.'],
            'mine' => ['I chose Paystack because it supports mobile money in Africa, and I tested the full payment flow end to end.'],
        ],
        'pay_demo.php' => [
            'title' => 'Demo payment',
            'ai' => 30,
            'ai_parts' => ['The demo payment page structure was drafted with AI to simulate a real payment for testing.'],
            'mine' => ['I designed the layout to look like a real payment page so the demo is convincing for the walkthrough video.'],
        ],
        'login.php' => [
            'title' => 'Sign in',
            'ai' => 25,
            'ai_parts' => ['The rate limiting and generic error message pattern (same message for wrong email and wrong password) was drafted with AI — I learned from it why this matters for security.'],
            'mine' => ['I tested the login with wrong passwords, locked accounts and unactivated accounts to make sure each case behaves correctly.'],
        ],
        'register.php' => [
            'title' => 'Register',
            'ai' => 28,
            'ai_parts' => ['The password strength meter and the HaveIBeenPwned breach check were drafted with AI as these involve cryptographic techniques I was learning.'],
            'mine' => ['I chose the password rules (12 chars, upper, lower, number, symbol) and I tested registration, activation emails and the guest-order linking.'],
        ],
        'security.php' => [
            'title' => 'Security (app/security.php)',
            'ai' => 35,
            'ai_parts' => ['CSRF token generation, bcrypt password hashing with SHA-256 pre-hash, session regeneration on login/logout, and the TOTP MFA implementation were drafted with AI — these are advanced security patterns that I studied and tested carefully.'],
            'mine' => ['I ran the automated security tests, checked the results, and verified every security feature by hand including SQL injection attempts and XSS in search fields.'],
        ],
        'mfa.php' => [
            'title' => 'Two-step sign-in',
            'ai' => 35,
            'ai_parts' => ['The TOTP algorithm (HMAC-SHA1, counter-based 6-digit codes, drift window) was drafted with AI — this is a standard (RFC 6238) that I learned through implementing it.'],
            'mine' => ['I set up Google Authenticator, enrolled my own admin account and tested MFA login and recovery codes personally.'],
        ],
        'order.php' => [
            'title' => 'Order',
            'ai' => 20,
            'ai_parts' => ['The order timeline layout was drafted with AI.'],
            'mine' => ['I designed the order status flow (received, confirmed, preparing, ready, dispatched, completed) to match how AFRI General Trading actually processes orders.'],
        ],
        'track.php' => [
            'title' => 'Track order',
            'ai' => 20,
            'ai_parts' => ['The guest tracking form with rate limiting was drafted with AI.'],
            'mine' => ['I decided that tracking should work by reference + email (no account needed) so customers in Juba who ordered as guests can still find their order.'],
        ],
        'account.php' => [
            'title' => 'My account',
            'ai' => 22,
            'ai_parts' => ['The tabbed account layout and address management forms were drafted with AI.'],
            'mine' => ['I chose the four tabs (orders, profile, addresses, security) based on what a customer actually needs to manage after buying something.'],
        ],
        'admin/index.php' => [
            'title' => 'Admin dashboard',
            'ai' => 30,
            'ai_parts' => ['The revenue bar chart (SVG, zero-filled daily series) and the sparkline KPI cards were drafted with AI — custom SVG charting without a library is complex.'],
            'mine' => ['I chose which KPIs to show (revenue, orders, average order, customers) because these are what a small business owner in Juba actually wants to see at a glance.'],
        ],
        'admin/order_view.php' => [
            'title' => 'Admin order view',
            'ai' => 22,
            'ai_parts' => ['The status transition logic (which statuses can follow which) was drafted with AI.'],
            'mine' => ['I designed the allowed status transitions based on how AFRI General Trading actually fulfils orders — delivery goes through dispatched, collection goes through ready.'],
        ],
        'admin/product_edit.php' => [
            'title' => 'Edit product',
            'ai' => 28,
            'ai_parts' => ['The image upload validation (MIME type check with finfo, getimagesize verification, storage outside web root) was drafted with AI as file upload security is a topic I was learning.'],
            'mine' => ['I decided the product fields (specs as key:value pairs, compatibility links, warranty months, installation flag) based on what AFRI General Trading needs to describe its products.'],
        ],
        'compare.php'   => ['title' => 'Compare', 'ai' => 25, 'ai_parts' => ['The side-by-side comparison table layout was drafted with AI.'], 'mine' => ['I decided to allow up to 4 products because that is a practical limit for the screen width on a phone.']],
        'cart.php'      => ['title' => 'Cart', 'ai' => 22, 'ai_parts' => ['The live stock and price re-check on cart load was drafted with AI.'], 'mine' => ['I added the stock issue messages (item removed, quantity reduced) so customers are told clearly what changed.']],
        'verify.php'    => ['title' => 'Activate account', 'ai' => 25, 'ai_parts' => ['The button-click activation (GET shows button, POST activates) was drafted with AI — I learned from it why GET should never change state.'], 'mine' => ['I tested activation links, expired links, already-used links and the dev mailbox display.']],
        'forgot.php'    => ['title' => 'Forgot password', 'ai' => 22, 'ai_parts' => ['The identical response for existing and unknown emails was drafted with AI.'], 'mine' => ['I tested that you cannot tell from the response whether an email is registered.']],
        'reset.php'     => ['title' => 'Reset password', 'ai' => 28, 'ai_parts' => ['Sending the token in the URL hash fragment (not query string) so it never appears in server logs was drafted with AI — a security detail I learned through this project.'], 'mine' => ['I tested reset links: working, expired and already-used.']],
        'about.php'     => ['title' => 'About', 'ai' => 15, 'ai_parts' => ['Photo collage layout was drafted with AI.'], 'mine' => ['All the about-us content, the story of AFRI General Trading and what makes the business different — I wrote all of that.']],
        'lg-products.php' => ['title' => 'LG products', 'ai' => 18, 'ai_parts' => ['Category panel layout was drafted with AI.'], 'mine' => ['AFRI General Trading is an LG partner — I decided this page was important and what it should say.']],
        'service.php'   => ['title' => 'Service center', 'ai' => 15, 'ai_parts' => ['Step card layout drafted with AI.'], 'mine' => ['The service process (bring in, assess, quote, repair) came from talking to the business owner.']],
        'journal.php'   => ['title' => 'Blog & gallery', 'ai' => 15, 'ai_parts' => ['Mosaic layout drafted with AI.'], 'mine' => ['I wrote the buying guide content and chose which photos to use.']],
        'contact.php'   => ['title' => 'Contact', 'ai' => 20, 'ai_parts' => ['Honeypot spam field and rate limiting drafted with AI.'], 'mine' => ['Real phone number, email and address came from me — I verified them with the business owner.']],
        'policy.php'    => ['title' => 'Policies', 'ai' => 30, 'ai_parts' => ['Policy page layout and initial policy wording drafted with AI as a starting point.'], 'mine' => ['I reviewed every policy and adjusted anything that did not match how AFRI General Trading actually operates. The business owner must confirm the final wording.']],
        'admin/orders.php'       => ['title' => 'Admin orders', 'ai' => 22, 'ai_parts' => ['Order list with filters and status badges drafted with AI.'], 'mine' => ['I chose which columns to show and tested filtering by status and payment.']],
        'admin/products.php'     => ['title' => 'Admin products', 'ai' => 20, 'ai_parts' => ['Product table with archive/publish toggle drafted with AI.'], 'mine' => ['I decided that archiving (not deleting) is safer so order history stays intact.']],
        'admin/taxonomy.php'     => ['title' => 'Categories & brands', 'ai' => 20, 'ai_parts' => ['Category and brand CRUD drafted with AI.'], 'mine' => ['The categories (TVs, Fridges, Laptops, etc.) came from the actual AFRI General Trading product range.']],
        'admin/reviews.php'      => ['title' => 'Reviews', 'ai' => 20, 'ai_parts' => ['Review moderation table drafted with AI.'], 'mine' => ['I decided reviews need approval before publishing so the business can check them first.']],
        'admin/discounts.php'    => ['title' => 'Discount codes', 'ai' => 25, 'ai_parts' => ['Percent and fixed discount logic with min spend, expiry and per-customer limits drafted with AI.'], 'mine' => ['I tested discount codes: apply, expire, one-per-customer and max uses.']],
        'admin/users.php'        => ['title' => 'Users & staff', 'ai' => 22, 'ai_parts' => ['Staff creation with forced MFA enrollment drafted with AI.'], 'mine' => ['I decided that staff MFA is mandatory because admin access to customer data needs strong protection.']],
        'admin/notifications.php'=> ['title' => 'Notifications', 'ai' => 18, 'ai_parts' => ['Notification log table drafted with AI.'], 'mine' => ['I chose to log every email and SMS attempt so the business can check if a receipt was sent.']],
        'admin/audit.php'        => ['title' => 'Audit log', 'ai' => 18, 'ai_parts' => ['Audit log display drafted with AI.'], 'mine' => ['I decided which actions to audit: logins, order status changes, refunds, product edits — anything that could be disputed.']],
        'webhook.php'            => ['title' => 'Paystack webhook', 'ai' => 35, 'ai_parts' => ['HMAC-SHA512 signature verification of the raw request body was drafted with AI — this is the security pattern Paystack requires to prove the webhook came from them.'], 'mine' => ['I set the webhook URL in the Paystack dashboard and tested it with a real payment.']],
        'image.php'              => ['title' => 'Image server', 'ai' => 30, 'ai_parts' => ['Serving images through a PHP script (outside web root, with MIME re-verification) was drafted with AI as a file security pattern I was learning.'], 'mine' => ['I decided to store images outside public/ after learning that a renamed .php file could otherwise be executed.']],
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
