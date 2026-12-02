<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

/**
 * Isi email resi/pengiriman (dulu buildShippingEmailTemplate() & AltBody di admin/send-resi.php).
 * Dipakai untuk preview di halaman maupun email yang dikirim.
 */
final readonly class BuildShippingEmail
{
    public const STORE_NAME = 'PassionGarage';
    public const STORE_EMAIL = 'info@passion-garage.id';
    public const STORE_URL = 'https://passion-garage.id';

    /** Nilai kolom order, atau $fallback kalau kosong (dulu orderValue()). @param array<string, mixed> $order */
    public static function orderValue(array $order, string $key, string $fallback = '-'): string
    {
        $value = trim((string) ($order[$key] ?? ''));

        return $value !== '' ? $value : $fallback;
    }

    /** @param array<string, mixed> $order */
    public function subject(array $order): string
    {
        return 'Your Order Has Been Shipped - ' . ($order['order_number'] ?? '');
    }

    /** @param array<string, mixed> $order */
    public function altBody(array $order, string $trackingNumber, string $courier, string $service): string
    {
        return 'Hi ' . self::orderValue($order, 'full_name', 'Customer') . ",\n\n"
            . "Your order has been shipped.\n"
            . 'Order Number: ' . self::orderValue($order, 'order_number') . "\n"
            . "Courier: {$courier}\nService: {$service}\nTracking Number: {$trackingNumber}\n\n"
            . 'Thank you for shopping with ' . self::STORE_NAME . '.';
    }

    /** @param array<string, mixed> $order */
    public function html(array $order, string $trackingNumber, string $courier, string $service): string
    {
        $customerName = $this->e(self::orderValue($order, 'full_name', 'Customer'));
        $orderNumber = $this->e(self::orderValue($order, 'order_number'));
        $courierSafe = $this->e($courier);
        $serviceSafe = $this->e($service);
        $trackingSafe = $this->e($trackingNumber);
        $invoiceUrl = $this->invoiceUrl($order);
        $storeName = $this->e(self::STORE_NAME);
        $storeEmail = $this->e(self::STORE_EMAIL);

        $invoiceHtml = '';
        if ($invoiceUrl !== '') {
            $invoiceHtml = '
          <tr>
            <td style="padding-top:10px;font-size:14px;line-height:1.7;color:#444;">
              Invoice:
              <a href="' . $this->e($invoiceUrl) . '" style="color:#111;text-decoration:underline;">Download Invoice</a>
            </td>
          </tr>';
        }

        return '
    <!doctype html>
    <html>
    <head><meta charset="utf-8"><title>Your Order Has Been Shipped</title></head>
    <body style="margin:0;padding:0;background:#faf9f5;font-family:Arial,Helvetica,sans-serif;color:#111;">
      <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#faf9f5;padding:30px 16px;">
        <tr>
          <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:640px;background:#ffffff;border:1px solid #d8d5ce;">
               <tr>
                 <td style="padding:24px 24px 18px;border-bottom:1px solid #d8d5ce;text-align:center;">
                   <div style="font-size:11px;letter-spacing:1.8px;text-transform:uppercase;color:#888;margin-bottom:10px;">' . $storeName . '</div>
                   <div style="font-size:26px;line-height:1.1;font-weight:400;text-transform:uppercase;color:#111;letter-spacing:-0.5px;">Shipping Update</div>
                 </td>
               </tr>
              <tr>
                <td style="padding:24px;">
                  <table width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr><td style="font-size:15px;line-height:1.8;color:#333;padding-bottom:14px;">Hi <strong>' . $customerName . '</strong>,</td></tr>
                    <tr><td style="font-size:15px;line-height:1.8;color:#555;padding-bottom:18px;">Your order has been shipped successfully. Below are your shipping details:</td></tr>
                  </table>
                  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;margin-bottom:22px;">
                    <tr>
                      <td style="width:180px;padding:12px;border:1px solid #d8d5ce;background:#faf9f5;font-size:11px;text-transform:uppercase;letter-spacing:.8px;color:#777;">Order Number</td>
                      <td style="padding:12px;border:1px solid #d8d5ce;font-size:14px;color:#111;">' . $orderNumber . '</td>
                    </tr>
                    <tr>
                      <td style="width:180px;padding:12px;border:1px solid #d8d5ce;background:#faf9f5;font-size:11px;text-transform:uppercase;letter-spacing:.8px;color:#777;">Courier</td>
                      <td style="padding:12px;border:1px solid #d8d5ce;font-size:14px;color:#111;">' . $courierSafe . '</td>
                    </tr>
                    <tr>
                      <td style="width:180px;padding:12px;border:1px solid #d8d5ce;background:#faf9f5;font-size:11px;text-transform:uppercase;letter-spacing:.8px;color:#777;">Service</td>
                      <td style="padding:12px;border:1px solid #d8d5ce;font-size:14px;color:#111;">' . $serviceSafe . '</td>
                    </tr>
                    <tr>
                      <td style="width:180px;padding:12px;border:1px solid #d8d5ce;background:#faf9f5;font-size:11px;text-transform:uppercase;letter-spacing:.8px;color:#777;">Tracking Number</td>
                      <td style="padding:12px;border:1px solid #d8d5ce;font-size:16px;color:#111;font-weight:bold;">' . $trackingSafe . '</td>
                    </tr>
                  </table>
                  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:20px;">
                    <tr><td style="font-size:14px;line-height:1.7;color:#555;">Please keep this tracking number for your shipment reference.</td></tr>
                    ' . $invoiceHtml . '
                  </table>
                  <table width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr><td style="font-size:14px;line-height:1.7;color:#555;padding-top:4px;">Thank you for shopping with ' . $storeName . '.</td></tr>
                    <tr><td style="font-size:14px;line-height:1.7;color:#555;padding-top:14px;">Regards,<br><strong>' . $storeName . '</strong><br>' . $storeEmail . '</td></tr>
                  </table>
                </td>
              </tr>
              <tr>
                <td style="padding:16px 24px;border-top:1px solid #d8d5ce;background:#faf9f5;font-size:12px;line-height:1.7;color:#888;text-align:center;">
                  This email was sent automatically by ' . $storeName . '.
                </td>
              </tr>
            </table>
          </td>
        </tr>
      </table>
    </body>
    </html>';
    }

    /** URL invoice absolut dari host request saat ini (dulu buildInvoiceUrl()). @param array<string, mixed> $order */
    private function invoiceUrl(array $order): string
    {
        if (empty($order['invoice_path'])) {
            return '';
        }
        $request = request();
        $host = $request->getHttpHost();
        if ($host === '') {
            return '';
        }

        return $request->getScheme() . '://' . $host . '/' . ltrim((string) $order['invoice_path'], '/');
    }

    private function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
