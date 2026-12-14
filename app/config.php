<?php
// Live configuration. Contains secrets: never commit or share this file (chmod 600).
return [
    'env'           => 'production',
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
    'dev_skip_staff_mfa' => false,
    // Encrypts staff authenticator secrets. Keep it the same on every server or staff must re-enrol MFA.
    'mfa_encryption_key' => 'db8eb09ed3a7b4e77bedf9e7a230b9f8372e9be14eabef63a06a16fd246bd68f',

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
        // Real email: set driver to 'smtp' and fill in your mail account (e.g. Gmail with an app password:
        // host smtp.gmail.com, port 587, secure tls). 'from' must be an address that account may send as.
        'email' => ['driver' => 'log', 'host' => '', 'port' => 587, 'secure' => 'tls', 'username' => '', 'password' => '',
                    'from' => 'info@afrigeneral.com', 'from_name' => 'AFRIX · AFRI General Trading'],
        'sms'   => ['driver' => 'log', 'username' => '', 'api_key' => '', 'sender_id' => '', 'sandbox' => false, 'default_country_code' => '+211'],
    ],
    'reviews_require_approval' => true,
    'password_reset_minutes'   => 60,

    'contact' => ['phone' => '+211 925 706 610', 'email' => 'info@afrigeneral.com', 'address' => 'LG Building, Juba, South Sudan'],
];
