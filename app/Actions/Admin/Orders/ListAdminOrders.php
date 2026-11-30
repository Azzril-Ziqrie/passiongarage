<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use Illuminate\Support\Facades\DB;

/**
 * Daftar order untuk admin/dashboard-orders (filter payment_status) + jumlah per status.
 */
final readonly class ListAdminOrders
{
    /**
     * @return array{status: string, orders: list<array<string, mixed>>, counts: array<string, int>}
     */
    public function handle(string $status): array
    {
        $status = trim($status);
        if (!array_key_exists($status, OrderPresenter::FILTERS)) {
            $status = '';
        }

        $query = DB::table('orders as o')
            ->select([
                'o.id', 'o.order_number', 'o.full_name', 'o.currency', 'o.grand_total', 'o.payment_status',
                'o.fulfillment_status', 'o.created_at', 'o.country_name',
            ])
            ->selectRaw('(SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS item_count')
            ->selectRaw('(SELECT oi.thumbnail FROM order_items oi WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS thumb')
            ->orderByDesc('o.id');

        if ($status !== '') {
            $query->where('o.payment_status', $status);
        }

        $orders = $query->get()->map(static fn (object $row): array => (array) $row)->all();

        $counts = DB::table('orders')
            ->selectRaw('payment_status, COUNT(*) AS n')
            ->groupBy('payment_status')
            ->pluck('n', 'payment_status')
            ->map(static fn (mixed $n): int => (int) $n)
            ->all();
        $counts[''] = array_sum($counts);

        return ['status' => $status, 'orders' => $orders, 'counts' => $counts];
    }
}
