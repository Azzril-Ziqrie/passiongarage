<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use Illuminate\Support\Facades\DB;

/**
 * Data lembar detail order yang dimuat lewat admin/dashboard-orders?fragment=ID
 * (dulu renderOrderSheet()).
 */
final readonly class BuildOrderSheet
{
    /**
     * @return array<string, mixed>|null null kalau order tidak ada
     */
    public function handle(int $id): ?array
    {
        $row = DB::table('orders')->where('id', $id)->first();
        if ($row === null) {
            return null;
        }
        $order = (array) $row;

        $items = DB::table('order_items')
            ->where('order_id', $id)
            ->orderBy('id')
            ->get()
            ->map(static fn (object $item): array => (array) $item)
            ->all();

        [$stateLabel, $tone] = OrderPresenter::state($order);
        $itemCount = array_sum(array_map(static fn (array $item): int => (int) $item['quantity'], $items));
        $phone = trim((string) $order['phone']);
        $address = array_filter([
            $order['full_name'],
            $order['address_line_1'],
            $order['address_line_2'],
            $order['city'] . ($order['state'] ? ', ' . $order['state'] : ''),
            strtoupper((string) $order['postal_code']),
            $order['country_name'],
        ], static fn (mixed $line): bool => trim((string) $line) !== '');
        $delivery = trim(implode(' ', array_filter([(string) $order['courier_code'], (string) $order['courier_service']])));
        $firstName = strtok((string) $order['full_name'], ' ');

        return [
            'order' => $order,
            'items' => $items,
            'stateLabel' => $stateLabel,
            'tone' => $tone,
            'itemCount' => $itemCount,
            'currency' => (string) $order['currency'],
            'phone' => $phone,
            'phoneDigits' => (string) preg_replace('/\D+/', '', $phone),
            'address' => $address,
            'delivery' => $delivery,
            'shipped' => in_array($order['fulfillment_status'], ['shipped', 'completed'], true),
            'contactName' => strtoupper($firstName !== false && $firstName !== '' ? $firstName : 'customer'),
        ];
    }
}
