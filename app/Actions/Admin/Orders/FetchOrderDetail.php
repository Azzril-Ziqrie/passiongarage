<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use App\Support\PromoRules;
use Illuminate\Support\Facades\DB;

/**
 * Data halaman admin/order-detail: order, item, log status, status ternormalisasi, diskon promo.
 */
final readonly class FetchOrderDetail
{
    /** @return array<string, mixed>|null null kalau order tidak ada */
    public function handle(int $orderId): ?array
    {
        $row = DB::table('orders')->where('id', $orderId)->first();
        if ($row === null) {
            return null;
        }
        $order = (array) $row;

        $items = DB::table('order_items')
            ->where('order_id', $order['id'])
            ->orderBy('id')
            ->get()
            ->map(static fn (object $item): array => (array) $item)
            ->all();

        $logs = DB::table('order_status_logs')
            ->where('order_id', $order['id'])
            ->orderByDesc('id')
            ->get()
            ->map(static fn (object $log): array => (array) $log)
            ->all();

        return [
            'order' => $order,
            'items' => $items,
            'logs' => $logs,
            'paymentStatus' => OrderPresenter::normalizeStatus($order['payment_status'] ?? ''),
            'fulfillmentStatus' => OrderPresenter::normalizeStatus($order['fulfillment_status'] ?? ''),
            'orderDiscount' => PromoRules::orderDiscount($order),
        ];
    }
}
