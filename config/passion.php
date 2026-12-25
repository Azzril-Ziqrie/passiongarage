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
    'store_email' => 'info@passion-garage.id',
    'site_url' => env('SITE_BASE_URL', 'https://passion-garage.id'),

    'admin' => [
        // Password admin disimpan di database (admin_settings.password_hash). Kalau belum ada,
        // /admin/login menampilkan form "Create password". Ganti lewat Dashboard -> Change password.
        'session_ttl'   => 8 * 3600,  // login otomatis kedaluwarsa setelah 8 jam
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
        // Hari dari order sampai tanggal pengiriman yang dijanjikan (dikirim ke Kasera untuk nominal di atas Rp1 juta).
        'delivery_days'  => (int) env('KASERA_DELIVERY_DAYS', 3),
    ],

    'rajaongkir' => [
        'base_url'            => 'https://rajaongkir.komerce.id/api/v1',
        'api_key'             => env('RAJAONGKIR_API_KEY', ''),
        // ID lokasi asal domestik dari pencarian destinasi RajaOngkir.
        'origin_city_id'      => (int) env('RAJAONGKIR_ORIGIN_ID', 4816),
        // ID asal untuk ongkir internasional; ganti kalau RajaOngkir meminta ID yang berbeda dari domestik.
        'intl_origin_id'      => (int) env('RAJAONGKIR_INTL_ORIGIN_ID', 4816),
        'default_weight_gram' => 1000,
    ],

    // Kurs cadangan kalau API kurs belum ada / gagal (dulu USD_RATE_FROM_IDR): 1 USD = 16.000 IDR
    'usd_rate_from_idr' => (float) env('USD_RATE_FROM_IDR', 16000),

    'exchangerate_api_key' => env('EXCHANGERATE_API_KEY', ''),

    // SMTP untuk invoice/konfirmasi pesanan (dulu includes/email_helpers.php)
    'smtp' => [
        'host'       => env('SMTP_HOST', 'smtp.hostinger.com'),
        'port'       => (int) env('SMTP_PORT', 465), // 465 = SSL, 587 = STARTTLS
        'username'   => env('SMTP_USERNAME', 'info@passion-garage.id'),
        'password'   => env('SMTP_PASSWORD', ''),
        'from_email' => env('SMTP_FROM_EMAIL', 'info@passion-garage.id'),
    ],

    // SMTP untuk email resi dari admin (dulu admin/send-resi.php); kosong = pakai SMTP_PASSWORD
    'admin_smtp_password' => env('ADMIN_SMTP_PASSWORD', ''),
];
