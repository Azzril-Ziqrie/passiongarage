<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use App\Http\Payloads\Admin\Orders\ApprovePaymentPayload;
use App\Services\MailService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Setujui pembayaran order (dulu admin/approve-payment.php).
 *
 * Dalam satu transaksi (baris order dikunci FOR UPDATE): potong stok tiap item, set order
 * paid/processing + verifier, catat order_status_logs. Stok kurang TIDAK menggagalkan approve:
 * order tetap lunas dan kekurangannya dicatat sebagai WARNING di log.
 * Setelah commit, email konfirmasi/invoice dikirim; gagal kirim tidak membatalkan approve.
 */
final readonly class ApproveOrderPayment
{
    public const RESULT_APPROVED = 'approved';
    public const RESULT_APPROVED_WARNING = 'approved_warning';

    public function __construct(
        private MailService $mailService,
    ) {}

    /**
     * @return array{order_id: int, result: string, email_sent: bool}
     * @throws RuntimeException pesan untuk admin kalau order tidak bisa disetujui
     */
    public function handle(ApprovePaymentPayload $payload): array
    {
        [$order, $warnings] = DB::transaction(function () use ($payload): array {
            $row = DB::table('orders')->where('id', $payload->orderId)->lockForUpdate()->first();
            if ($row === null) {
                throw new RuntimeException('Order not found.');
            }
            $order = (array) $row;

            $paymentStatus = OrderPresenter::normalizeStatus($order['payment_status'] ?? '');
            if ($paymentStatus === 'paid') {
                throw new RuntimeException('Order already approved.');
            }
            if (!in_array($paymentStatus, ['pending', 'waiting_verification'], true)) {
                throw new RuntimeException('Order cannot be approved from current status.');
            }

            $items = DB::table('order_items')->where('order_id', $order['id'])->orderBy('id')->get();
            if ($items->isEmpty()) {
                throw new RuntimeException('Order items not found.');
            }

            $warnings = [];
            foreach ($items as $item) {
                $warning = $this->deductStock((array) $item);
                if ($warning !== null) {
                    $warnings[] = $warning;
                }
            }

            DB::table('orders')->where('id', $order['id'])->update([
                'payment_status' => 'paid',
                'fulfillment_status' => 'processing',
                'payment_verified_at' => DB::raw('NOW()'),
                'payment_verified_by' => $payload->adminId,
                'updated_at' => DB::raw('NOW()'),
            ]);

            DB::table('order_status_logs')->insert([
                'order_id' => $order['id'],
                'status_type' => 'payment',
                'status_value' => 'paid',
                'notes' => 'Payment approved by admin.' . ($warnings
                    ? ' WARNING: ' . implode('; ', $warnings)
                    : ' Stock deducted.'),
            ]);

            return [$order, $warnings];
        });

        // Email konfirmasi ke pembeli; gagal kirim tidak membatalkan approve.
        $order['payment_status'] = 'paid';
        $emailSent = $this->mailService->sendInvoiceEmail($order);

        return [
            'order_id' => (int) $order['id'],
            'result' => $warnings ? self::RESULT_APPROVED_WARNING : self::RESULT_APPROVED,
            'email_sent' => $emailSent,
        ];
    }

    /**
     * Potong stok satu item. @param array<string, mixed> $item
     * @return string|null peringatan kalau stok tidak dipotong
     */
    private function deductStock(array $item): ?string
    {
        $label = $item['product_name'] . ' size ' . ($item['size_name'] ?? '-');
        $sizeId = (int) ($item['product_size_id'] ?? 0);

        if ($sizeId <= 0) {
            return $label . ' has no size record (stock not deducted)';
        }

        $quantity = (int) $item['quantity'];
        $affected = DB::update(
            'UPDATE product_sizes
             SET stock = stock - ?, updated_at = NOW()
             WHERE id = ? AND is_active = 1 AND stock >= ?',
            [$quantity, $sizeId, $quantity],
        );

        return $affected === 0 ? 'Stock not enough for ' . $label . ' (not deducted)' : null;
    }
}
