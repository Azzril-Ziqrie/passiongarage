<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi toko PassionGarage
|--------------------------------------------------------------------------
| Pengganti config/secrets.php + konstanta di config/*.php versi PHP native.
| Semua rahasia dibaca dari .env (nama kunci sama dengan secrets.php lama).
*/

return [

    'brand_name' => 'PassionGarage',
    'store_email' => 'info@passiongarage.co',
    'site_url' => env('SITE_BASE_URL', 'https://passiongarage.co'),

    'admin' => [
        // Hash password admin: php -r 'echo password_hash("PASSWORD_BARU", PASSWORD_DEFAULT), PHP_EOL;'
        'password_hash' => env('ADMIN_PASSWORD_HASH', ''),
        'session_ttl'   => 8 * 3600,  // login otomatis kedaluwarsa setelah 8 jam
        'max_attempts'  => 5,         // salah password berapa kali sebelum dikunci
        'lock_seconds'  => 15 * 60,   // lama penguncian per IP
    ],

    'paypal' => [
        'mode'          => env('PAYPAL_MODE', 'live'), // 'sandbox' untuk testing
        'client_id'     => env('PAYPAL_CLIENT_ID', ''),
        'client_secret' => env('PAYPAL_CLIENT_SECRET', ''),
    ],

    'kasera' => [
        // Sakelar pembayaran Kasera (QRIS, Virtual Account, e-wallet). Mati kecuali KASERA_ENABLED=1.
        'enabled'        => env('KASERA_ENABLED', '') === '1' || env('KASERA_ENABLED') === true,
        'api_base_url'   => 'https://pay.kasera.id/v1',
        'api_key'        => env('KASERA_API_KEY', ''),
        'webhook_secret' => env('KASERA_WEBHOOK_SECRET', ''),
    ],

    'xendit' => [
        'secret_key'         => env('XENDIT_SECRET_KEY', 'xnd_development_GANTI_DENGAN_SECRET_KEY_TEST_ANDA'),
        'webhook_token'      => env('XENDIT_WEBHOOK_TOKEN', 'GANTI_DENGAN_CALLBACK_VERIFICATION_TOKEN'),
        'base_url'           => 'https://api.xendit.co',
        'success_return_url' => env('XENDIT_SUCCESS_URL', 'https://domainanda.com/payment-success.php'),
        'cancel_return_url'  => env('XENDIT_CANCEL_URL', 'https://domainanda.com/payment-cancel.php'),
    ],

    'rajaongkir' => [
        'base_url'            => 'https://rajaongkir.komerce.id/api/v1',
        'api_key'             => env('RAJAONGKIR_API_KEY', ''),
        'origin_city_id'      => 4816,
        'default_weight_gram' => 1000,
    ],

    'exchangerate_api_key' => env('EXCHANGERATE_API_KEY', ''),

    // SMTP untuk invoice/konfirmasi pesanan (dulu includes/email_helpers.php)
    'smtp' => [
        'host'       => env('SMTP_HOST', 'smtp.hostinger.com'),
        'port'       => (int) env('SMTP_PORT', 465), // 465 = SSL, 587 = STARTTLS
        'username'   => env('SMTP_USERNAME', 'info@passiongarage.co'),
        'password'   => env('SMTP_PASSWORD', ''),
        'from_email' => env('SMTP_FROM_EMAIL', 'info@passiongarage.co'),
    ],

    // SMTP untuk email resi dari admin (dulu admin/send-resi.php); kosong = pakai SMTP_PASSWORD
    'admin_smtp_password' => env('ADMIN_SMTP_PASSWORD', ''),
];
