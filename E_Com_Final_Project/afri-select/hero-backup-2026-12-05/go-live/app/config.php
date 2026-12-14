<?php
// LOCAL TEST config (gitignored). Generated for previewing the redesign.
return [
    'env'           => 'development',
    'site_url'      => 'http://localhost:8081',
    'site_name'     => 'AFRIX',
    'business_name' => 'AFRI General Trading',
    'timezone'      => 'Africa/Juba',
    'currency'      => 'USD',
    'currency_symbol' => '$',
    'session_name'  => 'AFRISESS',
    'setup_key'     => 'local-preview-key-please-change',
    // DEV ONLY: staff without an authenticator can sign in with just a password, from this computer only.
    // Ignored outside development. Set to false to require two-step verification again.
    'dev_skip_staff_mfa' => true,

    // Least-privilege database account: it can only SELECT/INSERT/UPDATE/DELETE rows in afri_select.
    // It cannot create, alter or drop tables, read other databases or manage users (see sql/db_user.sql).
    'db' => ['host' => '127.0.0.1', 'name' => 'afri_select', 'user' => 'afrix_app', 'pass' => '104d06594410597dc03124cc112d13edd124', 'charset' => 'utf8mb4'],

    'delivery_fee_cents'      => 500,
    'free_delivery_over_cents'=> 100000,
    'collection_address'      => 'LG Building, Juba, South Sudan',
    'allow_cash_on_delivery'  => true,

    'payment_mode' => 'paystack',
    'paystack'     => ['secret_key' => 'sk_test_ed62106d9ad0c7162e2a2b6c1cb626910986e52c', 'public_key' => 'pk_test_f1b25ab31d92901cc95c66e9d44d126c1018a1f4',
        // This Paystack account only accepts GHS. Prices stay in USD; Paystack is charged the GHS equivalent at this rate.
        'charge_currency' => 'GHS', 'usd_to_charge_rate' => 12.00], // TEST keys - replace with live keys before going live

    'notify' => [
        'email' => ['driver' => 'log', 'from' => 'no-reply@example.com', 'from_name' => 'AFRIX'],
        'sms'   => ['driver' => 'log', 'username' => '', 'api_key' => '', 'sender_id' => '', 'sandbox' => true, 'default_country_code' => '+211'],
    ],
    'reviews_require_approval' => true,
    'password_reset_minutes'   => 60,

    'contact' => ['phone' => '+211 925 706 610', 'email' => 'info@afrigeneral.com', 'address' => 'LG Building, Juba, South Sudan'],
];
