<?php

declare(strict_types=1);

namespace App\Services;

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
 * Password: hash di admin_settings (key 'password_hash'). Kalau belum ada, /admin/login menampilkan form
 * "Create password" (needsSetup()). Tidak ada kunci "Too many attempts" (dimatikan atas permintaan pemilik).
 */
final class AdminAuth
{
    public const SESSION_KEYS = ['admin_ok', 'admin_last', 'admin_pw_ver', 'admin', 'admin_csrf'];

    private const PASSWORD_SETTING_KEY = 'password_hash';

    private const DEFAULT_SESSION_TTL = 28800;

    private const DEFAULT_NEXT = 'dashboard';

    private const SAFE_NEXT_PATTERN = '/^[A-Za-z0-9_\-]+(\.php)?(\?[A-Za-z0-9_=&%.\-]*)?$/';

    private ?string $hash = null;

    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    /** @return array{session_ttl: int} */
    public function config(): array
    {
        return (array) config('passion.admin');
    }

    public function isHttps(): bool
    {
        return request()->isSecure() || request()->header('X-Forwarded-Proto') === 'https';
    }

    /** Hash password admin dari admin_settings; string kosong = belum ada password. */
    public function currentHash(bool $refresh = false): string
    {
        if ($this->hash !== null && ! $refresh) {
            return $this->hash;
        }

        return $this->hash = (string) ($this->settings->adminValue(self::PASSWORD_SETTING_KEY) ?? '');
    }

    /** Belum ada password admin → halaman login menjadi form "Create password". */
    public function needsSetup(bool $refresh = false): bool
    {
        return $this->currentHash($refresh) === '';
    }

    /** Sidik jari hash saat ini; sesi login yang tidak cocok (password sudah diganti) dianggap kedaluwarsa. */
    public function pwVersion(): string
    {
        return substr(hash('sha256', $this->currentHash()), 0, 24);
    }

    /** Cocokkan password login (dulu inline di admin/login.php). */
    public function verifyPassword(string $plain): bool
    {
        $hash = $this->currentHash();

        return $hash !== '' && password_verify($plain, $hash);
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
