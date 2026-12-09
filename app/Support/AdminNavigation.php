<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Navigasi sidebar admin (dulu $navGroups di admin/dashboard.php). Dipakai layouts.admin bila 'sidebar' => true.
 * Setiap link: [href, icon (id symbol di sprite), label, badge|null].
 */
final readonly class AdminNavigation
{
    public const CHANGE_PASSWORD_HREF = '#change-password';

    /** Status pembayaran yang menunggu review admin. */
    public const PENDING_PAYMENT_STATUSES = ['pending', 'waiting_verification'];

    public static function pendingOrdersCount(): int
    {
        return DB::table('orders')->whereIn('payment_status', self::PENDING_PAYMENT_STATUSES)->count();
    }

    /** @return array<string, array<int, array{0: string, 1: string, 2: string, 3: ?int}>> */
    public static function groups(int $pendingOrders): array
    {
        $a = static fn (string $page): string => url('admin/'.$page);

        return [
            'Overview' => [
                [$a('dashboard'), 'i-dash', 'Dashboard', null],
            ],
            'Orders & shipping' => [
                [$a('dashboard-orders'), 'i-bag', 'Orders', $pendingOrders],
                [$a('payments'), 'i-card', 'Invoices & payment links', null],
                [$a('send-resi'), 'i-truck', 'Send tracking', null],
                [$a('dashboard-free-shipping'), 'i-truck', 'Free shipping', null],
            ],
            'Catalog' => [
                [$a('dashboard-product'), 'i-box', 'Products', null],
                [$a('dashboard-size'), 'i-tag', 'Sizes & stock', null],
                [$a('dashboard-categories'), 'i-folder', 'Categories', null],
                [$a('admin_products'), 'i-grid', 'Product order', null],
            ],
            'Sales & marketing' => [
                [$a('set-diskon'), 'i-percent', 'Discounts', null],
                [$a('promo-codes'), 'i-percent', 'Promo codes', null],
                [$a('campaign-email'), 'i-mail', 'Email campaign', null],
            ],
            'Storefront content' => [
                [$a('dashboard-hero'), 'i-image', 'Hero banner', null],
                [$a('dashboard-announcement'), 'i-tag', 'Announcement bar', null],
                [$a('dashboard-site-lock'), 'i-key', 'Site lock', null],
                [$a('dashboard-home-media'), 'i-grid', 'Homepage media', null],
                [$a('dashboard-navbar'), 'i-folder', 'Navbar', null],
                [$a('dashboard-community'), 'i-image', 'Community', null],
                [$a('lookbook'), 'i-book', 'Lookbook', null],
                [$a('dashboard-links'), 'i-grid', 'Links page', null],
                [$a('dashboard-blogs'), 'i-doc', 'Blogs', null],
            ],
            'Account' => [
                [self::CHANGE_PASSWORD_HREF, 'i-key', 'Change password', null],
            ],
        ];
    }
}
