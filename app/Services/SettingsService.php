<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pengaturan global:
 *  - tabel `settings` (dulu getSettings() di config/database.php)
 *  - tabel `admin_settings` (key → value teks/JSON) yang dipakai site lock, free shipping,
 *    announcement, dan password admin. Tabelnya dijamin ada oleh migrasi, jadi
 *    "CREATE TABLE IF NOT EXISTS admin_settings" versi lama tidak diperlukan lagi.
 */
final readonly class SettingsService
{
    /**
     * Baris pertama tabel settings. Default kalau kosong / query gagal.
     * (dulu getSettings())
     */
    public function getSettings(): array
    {
        $defaults = [
            'brand_name' => 'BRAND',
            'meta_title' => 'Lookbook',
            'meta_description' => '',
        ];
        try {
            $row = DB::table('settings')->first();

            return $row ? (array) $row : $defaults;
        } catch (Throwable $e) {
            return $defaults;
        }
    }

    /** Nilai mentah admin_settings.setting_value, atau null kalau belum ada / gagal. */
    public function adminValue(string $key): ?string
    {
        try {
            return $this->adminValueOrFail($key);
        } catch (Throwable $e) {
            Log::error('[settings] read '.$key.' failed: '.$e->getMessage());

            return null;
        }
    }

    /** Seperti adminValue(), tapi query gagal tetap dilempar supaya bisa dibedakan dari "belum ada". */
    public function adminValueOrFail(string $key): ?string
    {
        $value = DB::table('admin_settings')->where('setting_key', $key)->value('setting_value');

        return $value === null ? null : (string) $value;
    }

    /** admin_settings sebagai JSON → array, atau null. */
    public function adminJson(string $key): ?array
    {
        $saved = json_decode((string) $this->adminValue($key), true);

        return is_array($saved) ? $saved : null;
    }

    /** INSERT … ON DUPLICATE KEY UPDATE setting_value (updated_at diisi MySQL). */
    public function saveAdminValue(string $key, string $value): void
    {
        DB::table('admin_settings')->upsert(
            [['setting_key' => $key, 'setting_value' => $value]],
            ['setting_key'],
            ['setting_value']
        );
    }
}
