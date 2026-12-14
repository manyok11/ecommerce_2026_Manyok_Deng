<?php
// AI use (CS442 Task 1.4): AI-assisted file. Code generated and/or refined with Claude (Anthropic) under the student's direction; requirements, review and testing by the student. See AI_DECLARATION.md.
// Copy this file to app/config.php and fill in the values. NEVER share or commit config.php.
return [
    'env'           => getenv('APP_ENV') ?: 'development', // Set APP_ENV=production when deployed.
    // Exact URL of the "public" folder, no trailing slash.
    //   Local test (php -S localhost:8000 -t public):  'http://localhost:8000'
    //   School server example:                          'https://169.239.251.102:442/~your.username/ecomlabs/afri-select/public'
    'site_url'      => getenv('SITE_URL') ?: 'http://localhost:8000',
    'site_name'     => 'AFRIX',
    'business_name' => 'AFRI General Trading',   // TODO: confirm registered legal name with the owner
    'timezone'      => 'Africa/Juba',
    'currency'      => 'USD',
    'currency_symbol' => '$',
    'session_name'  => 'AFRIXSESS',
    'setup_key'     => getenv('APP_SETUP_KEY') ?: '', // one-time key; clear after first administrator is created
    'dev_skip_staff_mfa' => false, // DEV ONLY: true lets staff skip two-step verification on localhost; ignored in production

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

    // Payments: 'demo' (development only) or 'paystack'
    'payment_mode' => getenv('PAYMENT_MODE') ?: 'demo',
    'paystack'     => ['secret_key' => getenv('PAYSTACK_SECRET_KEY') ?: '', 'public_key' => getenv('PAYSTACK_PUBLIC_KEY') ?: ''],

    // Receipts and notifications. 'log' records messages in storage/notifications.log.php and admin > Notifications (nothing is sent).
    // 'mail' uses PHP mail() (needs a working mail setup). SMS drivers: 'log' or 'africastalking'.
    'notify' => [
        'email' => ['driver' => getenv('EMAIL_DRIVER') ?: 'log', 'from' => getenv('EMAIL_FROM') ?: 'no-reply@example.com', 'from_name' => 'AFRIX'],
        'sms'   => ['driver' => getenv('SMS_DRIVER') ?: 'log', 'username' => getenv('SMS_USERNAME') ?: '', 'api_key' => getenv('SMS_API_KEY') ?: '', 'sender_id' => getenv('SMS_SENDER_ID') ?: '', 'sandbox' => true, 'default_country_code' => '+211'],
    ],
    'reviews_require_approval' => true,          // true = staff must approve each review before it is public
    'password_reset_minutes'   => 60,

    'contact' => ['phone' => '+211 925 706 610', 'email' => 'info@afrigeneral.com', 'address' => 'LG Building, Juba, South Sudan'],
];
