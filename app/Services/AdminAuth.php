<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Login admin (password tunggal, sesi + batas percobaan). (dulu admin/_auth.php)
 * Middleware `admin.auth` (App\Http\Middleware\AdminAuthenticate) memakai isLoggedIn().
 *
 * Kunci sesi sama dengan versi lama: admin_ok, admin_last, admin_pw_ver, admin, admin_csrf.
 * Beda dengan versi lama: sesi admin TIDAK lagi memakai cookie terpisah (DDADMINSESS); kunci-kunci
 * di atas ada di sesi Laravel yang sama, dan logout() hanya menghapus kunci admin
 * (keranjang/sesi toko tidak ikut hilang).
 *
 * Password: hash di admin_settings (key 'password_hash') kalau ada, kalau tidak config('passion.admin.password_hash').
 * Batas percobaan login per IP disimpan di Cache (dulu file temp).
 */
final class AdminAuth
{
    public const SESSION_KEYS = ['admin_ok', 'admin_last', 'admin_pw_ver', 'admin', 'admin_csrf'];

    private const PASSWORD_SETTING_KEY = 'password_hash';

    private const PLACEHOLDER_HASH = '__HASH__';

    private const DEFAULT_SESSION_TTL = 28800;

    private const DEFAULT_NEXT = 'dashboard';

    private const SAFE_NEXT_PATTERN = '/^[A-Za-z0-9_\-]+(\.php)?(\?[A-Za-z0-9_=&%.\-]*)?$/';

    private ?string $hash = null;

    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    /** @return array{password_hash: string, session_ttl: int, max_attempts: int, lock_seconds: int} */
    public function config(): array
    {
        return (array) config('passion.admin');
    }

    public function isHttps(): bool
    {
        return request()->isSecure() || request()->header('X-Forwarded-Proto') === 'https';
    }

    /** Hash password yang berlaku: baris di admin_settings kalau ada, kalau tidak hash di config. */
    public function currentHash(bool $refresh = false): string
    {
        if ($this->hash !== null && ! $refresh) {
            return $this->hash;
        }
        $hash = (string) ($this->config()['password_hash'] ?? '');
        $saved = $this->settings->adminValue(self::PASSWORD_SETTING_KEY);
        if ($saved !== null && $saved !== '') {
            $hash = $saved;
        }

        return $this->hash = $hash;
    }

    /** Sidik jari hash saat ini; sesi login yang tidak cocok (password sudah diganti) dianggap kedaluwarsa. */
    public function pwVersion(): string
    {
        return substr(hash('sha256', $this->currentHash()), 0, 24);
    }

    /** Cocokkan password login (dulu inline di admin/login.php; placeholder '__HASH__' selalu ditolak). */
    public function verifyPassword(string $plain): bool
    {
        $hash = $this->currentHash();

        return $hash !== '' && $hash !== self::PLACEHOLDER_HASH && password_verify($plain, $hash);
    }

    /** Simpan password baru (di-hash). Return null kalau sukses, atau pesan error. */
    public function setPassword(string $newPlain): ?string
    {
        try {
            $this->settings->saveAdminValue(self::PASSWORD_SETTING_KEY, password_hash($newPlain, PASSWORD_DEFAULT));
            $this->currentHash(true);

            return null;
        } catch (Throwable $e) {
            Log::error('[admin] set password failed: '.$e->getMessage());

            return 'Could not save the new password. Please try again.';
        }
    }

    /** Token CSRF admin lama (session 'admin_csrf'). Form admin baru cukup pakai @csrf Laravel. */
    public function csrf(): string
    {
        if (empty(session('admin_csrf'))) {
            session(['admin_csrf' => bin2hex(random_bytes(16))]);
        }

        return (string) session('admin_csrf');
    }

    public function isLoggedIn(): bool
    {
        if (empty(session('admin_ok'))) {
            return false;
        }
        $ttl = (int) ($this->config()['session_ttl'] ?? self::DEFAULT_SESSION_TTL);
        $expired = time() - (int) session('admin_last', 0) > $ttl;
        // Password sudah diganti sejak sesi ini login → paksa login ulang
        $stale = ! hash_equals((string) session('admin_pw_ver', ''), $this->pwVersion());
        if ($expired || $stale) {
            $this->logout();

            return false;
        }
        session(['admin_last' => time()]);

        return true;
    }

    public function loginOk(): void
    {
        session()->regenerate(true);
        session([
            'admin_ok' => true,
            'admin_last' => time(),
            'admin_pw_ver' => $this->pwVersion(),
            // approve-payment / reject-payment membaca id admin dari sini (dicatat sebagai verifier)
            'admin' => ['id' => 1, 'via' => 'password'],
        ]);
    }

    public function logout(): void
    {
        session()->forget(self::SESSION_KEYS);
    }

    /* ── batas percobaan login (per IP, disimpan di Cache) ── */

    public function attemptKey(): string
    {
        return 'dd-admin-login-'.md5((string) (request()->server('REMOTE_ADDR') ?? 'x'));
    }

    /** @return array{count: int, locked_until: int} */
    public function attemptState(): array
    {
        $d = Cache::get($this->attemptKey());

        return is_array($d) ? $d + ['count' => 0, 'locked_until' => 0] : ['count' => 0, 'locked_until' => 0];
    }

    /** Sisa detik penguncian (0 = tidak terkunci). */
    public function lockedSeconds(): int
    {
        return max(0, (int) $this->attemptState()['locked_until'] - time());
    }

    public function registerFailure(): void
    {
        $cfg = $this->config();
        $s = $this->attemptState();
        $s['count']++;
        if ($s['count'] >= (int) $cfg['max_attempts']) {
            $s['locked_until'] = time() + (int) $cfg['lock_seconds'];
            $s['count'] = 0;
        }
        Cache::forever($this->attemptKey(), $s);
    }

    public function clearFailures(): void
    {
        Cache::forget($this->attemptKey());
    }

    /**
     * Hanya izinkan redirect ke halaman di folder admin yang sama (cegah open redirect).
     * Menerima "dashboard-orders?status=paid" maupun bentuk lama "dashboard-orders.php?…"; default "dashboard".
     * Hasilnya relatif terhadap /admin/ (mis. redirect(url('admin/' . $next))).
     */
    public function safeNext(?string $next): string
    {
        $next = (string) $next;

        return preg_match(self::SAFE_NEXT_PATTERN, $next) ? $next : self::DEFAULT_NEXT;
    }
}
