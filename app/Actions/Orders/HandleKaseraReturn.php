<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Services\KaseraClient;
use App\Services\MailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Verifikasi pembayaran Kasera saat browser pembeli kembali ke /?kasera_verify=1 (atau /index.php?…).
 * (dulu handleKaseraReturn() + helper di includes/kasera_return.php)
 *
 * Webhook Kasera bisa lebih dulu menandai order "paid" sebelum pembeli diarahkan balik;
 * karena itu order yang sudah paid tetap diarahkan ke pop-up sukses (tanpa verifikasi
 * ulang dan tanpa kirim email ulang).
 *
 * Pemakaian di controller beranda (dulu `exit` dengan header Location):
 *   if ($redirect = $handleKaseraReturn->handle($request->query())) return $redirect;
 */
final readonly class HandleKaseraReturn
{
    public const PAID_STATUSES = ['succeeded', 'paid'];

    public function __construct(
        private KaseraClient $kasera,
        private MailService $mail,
    ) {}

    /** @param array<string, mixed> $query query string request (kasera_verify, order, id) */
    public function handle(array $query): ?RedirectResponse
    {
        if ((string) ($query['kasera_verify'] ?? '') !== '1') {
            return null;
        }

        $orderNumber = trim((string) ($query['order'] ?? ''));
        $paymentRequestId = trim((string) ($query['id'] ?? ''));
        if ($orderNumber === '' || $paymentRequestId === '') {
            return null;
        }

        $order = $this->findOrderByNumber($orderNumber);
        if (! $order) {
            return null;
        }

        if ($order['payment_status'] === 'paid') {
            return $this->redirectToPaymentPopup($orderNumber, true);
        }

        try {
            $transaction = $this->kasera->getTransaction($paymentRequestId);
            $status = strtolower((string) ($transaction['status'] ?? ''));

            // Belum paid: biarkan halaman render normal; webhook atau refresh berikutnya yang menuntaskan.
            if (! in_array($status, self::PAID_STATUSES, true)) {
                return null;
            }

            $wasJustPaid = $this->markOrderPaid($order);
            $emailSent = $wasJustPaid ? $this->mail->sendInvoiceEmail($order) : true;

            return $this->redirectToPaymentPopup($orderNumber, $emailSent);
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('[kasera index verify] failed: '.$e->getMessage());

            return null;
        }
    }

    public function redirectToPaymentPopup(string $orderNumber, bool $emailSent): RedirectResponse
    {
        return redirect(url('/?payment_uploaded=1&invoice_email='.($emailSent ? 'sent' : 'failed').'&order='.urlencode($orderNumber)));
    }

    /** @return array<string, mixed>|null */
    public function findOrderByNumber(string $orderNumber): ?array
    {
        $row = DB::table('orders')->where('order_number', $orderNumber)->first();

        return $row ? (array) $row : null;
    }

    /** Tandai order paid. Return true hanya kalau baris benar-benar berubah (bukan double-process). */
    public function markOrderPaid(array $order): bool
    {
        DB::beginTransaction();

        $wasJustPaid = DB::update(
            'UPDATE orders SET payment_status = ?, updated_at = NOW() WHERE id = ?',
            ['paid', $order['id']]
        ) > 0;

        if ($wasJustPaid) {
            DB::table('order_status_logs')->insert([
                'order_id' => $order['id'],
                'status_type' => 'payment',
                'status_value' => 'paid',
                'notes' => 'Verified via Kasera return redirect on index.',
            ]);
        }

        DB::commit();

        return $wasJustPaid;
    }
}
