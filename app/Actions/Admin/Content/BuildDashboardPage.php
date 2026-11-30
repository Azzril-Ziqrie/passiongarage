<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Actions\Analytics\BuildAnalyticsReport;
use App\Actions\Reports\BuildSalesReport;
use App\Support\AdminNavigation;
use Illuminate\Support\Facades\DB;

/** Semua angka & tabel halaman /admin/dashboard (KPI, sales overview, analytics, aktivitas terbaru). */
final readonly class BuildDashboardPage
{
    /** Pilihan periode (?days=); nilai lain → 30. */
    public const RANGES = [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days', 0 => 'All time'];
    public const DEFAULT_DAYS = 30;
    private const RECENT_LIMIT = 8;

    public function __construct(
        private BuildAnalyticsReport $analytics,
        private BuildSalesReport $salesReport,
    ) {}

    public static function normalizeDays(int $days): int
    {
        return isset(self::RANGES[$days]) ? $days : self::DEFAULT_DAYS;
    }

    /** @return array<string, mixed> data view admin.content.dashboard */
    public function handle(int $days): array
    {
        $days = self::normalizeDays($days);
        $count = static fn (string $sql): int => (int) DB::scalar($sql);
        $pending = "'" . implode("', '", AdminNavigation::PENDING_PAYMENT_STATUSES) . "'";

        return [
            'anRanges' => self::RANGES,
            'anDays'   => $days,
            'report'   => $this->analytics->handle($days),
            'sales'    => $this->salesReport->handle($days),

            'totalProducts'       => $count('SELECT COUNT(*) FROM products'),
            'totalActiveProducts' => $count('SELECT COUNT(*) FROM products WHERE is_active = 1'),
            'totalDraftProducts'  => $count('SELECT COUNT(*) FROM products WHERE is_active = 0'),
            'totalImages'         => $count('SELECT COUNT(*) FROM product_images'),

            'totalOrders'         => $count('SELECT COUNT(*) FROM orders'),
            'totalPendingOrders'  => $count("SELECT COUNT(*) FROM orders WHERE payment_status IN ($pending)"),
            'totalApprovedOrders' => $count("SELECT COUNT(*) FROM orders WHERE payment_status = 'paid'"),
            'totalRejectedOrders' => $count("SELECT COUNT(*) FROM orders WHERE payment_status = 'failed'"),

            'recentProducts' => $this->rows(DB::select(
                'SELECT id, name, slug, thumbnail, is_active, created_at
                 FROM products
                 ORDER BY id DESC
                 LIMIT ' . self::RECENT_LIMIT
            )),
            'recentApprovedOrders' => $this->rows(DB::select(
                "SELECT id, order_number, full_name, email, currency, grand_total, payment_status,
                        fulfillment_status, payment_verified_at, created_at
                 FROM orders
                 WHERE payment_status = 'paid'
                 ORDER BY payment_verified_at DESC, id DESC
                 LIMIT " . self::RECENT_LIMIT
            )),
            'recentPendingOrders' => $this->rows(DB::select(
                "SELECT id, order_number, full_name, email, currency, grand_total, payment_status,
                        fulfillment_status, created_at
                 FROM orders
                 WHERE payment_status IN ($pending)
                 ORDER BY id DESC
                 LIMIT " . self::RECENT_LIMIT
            )),
        ];
    }

    /**
     * @param object[] $rows
     * @return array<int, array<string, mixed>>
     */
    private function rows(array $rows): array
    {
        return array_map(static fn (object $row): array => (array) $row, $rows);
    }
}
