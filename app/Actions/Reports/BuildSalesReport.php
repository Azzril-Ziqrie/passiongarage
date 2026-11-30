<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use App\Services\CurrencyService;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan penjualan untuk dashboard admin: pendapatan, jumlah order, rata-rata order, item terjual,
 * tren, produk terlaris, dan penjualan per negara. (dulu includes/sales_report.php)
 * Hanya order berstatus 'paid'; semua nominal dalam USD (order IDR lama dikonversi).
 */
final readonly class BuildSalesReport
{
    private const DATETIME_FORMAT = 'Y-m-d H:i:s';

    private const TREND_MONTHS = 12;

    private const TOP_LIMIT = 5;

    public function __construct(
        private CurrencyService $currency,
    ) {}

    /**
     * @param  int  $days  7 | 30 | 90 | 0 (sejak awal)
     * @return array{totals:array,previous:?array,series:array,monthly:bool,products:array,countries:array}
     */
    public function handle(int $days): array
    {
        // Jam database (bukan jam PHP): timestamp order disimpan oleh MySQL, zona waktunya bisa berbeda dari PHP.
        $now = new DateTimeImmutable((string) DB::scalar('SELECT NOW()'));
        $end = $now->modify('+1 day')->setTime(0, 0);            // eksklusif: besok 00:00
        $start = $days > 0 ? $end->modify("-{$days} days") : null;
        $fmt = self::DATETIME_FORMAT;

        $orders = $this->fetchPaid($start?->format($fmt), $end->format($fmt));
        $previous = $start ? $this->totals($this->fetchPaid($start->modify("-{$days} days")->format($fmt), $start->format($fmt))) : null;

        // Tren: harian untuk 7/30/90 hari; bulanan (12 bulan terakhir) untuk "All time".
        $monthly = $days === 0;
        $series = [];
        if ($monthly) {
            for ($i = self::TREND_MONTHS - 1; $i >= 0; $i--) {
                $m = $now->modify("first day of -{$i} month");
                $series[$m->format('Y-m')] = ['label' => $m->format('M Y'), 'value' => 0.0];
            }
        } else {
            for ($i = $days - 1; $i >= 0; $i--) {
                $d = $now->modify("-{$i} days");
                $series[$d->format('Y-m-d')] = ['label' => $d->format('j M'), 'value' => 0.0];
            }
        }
        $countries = [];
        foreach ($orders as $o) {
            $usd = $this->toUsd($o);
            $key = date($monthly ? 'Y-m' : 'Y-m-d', (int) strtotime((string) $o['paid_at']));
            if (isset($series[$key])) {
                $series[$key]['value'] += $usd;
            }
            $country = trim((string) $o['country_name']) ?: 'Unknown';
            $countries[$country] = ($countries[$country] ?? ['revenue' => 0.0, 'orders' => 0]);
            $countries[$country]['revenue'] += $usd;
            $countries[$country]['orders']++;
        }
        uasort($countries, static fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

        // Produk terlaris: dari item order lunas di rentang yang sama.
        $sql = "SELECT oi.product_name, oi.quantity, oi.line_total, o.currency
                FROM order_items oi JOIN orders o ON o.id = oi.order_id
                WHERE o.payment_status = 'paid'";
        $params = [];
        if ($start) {
            $sql .= ' AND COALESCE(o.payment_verified_at, o.created_at) >= ?';
            $params[] = $start->format($fmt);
        }
        $products = [];
        foreach (DB::select($sql, $params) as $row) {
            $name = (string) $row->product_name;
            $products[$name] = ($products[$name] ?? ['units' => 0, 'revenue' => 0.0]);
            $products[$name]['units'] += (int) $row->quantity;
            $products[$name]['revenue'] += $this->toUsd(['grand_total' => $row->line_total, 'currency' => $row->currency]);
        }
        uasort($products, static fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

        return [
            'totals' => $this->totals($orders),
            'previous' => $previous,
            'series' => array_values($series),
            'monthly' => $monthly,
            'products' => array_slice($products, 0, self::TOP_LIMIT, true),
            'countries' => array_slice($countries, 0, self::TOP_LIMIT, true),
        ];
    }

    /** (dulu salesToUsd()) */
    public function toUsd(array $order): float
    {
        $amount = (float) $order['grand_total'];

        return strtoupper((string) $order['currency']) === 'IDR' ? $this->currency->convertFromIdr($amount) : $amount;
    }

    /** Order lunas di rentang [$from, $to) (string datetime; null = tak terbatas), dengan tanggal bayar. (dulu salesFetchPaid()) */
    public function fetchPaid(?string $from, ?string $to): array
    {
        $sql = "SELECT id, grand_total, currency, country_name,
                       COALESCE(payment_verified_at, created_at) AS paid_at,
                       (SELECT COALESCE(SUM(quantity), 0) FROM order_items oi WHERE oi.order_id = orders.id) AS items
                FROM orders
                WHERE payment_status = 'paid'";
        $params = [];
        if ($from !== null) {
            $sql .= ' AND COALESCE(payment_verified_at, created_at) >= ?';
            $params[] = $from;
        }
        if ($to !== null) {
            $sql .= ' AND COALESCE(payment_verified_at, created_at) < ?';
            $params[] = $to;
        }

        return array_map(static fn (object $r): array => (array) $r, DB::select($sql, $params));
    }

    /** (dulu salesTotals()) @return array{revenue: float, orders: int, aov: float, items: int} */
    public function totals(array $orders): array
    {
        $revenue = 0.0;
        $items = 0;
        foreach ($orders as $o) {
            $revenue += $this->toUsd($o);
            $items += (int) $o['items'];
        }
        $count = count($orders);

        return ['revenue' => $revenue, 'orders' => $count, 'aov' => $count ? $revenue / $count : 0.0, 'items' => $items];
    }
}
