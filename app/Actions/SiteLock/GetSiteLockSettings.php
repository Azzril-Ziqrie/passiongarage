<?php

declare(strict_types=1);

namespace App\Actions\SiteLock;

use App\Services\SettingsService;
use App\Support\SiteLockRules;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Selalu array lengkap: ['enabled' => bool, 'hash' => string, 'message' => string].
 * Database gagal dibaca → pakai pengaturan terakhir yang berhasil dibaca, supaya toko tidak
 * mendadak terkunci. Belum ada salinannya → tetap terkunci.
 * hash kosong = password default. Belum pernah disimpan → terkunci dengan password default.
 * (dulu siteLockSettings())
 */
final readonly class GetSiteLockSettings
{
    public function __construct(
        private SettingsService $settings,
    ) {}

    private const LAST_KNOWN = 'site_lock.last_known';

    /** @return array{enabled: bool, hash: string, message: string} */
    public function handle(): array
    {
        $settings = ['enabled' => true, 'hash' => '', 'message' => SiteLockRules::DEFAULT_MESSAGE];
        // Store "file" sengaja: cache tidak boleh ikut bergantung pada database.
        $cache = Cache::store('file');
        try {
            $saved = json_decode((string) $this->settings->adminValueOrFail(SiteLockRules::KEY), true);
        } catch (Throwable $e) {
            Log::error('[settings] read '.SiteLockRules::KEY.' failed: '.$e->getMessage());

            return $cache->get(self::LAST_KNOWN, $settings);
        }
        if (is_array($saved)) {
            $settings['enabled'] = ! empty($saved['enabled']);
            $settings['hash'] = (string) ($saved['hash'] ?? '');
            $settings['message'] = (string) ($saved['message'] ?? SiteLockRules::DEFAULT_MESSAGE);
        }

        if ($cache->get(self::LAST_KNOWN) !== $settings) {
            $cache->forever(self::LAST_KNOWN, $settings);
        }

        return $settings;
    }
}
