<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Tandai order sebagai LUNAS secara atomik dan idempotent. (dulu ddMarkOrderPaid() di includes/order_payment.php)
 * Meniru admin/approve-payment: kurangi stok, set payment_status = paid,
 * fulfillment_status = processing, dan catat di order_status_logs.
 *
 * Beda dengan approve-payment: kalau stok tidak cukup, order TETAP ditandai lunas
 * (uang sudah masuk) dan peringatan dicatat di log supaya admin menangani manual,
 * bukan membuang catatan pembayaran.
 */
final readonly class MarkOrderPaid
{
    /** @return array{already_paid: bool, warnings: string[]} */
    public function handle(int $orderId, string $provider, ?string $reference, string $logNote): array
    {
        $warnings = [];

        DB::beginTransaction();
        try {
            $order = DB::table('orders')->where('id', $orderId)->lockForUpdate()->first();
            if (! $order) {
                throw new RuntimeException('Order not found.');
            }

            if (strtolower((string) $order->payment_status) === 'paid') {
                DB::rollBack();

                if ($reference !== null && $reference !== '' && $reference !== (string) $order->payment_reference) {
                    Log::error("[payment] Order {$order->order_number} already paid; second payment {$provider} {$reference} needs a refund check.");
                }

                return ['already_paid' => true, 'warnings' => []];
            }

            $items = DB::table('order_items')->where('order_id', $orderId)->orderBy('id')->get();
            foreach ($items as $item) {
                $qty = (int) $item->quantity;
                $affected = DB::update(
                    'UPDATE product_sizes SET stock = stock - ?, updated_at = NOW()
                     WHERE id = ? AND is_active = 1 AND stock >= ?',
                    [$qty, (int) $item->product_size_id, $qty]
                );
                if ($affected === 0) {
                    $warnings[] = 'Stock not enough for '.$item->product_name.' size '.($item->size_name ?? '-').' (not deducted)';
                }
            }

            DB::update(
                "UPDATE orders
                 SET payment_status = 'paid', fulfillment_status = 'processing',
                     payment_provider = ?, payment_reference = ?, updated_at = NOW()
                 WHERE id = ?",
                [$provider, $reference, $orderId]
            );

            $note = $logNote.($warnings ? ' | WARNING: '.implode('; ', $warnings) : '');
            DB::table('order_status_logs')->insert([
                'order_id' => $orderId,
                'status_type' => 'payment',
                'status_value' => 'paid',
                'notes' => $note,
            ]);

            DB::commit();

            return ['already_paid' => false, 'warnings' => $warnings];
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            throw $e;
        }
    }
}
