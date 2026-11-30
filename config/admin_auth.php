<?php
/**
 * Konfigurasi login admin (password tunggal).
 *
 * Password admin disimpan di database (admin_settings.password_hash). Kalau belum ada, halaman
 * admin/login menampilkan form "Create password". Ganti password lewat Dashboard -> Change password.
 * password_hash di bawah tidak dipakai lagi (dulu fallback dari config/secrets.php).
 */
require_once __DIR__ . '/env.php';

return [
    'password_hash' => ddSecret('ADMIN_PASSWORD_HASH'),
    'session_ttl'   => 8 * 3600,  // login otomatis kedaluwarsa setelah 8 jam
    'max_attempts'  => 0,         // kunci login dimatikan (tidak dipakai lagi)
    'lock_seconds'  => 0,
];
