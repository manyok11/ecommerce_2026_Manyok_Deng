<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/config.sample.php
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
// Copy this file to app/config.php and fill in the values. NEVER share or commit config.php.
return [
    'env'           => getenv('APP_ENV') ?: 'production', // use 'development' only on your own computer
    // Exact URL of the "public" folder, no trailing slash.
    //   Local test (php -S localhost:8000 -t public):  'http://localhost:8000'
    //   School server example:                          'https://169.239.251.102:442/~your.username/ecomlabs/afri-select/public'
    'site_url'      => getenv('SITE_URL') ?: 'https://your-domain.example',
    'site_name'     => 'AFRIX',
    'business_name' => 'AFRI General Trading',
    'timezone'      => 'Africa/Juba',
    'currency'      => 'USD',   // display currency — confirm with the business owner (SSP or USD)
    'currency_symbol' => '$',
    'session_name'  => 'AFRIXSESS',
    'setup_key'     => getenv('APP_SETUP_KEY') ?: '', // one-time key; clear after first administrator is created
    'dev_skip_staff_mfa' => false, // DEV ONLY: true lets staff skip two-step verification on localhost; ignored in production
    // 64 hex characters (php -r "echo bin2hex(random_bytes(32));"). Encrypts staff MFA secrets; keep it unchanged once staff enrol.
    'mfa_encryption_key' => getenv('MFA_ENCRYPTION_KEY') ?: '',

    'db' => [
        'host' => getenv('DATABASE_HOST') ?: 'localhost',
        'name' => getenv('DATABASE_NAME') ?: 'your_db',
        'user' => getenv('DATABASE_USER') ?: 'your_user',
        'pass' => getenv('DATABASE_PASSWORD') ?: '',
        'charset' => 'utf8mb4',
    ],

    // Shipping and collection (all money values are in minor units: 500 = 5.00)
    'delivery_fee_cents'      => 500,
    'free_delivery_over_cents'=> 100000,
    'collection_address'      => 'LG Building, Juba, South Sudan',
    'allow_cash_on_delivery'  => true,

    // Payments: 'paystack' (live) or 'demo' (development only)
    'payment_mode' => getenv('PAYMENT_MODE') ?: 'paystack',
    'paystack'     => ['secret_key' => getenv('PAYSTACK_SECRET_KEY') ?: '', 'public_key' => getenv('PAYSTACK_PUBLIC_KEY') ?: '',
                       'charge_currency' => 'GHS', 'usd_to_charge_rate' => 12.00,     // currency your Paystack account settles in, and the USD rate
                       'channels' => ['card', 'mobile_money']],

    // Receipts and notifications. 'log' records messages in storage/notifications.log.php and admin > Notifications (nothing is sent).
    // 'smtp' sends through a mail account (recommended). 'mail' uses PHP mail(). SMS drivers: 'log' or 'africastalking'.
    'notify' => [
        'email' => ['driver' => getenv('EMAIL_DRIVER') ?: 'smtp', 'host' => getenv('SMTP_HOST') ?: '', 'port' => (int)(getenv('SMTP_PORT') ?: 587), 'secure' => 'tls',
                    'username' => getenv('SMTP_USERNAME') ?: '', 'password' => getenv('SMTP_PASSWORD') ?: '',
                    'from' => getenv('EMAIL_FROM') ?: 'info@afrigeneral.com', 'from_name' => 'AFRIX · AFRI General Trading'],
        'sms'   => ['driver' => getenv('SMS_DRIVER') ?: 'log', 'username' => getenv('SMS_USERNAME') ?: '', 'api_key' => getenv('SMS_API_KEY') ?: '', 'sender_id' => getenv('SMS_SENDER_ID') ?: '', 'sandbox' => false, 'default_country_code' => '+211'],
    ],
    'reviews_require_approval' => true,          // true = staff must approve each review before it is public
    'password_reset_minutes'   => 60,

    'contact' => ['phone' => '+211 925 706 610', 'email' => 'info@afrigeneral.com', 'address' => 'LG Building, Juba, South Sudan'],
];
