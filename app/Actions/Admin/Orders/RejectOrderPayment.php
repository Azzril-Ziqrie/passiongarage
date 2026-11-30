<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use App\Http\Payloads\Admin\Orders\RejectPaymentPayload;
use Illuminate\Support\Facades\DB;

/**
 * Tolak pembayaran order (dulu admin/reject-payment.php): payment_status = 'failed',
 * simpan alasan, catat order_status_logs. Stok tidak disentuh (belum pernah dipotong
 * sebelum approve), sama seperti versi lama.
 */
final readonly class RejectOrderPayment
{
    public function handle(RejectPaymentPayload $payload): void
    {
        $reason = $payload->effectiveReason();

        DB::table('orders')->where('id', $payload->orderId)->update([
            'payment_status' => 'failed',
            'payment_reject_reason' => $reason,
            'updated_at' => DB::raw('NOW()'),
        ]);

        DB::table('order_status_logs')->insert([
            'order_id' => $payload->orderId,
            'status_type' => 'payment',
            'status_value' => 'failed',
            'notes' => $reason,
        ]);
    }
}
