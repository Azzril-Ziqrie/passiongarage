<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Services\KaseraClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Verifikasi pembayaran Kasera saat browser pembeli kembali ke /?kasera_verify=1 (atau /index.php?…).
 * (dulu handleKaseraReturn() + helper di includes/kasera_return.php)
 *
 * Webhook Kasera bisa lebih dulu menandai order "paid" sebelum pembeli diarahkan balik;
 * karena itu order yang sudah paid tetap diarahkan ke pop-up sukses (tanpa verifikasi
 * ulang dan tanpa kirim email ulang).
 *
 * Status dicek memakai ID transaksi yang TERSIMPAN di order (bukan ?id= dari URL, yang bisa diisi
 * transaksi lain milik siapa saja), lewat KaseraClient::syncOrderStatus() — jalur yang sama dengan
 * webhook: MarkOrderPaid (potong stok, set processing, catat log) lalu kirim invoice sekali.
 *
 * Pemakaian di controller beranda (dulu `exit` dengan header Location):
 *   if ($redirect = $handleKaseraReturn->handle($request->query())) return $redirect;
 */
final readonly class HandleKaseraReturn
{
    public function __construct(
        private KaseraClient $kasera,
    ) {}

    /** @param array<string, mixed> $query query string request (kasera_verify, order) */
    public function handle(array $query): ?RedirectResponse
    {
        if ((string) ($query['kasera_verify'] ?? '') !== '1') {
            return null;
        }

        $orderNumber = trim((string) ($query['order'] ?? ''));
        if ($orderNumber === '') {
            return null;
        }

        $order = $this->findOrderByNumber($orderNumber);
        if (! $order) {
            return null;
        }

        if (strtolower((string) $order['payment_status']) === 'paid') {
            return $this->redirectToPaymentPopup($orderNumber, true);
        }

        // Belum paid: biarkan halaman render normal; webhook atau refresh berikutnya yang menuntaskan.
        if ($this->kasera->syncOrderStatus($order) === 'paid') {
            // Invoice dikirim oleh syncOrderStatus (sendInvoiceSafe); kegagalan email tercatat di log.
            return $this->redirectToPaymentPopup($orderNumber, true);
        }

        return null;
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
}
