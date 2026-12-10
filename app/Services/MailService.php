<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Brand;
use App\Support\PromoRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

/**
 * Email transaksi lewat PHPMailer + SMTP config('passion.smtp'). (dulu includes/email_helpers.php)
 * Isi email (HTML invoice) sama persis dengan versi lama.
 */
final readonly class MailService
{
    /** Domain untuk link gambar di email (dulu DD_SITE_URL). */
    public const SITE_URL = Brand::URL;

    /** BCC admin untuk invoice; kosong = tidak ada (dulu DD_ADMIN_EMAIL). */
    public const ADMIN_EMAIL = '';

    private const SSL_PORT = 465; // 465 = SSL, 587 = STARTTLS

    /** Nama size yang tidak ditampilkan di email. */
    private const HIDDEN_SIZE_NAMES = ['one size', 'default'];

    public function __construct(
        private CurrencyService $currency,
    ) {}

    /** @return array{host: string, port: int, username: string, password: string, from_email: string} */
    public function smtpConfig(): array
    {
        return (array) config('passion.smtp');
    }

    /**
     * PHPMailer siap kirim (SMTP, UTF-8, From = SMTP from_email / Brand::NAME).
     * $password null = SMTP password utama; admin/send-resi memberi config('passion.admin_smtp_password') ?: null.
     */
    public function createMailer(bool $keepAlive = false, ?string $password = null): PHPMailer
    {
        $smtp = $this->smtpConfig();
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string) $smtp['host'];
        $mail->SMTPAuth = true;
        $mail->SMTPKeepAlive = $keepAlive;
        $mail->Username = (string) $smtp['username'];
        $mail->Password = $password ?? (string) $smtp['password'];
        $mail->SMTPSecure = (int) $smtp['port'] === self::SSL_PORT
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int) $smtp['port'];
        $mail->CharSet = 'UTF-8';
        $mail->setFrom((string) $smtp['from_email'], Brand::NAME);

        return $mail;
    }

    /** Item order untuk email (+ thumbnail produk dicari dari nama). (dulu getDDOrderItemsForEmail()) */
    public function orderItemsForEmail(int $orderId): array
    {
        return array_map(static fn (object $r): array => (array) $r, DB::select(
            'SELECT oi.product_name, oi.size_name, oi.quantity, oi.price, oi.line_total,
                   (SELECT thumbnail FROM products WHERE name = oi.product_name LIMIT 1) AS thumbnail
            FROM order_items oi
            WHERE oi.order_id = ?
            ORDER BY oi.id ASC',
            [$orderId]
        ));
    }

    /** (dulu formatDDEmailMoney()) */
    public function formatMoney(float|int|string|null $amount, string $currency = 'USD'): string
    {
        return $this->currency->formatMoney((float) $amount, $currency);
    }

    /** Email berisi link pembayaran (invoice DHL/Paxel) ke pembayar. false kalau email tidak valid / gagal kirim. */
    public function sendPaymentLinkEmail(array $payment, string $link): bool
    {
        $email = trim((string) ($payment['payer_email'] ?? ''));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $paxel = \App\Support\ShippingCarriers::isLocal($payment['shipping_method'] ?? 'dhl');
        $total = $paxel
            ? 'Rp '.number_format((float) ($payment['amount_idr'] ?? 0), 0, ',', '.')
            : '$'.number_format((float) $payment['amount_usd'], 2).' USD';
        $e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

        try {
            $mail = $this->createMailer();
            $mail->addAddress($email, (string) ($payment['payer_name'] ?? ''));
            $mail->isHTML(true);
            $mail->Subject = Brand::NAME.' Invoice — '.$payment['reference'];
            $mail->Body = '<div style="font-family:-apple-system,BlinkMacSystemFont,Helvetica,Arial,sans-serif;max-width:480px;margin:0 auto;padding:32px 20px;color:#1d1d1f;">'
                .'<img src="'.rtrim(self::SITE_URL, '/').'/'.Brand::LOGO.'" alt="'.$e(Brand::NAME).'" height="28" style="display:block;margin-bottom:28px;">'
                .'<div style="font-size:12px;font-weight:600;letter-spacing:.04em;color:#6e6e73;text-transform:uppercase;">Invoice · '.$e($payment['reference']).'</div>'
                .'<div style="font-size:40px;line-height:1.05;letter-spacing:-.03em;font-weight:700;margin:8px 0;">'.$e($total).'</div>'
                .'<div style="font-size:17px;margin-bottom:6px;">'.$e($payment['title']).'</div>'
                .'<div style="font-size:14px;color:#6e6e73;margin-bottom:28px;">'.\App\Support\ShippingCarriers::label($payment['shipping_method'] ?? 'dhl').'</div>'
                .'<a href="'.$e($link).'" style="display:block;text-align:center;background:#0071e3;color:#fff;text-decoration:none;font-weight:600;font-size:17px;padding:16px;border-radius:14px;">View invoice &amp; pay</a>'
                .'<p style="font-size:12px;color:#6e6e73;margin-top:24px;">If the button does not work, open this link:<br>'.$e($link).'</p></div>';
            $mail->AltBody = Brand::NAME.' invoice '.$payment['reference'].': '.$total.'. Pay here: '.$link;
            $mail->send();

            return true;
        } catch (\Throwable $ex) {
            Log::error('Payment link email failed: '.$ex->getMessage());

            return false;
        }
    }

    /** Kirim invoice HTML ke pembeli. false kalau email tidak valid / gagal kirim (dicatat ke log). (dulu sendDDInvoiceEmail()) */
    public function sendInvoiceEmail(array|object $order): bool
    {
        $order = dd_row($order);
        $customerEmail = trim((string) ($order['email'] ?? ''));
        if ($customerEmail === '' || ! filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            Log::warning('Invoice email skipped: invalid email.');

            return false;
        }

        $items = $this->orderItemsForEmail((int) ($order['id'] ?? 0));
        $itemRows = '';

        foreach ($items as $item) {
            $pName = htmlspecialchars((string) ($item['product_name'] ?? ''), ENT_QUOTES, 'UTF-8');
            $sName = trim((string) ($item['size_name'] ?? ''));
            $qty = (int) ($item['quantity'] ?? 0);
            $unitPrice = $this->formatMoney($item['price'] ?? 0, (string) ($order['currency'] ?? 'USD'));
            $lineTotal = $this->formatMoney($item['line_total'] ?? 0, (string) ($order['currency'] ?? 'USD'));
            $thumbRaw = trim((string) ($item['thumbnail'] ?? ''));
            $thumbSrc = '';
            if ($thumbRaw !== '') {
                $thumbSrc = preg_match('#^https?://#i', $thumbRaw)
                    ? $thumbRaw
                    : rtrim(self::SITE_URL, '/').'/'.ltrim($thumbRaw, '/');
            }

            $sizeHtml = '';
            if ($sName !== '' && ! in_array(strtolower($sName), self::HIDDEN_SIZE_NAMES, true)) {
                $sizeHtml = '<div style="font-size:10px;font-weight:600;letter-spacing:.1em;color:#888;margin-top:4px;">SIZE: '.htmlspecialchars($sName, ENT_QUOTES, 'UTF-8').'</div>';
            }

            $thumbHtml = $thumbSrc !== ''
                ? '<img src="'.htmlspecialchars($thumbSrc, ENT_QUOTES, 'UTF-8').'" alt="'.$pName.'" width="70" height="90" style="display:block;width:70px;height:90px;object-fit:cover;background:#fff;border:0;">'
                : '<div style="width:70px;height:90px;background:#f9f9f9;"></div>';

            $itemRows .= '
            <tr>
              <td style="padding:18px 0;border-bottom:1px solid #eee;">
                <table cellpadding="0" cellspacing="0" border="0" role="presentation" style="border-collapse:collapse;">
                  <tr>
                    <td style="vertical-align:top;padding-right:18px;">'.$thumbHtml.'</td>
                    <td style="vertical-align:top;">
                      <div style="font-size:11px;font-weight:700;letter-spacing:.05em;color:#111;margin-bottom:6px;">'.$pName.'</div>
                      '.$sizeHtml.'
                      <div style="font-size:10px;font-weight:600;letter-spacing:.1em;color:#888;margin-top:8px;">QTY: '.$qty.'</div>
                      <div style="font-size:11px;font-weight:600;letter-spacing:.05em;color:#111;margin-top:6px;">'.$unitPrice.'</div>
                    </td>
                  </tr>
                </table>
              </td>
              <td style="padding:18px 0;border-bottom:1px solid #eee;text-align:right;vertical-align:top;font-size:11px;font-weight:600;letter-spacing:.05em;color:#111;white-space:nowrap;">'.$lineTotal.'</td>
            </tr>';
        }

        if ($itemRows === '') {
            $itemRows = '<tr><td colspan="2" style="padding:18px 0;color:#999;font-size:11px;font-weight:600;letter-spacing:.1em;text-align:center;">ORDER ITEMS ARE BEING PROCESSED.</td></tr>';
        }

        try {
            $mail = $this->createMailer();
            $mail->addAddress($customerEmail, (string) ($order['full_name'] ?? 'Customer'));

            $adminEmail = trim(self::ADMIN_EMAIL);
            if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                $mail->addBCC($adminEmail, Brand::NAME.' Admin');
            }

            $orderNumber = htmlspecialchars((string) ($order['order_number'] ?? ''), ENT_QUOTES, 'UTF-8');
            $fullName = htmlspecialchars((string) ($order['full_name'] ?? 'Customer'), ENT_QUOTES, 'UTF-8');
            $subtotal = $this->formatMoney($order['subtotal'] ?? 0, (string) ($order['currency'] ?? 'USD'));
            $shipping = ($order['courier_code'] ?? '') === ShippingService::BILLED_LATER_COURIER
                ? ShippingService::BILLED_LATER_LABEL
                : $this->formatMoney($order['shipping_cost'] ?? 0, (string) ($order['currency'] ?? 'USD'));
            $grandTotal = $this->formatMoney($order['grand_total'] ?? 0, (string) ($order['currency'] ?? 'USD'));
            $discountRow = '';
            $orderDiscount = PromoRules::orderDiscount($order);
            if ($orderDiscount !== null) {
                $discountRow = '<tr>
                  <td style="padding:8px 0;color:#555;font-size:11px;font-weight:600;letter-spacing:.1em;">'.htmlspecialchars($orderDiscount['label'], ENT_QUOTES, 'UTF-8').'</td>
                  <td style="padding:8px 0;text-align:right;font-size:11px;font-weight:600;letter-spacing:.08em;">-'.$this->formatMoney($orderDiscount['amount'], (string) ($order['currency'] ?? 'USD')).'</td>
                </tr>';
            }
            $address = htmlspecialchars(trim((string) ($order['address_line_1'] ?? '').' '.(string) ($order['address_line_2'] ?? '')), ENT_QUOTES, 'UTF-8');
            $cityLine = htmlspecialchars(trim((string) ($order['city'] ?? '').', '.(string) ($order['state'] ?? '').' '.(string) ($order['postal_code'] ?? '')), ENT_QUOTES, 'UTF-8');
            $country = htmlspecialchars((string) ($order['country_name'] ?? 'Indonesia'), ENT_QUOTES, 'UTF-8');

            $mail->isHTML(true);
            $mail->Subject = Brand::NAME.' Order Invoice — '.(string) ($order['order_number'] ?? '');
            $mail->Body = '
            <div style="font-family:\'Helvetica Neue\',Helvetica,Arial,sans-serif;color:#111;background:#fafafa;padding:40px 20px;line-height:1.6;letter-spacing:.02em;">
              <div style="max-width:600px;margin:0 auto;background:#fff;border:1px solid #eee;">

                <!-- Header -->
                <div style="padding:40px 30px;text-align:center;border-bottom:1px solid #eee;">
                  <img src="'.rtrim(self::SITE_URL, '/').'/'.Brand::LOGO.'" alt="'.Brand::NAME.'" style="height:40px;width:auto;display:inline-block;">
                  <div style="font-size:10px;font-weight:600;color:#888;margin-top:15px;letter-spacing:.15em;">Order Invoice</div>
                </div>

                <div style="padding:40px 30px;">
                  <p style="margin:0 0 8px;font-size:11px;font-weight:700;letter-spacing:.1em;color:#111;">Hi '.$fullName.',</p>
                  <p style="margin:0 0 30px;color:#555;font-size:11px;font-weight:500;letter-spacing:.08em;">Your payment has been received &mdash; your order is now being processed.</p>

                  <div style="background:#fafafa;border:1px solid #eee;padding:20px;margin-bottom:35px;text-align:center;">
                    <div style="font-size:10px;font-weight:600;color:#888;letter-spacing:.15em;">Order Number</div>
                    <div style="font-size:16px;font-weight:700;margin-top:8px;letter-spacing:.1em;color:#111;">'.$orderNumber.'</div>
                  </div>

                  <div style="font-size:11px;font-weight:700;letter-spacing:.1em;color:#111;padding-bottom:12px;border-bottom:2px solid #111;margin-bottom:8px;">Items</div>
                  <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:30px;">'.$itemRows.'</table>

                  <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;border-top:1px solid #eee;padding-top:15px;">
                    <tr>
                      <td style="padding:8px 0;color:#555;font-size:11px;font-weight:600;letter-spacing:.1em;">Subtotal</td>
                      <td style="padding:8px 0;text-align:right;font-size:11px;font-weight:600;letter-spacing:.08em;">'.$subtotal.'</td>
                    </tr>
                    <tr>
                      <td style="padding:8px 0;color:#555;font-size:11px;font-weight:600;letter-spacing:.1em;">Shipping</td>
                      <td style="padding:8px 0;text-align:right;font-size:11px;font-weight:600;letter-spacing:.08em;">'.$shipping.'</td>
                    </tr>'.$discountRow.'
                    <tr>
                      <td style="padding:20px 0 0;border-top:1px solid #eee;font-weight:700;font-size:12px;letter-spacing:.1em;color:#111;">Grand Total</td>
                      <td style="padding:20px 0 0;border-top:1px solid #eee;text-align:right;font-weight:700;font-size:14px;letter-spacing:.05em;color:#111;">'.$grandTotal.'</td>
                    </tr>
                  </table>

                  <div style="margin-top:35px;padding:20px;border:1px solid #eee;background:#fafafa;">
                    <div style="font-size:10px;font-weight:700;color:#111;letter-spacing:.15em;margin-bottom:12px;">Shipping Address</div>
                    <div style="font-size:11px;font-weight:500;line-height:1.8;letter-spacing:.08em;color:#555;">'.$address.'<br>'.$cityLine.'<br>'.$country.'</div>
                  </div>

                  <p style="margin:35px 0 0;color:#555;font-size:11px;font-weight:600;letter-spacing:.1em;">Thank you for shopping with us.</p>
                  <p style="margin:10px 0 0;font-size:12px;font-weight:900;letter-spacing:.1em;color:#111;">'.Brand::NAME.'</p>
                </div>

                <!-- Footer -->
                <div style="border-top:1px solid #eee;padding:25px 30px;background:#fafafa;text-align:center;">
                  <div style="font-size:10px;font-weight:500;letter-spacing:.1em;color:#888;">
                    &copy; '.date('Y').' '.Brand::NAME.'<br><br>
                  </div>
                </div>

              </div>
            </div>';
            $mail->AltBody = Brand::NAME.' Order Invoice — '.(string) ($order['order_number'] ?? '').'. Total: '.$grandTotal.'.';
            $mail->send();

            return true;
        } catch (Throwable $e) {
            Log::error('Invoice email failed: '.$e->getMessage());

            return false;
        }
    }
}
