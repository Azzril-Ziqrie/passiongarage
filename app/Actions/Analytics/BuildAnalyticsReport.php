<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use Illuminate\Support\Facades\DB;

/**
 * Semua angka dashboard analytics untuk $days terakhir (0 = sejak awal). (dulu analyticsReport())
 * Dibaca /admin/dashboard dan /admin/dashboard-analytics.
 */
final readonly class BuildAnalyticsReport
{
    /** @return array{visitors:int,pageviews:int,funnel:array,popular:array,countries:array} */
    public function handle(int $days): array
    {
        $since = $days > 0 ? 'created_at >= (NOW() - INTERVAL '.(int) $days.' DAY)' : '1=1';
        $one = static fn (string $sql): int => (int) DB::scalar($sql);

        $visitors = $one("SELECT COUNT(DISTINCT visitor_id) FROM analytics_events WHERE $since");
        $viewed = $one("SELECT COUNT(DISTINCT visitor_id) FROM analytics_events WHERE event = 'product_view' AND $since");
        $inCart = $one("SELECT COUNT(DISTINCT visitor_id) FROM analytics_events WHERE event = 'add_to_cart' AND $since");
        $purchased = $one("SELECT COUNT(*) FROM orders WHERE payment_status = 'paid' AND $since");

        $toArrays = static fn (array $rows): array => array_map(static fn (object $r): array => (array) $r, $rows);

        return [
            'visitors' => $visitors,
            'pageviews' => $one("SELECT COUNT(*) FROM analytics_events WHERE event IN ('pageview','product_view') AND $since"),
            'funnel' => [
                ['label' => 'Visits',    'count' => $visitors],
                ['label' => 'Viewed',    'count' => $viewed],
                ['label' => 'In Cart',   'count' => $inCart],
                ['label' => 'Purchased', 'count' => $purchased],
            ],
            'popular' => $toArrays(DB::select(
                "SELECT label, COUNT(*) AS views FROM analytics_events
                 WHERE event IN ('pageview','product_view') AND label <> '' AND $since
                 GROUP BY label ORDER BY views DESC, label ASC LIMIT 10"
            )),
            'countries' => $toArrays(DB::select(
                "SELECT country_code AS code, COUNT(DISTINCT visitor_id) AS visitors FROM analytics_events
                 WHERE $since GROUP BY country_code ORDER BY visitors DESC, code ASC LIMIT 15"
            )),
        ];
    }
}
