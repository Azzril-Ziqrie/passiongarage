<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\SiteLock\GetSiteLockSettings;
use App\Http\Middleware\SiteGate;
use App\Services\AdminAuth;
use App\Support\SiteLockRules;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Smoke test: setiap halaman GET storefront & admin tampil tanpa error server.
 * Berjalan di database lokal; semua tulisan (mis. analytics) di-rollback.
 */
final class PagesRenderTest extends TestCase
{
    use DatabaseTransactions;

    private const STOREFRONT_PAGES = [
        '/', '/shop', '/cart', '/checkout', '/register', '/about', '/contact', '/faq', '/privacy',
        '/terms', '/shipping', '/blogs', '/lookbook',
    ];

    private const PUBLIC_PAGES = ['/robots.txt', '/sitemap.xml', '/llms.txt', '/admin/login'];

    private const ADMIN_PAGES = [
        '/admin/dashboard', '/admin/dashboard-orders', '/admin/payments', '/admin/send-resi',
        '/admin/dashboard-product', '/admin/admin_products', '/admin/dashboard-categories', '/admin/dashboard-size',
        '/admin/set-diskon', '/admin/promo-codes', '/admin/dashboard-hero', '/admin/dashboard-home-media',
        '/admin/dashboard-blogs', '/admin/lookbook', '/admin/dashboard-announcement', '/admin/dashboard-site-lock',
        '/admin/dashboard-free-shipping', '/admin/dashboard-links', '/admin/dashboard-community', '/admin/dashboard-navbar', '/admin/dashboard-analytics', '/admin/campaign-email',
    ];

    public function test_locked_homepage_shows_password_gate(): void
    {
        $settings = app(GetSiteLockSettings::class)->handle();
        if (! $settings['enabled']) {
            $this->markTestSkipped('Site lock is off in this database.');
        }

        $this->get('/')->assertStatus(401)->assertSee('site_password', false);
    }

    public function test_storefront_pages_render(): void
    {
        $settings = app(GetSiteLockSettings::class)->handle();
        $session = [
            SiteGate::SESSION_UNLOCKED => SiteLockRules::stamp($settings),
            SiteGate::SESSION_ENTERED => true,
        ];

        foreach (array_merge(self::STOREFRONT_PAGES, self::PUBLIC_PAGES) as $uri) {
            $status = $this->withSession($session)->get($uri)->getStatusCode();
            $this->assertLessThan(500, $status, "GET {$uri} returned {$status}");
        }
    }

    public function test_admin_pages_render(): void
    {
        $this->withSession([
            'admin_ok' => true,
            'admin_last' => time(),
            'admin_pw_ver' => app(AdminAuth::class)->pwVersion(),
            'admin' => ['id' => 1, 'via' => 'password'],
        ]);

        foreach (self::ADMIN_PAGES as $uri) {
            $status = $this->get($uri)->getStatusCode();
            $this->assertSame(200, $status, "GET {$uri} returned {$status}");
        }
    }

    public function test_legacy_php_urls_redirect(): void
    {
        $this->get('/shop.php?category=x')->assertStatus(301)->assertRedirect('/shop?category=x');
        $this->get('/admin/dashboard.php')->assertStatus(301);
    }
}
