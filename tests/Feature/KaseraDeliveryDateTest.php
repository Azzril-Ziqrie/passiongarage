<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\KaseraClient;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Kasera menolak (422) pembayaran di atas Rp1 juta tanpa delivery_date + delivery_terms_shown. */
final class KaseraDeliveryDateTest extends TestCase
{
    private function payload(int $total, string $createdAt): array
    {
        return app(KaseraClient::class)->buildPayload([
            'order_number' => 'ORD-1', 'full_name' => 'Budi', 'email' => 'budi@example.com', 'phone' => '08123456789',
            'grand_total' => $total, 'currency' => 'IDR', 'created_at' => $createdAt,
        ], 'qris');
    }

    public function test_large_payment_carries_delivery_date_in_wib(): void
    {
        Carbon::setTestNow('2026-12-25 18:00:00 UTC'); // sudah 26 Des di WIB

        $payload = $this->payload(1000001, '2026-12-26 01:00:00');

        $this->assertSame('2026-12-29', $payload['delivery_date']);
        $this->assertTrue($payload['delivery_terms_shown']);
    }

    public function test_old_order_never_gets_a_past_date(): void
    {
        Carbon::setTestNow('2026-12-25 03:00:00 UTC');

        $this->assertSame('2026-12-25', $this->payload(2000000, '2026-12-01 03:00:00')['delivery_date']);
    }

    public function test_invoice_page_shows_the_date_it_reports_to_kasera(): void
    {
        $payment = [
            'reference' => 'PAY-1', 'title' => 'Frame', 'status' => 'pending', 'shipping_method' => 'paxel',
            'amount_idr' => 2000000, 'currency' => 'IDR', 'source_currency' => 'IDR', 'source_amount' => 2000000,
            'payer_name' => '', 'payer_email' => '', 'notes' => '', 'created_at' => null, 'paid_at' => null,
        ];

        $html = view('pay.show', ['payment' => $payment, 'expired' => false, 'error' => '', 'deliveryDate' => '2026-12-28'])->render();

        $this->assertStringContainsString('28 December 2026', $html);
    }

    public function test_small_payment_is_unchanged(): void
    {
        $payload = $this->payload(1000000, '2026-12-25 03:00:00');

        $this->assertArrayNotHasKey('delivery_date', $payload);
        $this->assertArrayNotHasKey('delivery_terms_shown', $payload);
    }
}
