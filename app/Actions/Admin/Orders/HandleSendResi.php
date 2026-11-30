<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use App\Http\Payloads\Admin\Orders\SendResiPayload;
use Illuminate\Support\Facades\DB;
use PHPMailer\PHPMailer\Exception as MailerException;

/**
 * Seluruh alur halaman admin/send-resi: cari order lunas, pilih order, preview email,
 * dan (kalau tombol "Send Email" ditekan) kirim email resi + tandai order 'shipped'.
 * Menghasilkan data untuk view admin.orders.send-resi.
 */
final readonly class HandleSendResi
{
    private const LIST_LIMIT = 100;

    public function __construct(
        private SendTrackingEmail $sendTrackingEmail,
        private BuildShippingEmail $template,
    ) {}

    /** @return array<string, mixed> */
    public function handle(SendResiPayload $payload): array
    {
        $message = '';
        $error = '';
        $order = null;

        $orderList = $this->paidOrders($payload->search);

        if ($payload->selectedOrder !== '') {
            $order = $this->findOrder($payload->selectedOrder);
            if ($order === null) {
                $error = 'Order not found.';
            }
        }

        if ($payload->sendTracking) {
            if ($payload->selectedOrder === '') {
                $error = 'Please select an order first.';
            } elseif ($payload->trackingNumber === '') {
                $error = 'Tracking number is required.';
            } else {
                $order = $this->findOrder($payload->selectedOrder);

                if ($order === null) {
                    $error = 'Order not found.';
                } elseif (empty($order['email'])) {
                    $error = 'Customer email not found.';
                } else {
                    [$courier, $service] = $this->courierAndService($payload, $order);
                    try {
                        $this->sendTrackingEmail->handle($order, $payload->trackingNumber, $courier, $service);
                        $this->markShipped($order, $courier, $service);
                        $message = 'Tracking email sent successfully to '
                            . htmlspecialchars((string) $order['email'], ENT_QUOTES, 'UTF-8') . '.';
                        $orderList = $this->paidOrders($payload->search);
                    } catch (MailerException $e) {
                        $error = 'Failed to send email: ' . $e->getMessage();
                    }
                }
            }
        }

        [$previewCourier, $previewService] = $order !== null
            ? $this->courierAndService($payload, $order)
            : [
                $payload->customCourier !== '' ? strtoupper($payload->customCourier) : '-',
                $payload->customService !== '' ? $payload->customService : '-',
            ];

        $emailPreviewHtml = '';
        if ($order !== null && $payload->trackingNumber !== '') {
            $emailPreviewHtml = $this->template->html($order, $payload->trackingNumber, $previewCourier, $previewService);
        }

        return [
            'message' => $message,
            'error' => $error,
            'search' => $payload->search,
            'selectedOrderNumber' => $payload->selectedOrder,
            'trackingNumberInput' => $payload->trackingNumber,
            'customCourierInput' => $payload->customCourier,
            'customServiceInput' => $payload->customService,
            'order' => $order,
            'orderList' => $orderList,
            'previewCourier' => $previewCourier,
            'previewService' => $previewService,
            'emailPreviewHtml' => $emailPreviewHtml,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function paidOrders(string $search): array
    {
        $query = DB::table('orders')
            ->select([
                'id', 'order_number', 'full_name', 'email', 'phone', 'country_name', 'address_line_1', 'address_line_2',
                'city', 'state', 'postal_code', 'courier_code', 'courier_service', 'currency', 'grand_total',
                'payment_status', 'fulfillment_status', 'invoice_path', 'created_at',
            ])
            ->where('payment_status', 'paid');

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(static function ($where) use ($like): void {
                $where->where('order_number', 'like', $like)
                    ->orWhere('full_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        return $query->orderByDesc('id')
            ->limit(self::LIST_LIMIT)
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();
    }

    /** @return array<string, mixed>|null */
    private function findOrder(string $orderNumber): ?array
    {
        $row = DB::table('orders')->where('order_number', $orderNumber)->first();

        return $row === null ? null : (array) $row;
    }

    /**
     * Kurir/layanan: isian admin, kalau kosong dari order.
     *
     * @param array<string, mixed> $order
     * @return array{0: string, 1: string}
     */
    private function courierAndService(SendResiPayload $payload, array $order): array
    {
        $courier = $payload->customCourier !== ''
            ? strtoupper($payload->customCourier)
            : strtoupper(BuildShippingEmail::orderValue($order, 'courier_code'));
        $service = $payload->customService !== ''
            ? $payload->customService
            : BuildShippingEmail::orderValue($order, 'courier_service');

        return [$courier, $service];
    }

    /** @param array<string, mixed> $order */
    private function markShipped(array $order, string $courier, string $service): void
    {
        $existingNotes = trim((string) ($order['notes'] ?? ''));
        $notesToAppend = 'Tracking email sent at ' . date('Y-m-d H:i:s') . ' | Courier: ' . $courier . ' | Service: ' . $service;
        $newNotes = $existingNotes !== '' ? $existingNotes . "\n" . $notesToAppend : $notesToAppend;

        DB::table('orders')->where('id', $order['id'])->update([
            'fulfillment_status' => 'shipped',
            'notes' => $newNotes,
            'updated_at' => DB::raw('NOW()'),
        ]);
    }
}
