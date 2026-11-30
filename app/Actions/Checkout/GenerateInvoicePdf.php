<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Brand;
use App\Support\PromoRules;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

/**
 * Buat invoice PDF sebuah order (dompdf, A4 portrait) dan simpan sebagai invoices/invoice-<order_number>.pdf.
 * (dulu generateInvoicePDF() di generate-invoice.php; layout di resources/views/checkout/invoice-pdf.blade.php)
 *
 * File disimpan di storage/app/invoices (bukan lagi di web root); nilai kembali = path relatif
 * terhadap storage/app, sama bentuknya dengan versi lama ("invoices/invoice-….pdf").
 */
final readonly class GenerateInvoicePdf
{
    public const DIRECTORY = 'invoices';

    public function handle(int $orderId): string
    {
        $order = Order::query()->whereKey($orderId)->first();
        if ($order === null) {
            throw new RuntimeException('Order not found for invoice.');
        }
        $order = $order->getAttributes();

        $items = OrderItem::query()->where('order_id', $orderId)->orderBy('id')->get()
            ->map(static fn (OrderItem $item): array => $item->getAttributes())
            ->all();
        if (!$items) {
            throw new RuntimeException('Order items not found for invoice.');
        }

        $html = view('checkout.invoice-pdf', [
            'order' => $order,
            'items' => $items,
            'currency' => (string) $order['currency'],
            'logoTag' => $this->logoTag(),
            'brandName' => Brand::NAME,
            'createdDate' => !empty($order['created_at']) ? date('d M Y H:i', (int) strtotime((string) $order['created_at'])) : '-',
            'paymentStatus' => ucwords(str_replace('_', ' ', (string) ($order['payment_status'] ?? '-'))),
            'fulfillmentStatus' => ucwords(str_replace('_', ' ', (string) ($order['fulfillment_status'] ?? '-'))),
            'fullAddress' => $this->fullAddress($order),
            'discount' => PromoRules::orderDiscount($order),
        ])->render();

        $options = new Options();
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $directory = storage_path('app/' . self::DIRECTORY);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $filename = 'invoice-' . $order['order_number'] . '.pdf';
        file_put_contents($directory . '/' . $filename, $dompdf->output());

        return self::DIRECTORY . '/' . $filename;
    }

    private function logoTag(): string
    {
        $logoFile = public_path(Brand::LOGO);
        if (is_file($logoFile)) {
            return '<img src="data:image/png;base64,' . base64_encode((string) file_get_contents($logoFile))
                . '" alt="' . htmlspecialchars(Brand::NAME) . '" style="height:34px;width:auto;">';
        }
        return '<span class="brand-mark">' . htmlspecialchars(Brand::NAME) . '</span>';
    }

    /** @param array<string, mixed> $order */
    private function fullAddress(array $order): string
    {
        return trim(implode(', ', array_filter([
            trim((string) ($order['address_line_1'] ?? '')),
            trim((string) ($order['address_line_2'] ?? '')),
            trim((string) ($order['city'] ?? '')),
            trim((string) ($order['state'] ?? '')),
            trim((string) ($order['postal_code'] ?? '')),
            trim((string) ($order['country_name'] ?? '')),
        ])));
    }
}
