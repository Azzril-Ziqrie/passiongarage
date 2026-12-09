<?php

declare(strict_types=1);

namespace App\Actions\CustomPayments;

use App\Services\KaseraClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Cadangan webhook: tanya Kasera status tagihan link pembayaran ini (maks 1x / 10 detik). @return string paid|pending|expired */
final readonly class SyncKaseraCustomPayment
{
    private const FAILED = ['expired', 'failed', 'cancelled', 'canceled', 'rejected'];

    public function __construct(
        private KaseraClient $kasera,
        private MarkCustomPaymentPaid $markPaid,
    ) {}

    /** @param array<string, mixed> $payment */
    public function handle(array $payment): string
    {
        if (($payment['status'] ?? '') === 'paid') {
            return 'paid';
        }
        $prid = (string) ($payment['kasera_payment_request_id'] ?? '');
        if ($prid === '') {
            return 'pending';
        }
        if (! Cache::add('kasera-sync-cp-'.md5((string) $payment['reference']), 1, 10)) {
            return 'pending';
        }
        try {
            $status = strtolower((string) ($this->kasera->getTransaction($prid)['status'] ?? ''));
            if ($this->kasera->isPaidStatus($status)) {
                $this->markPaid->handle((string) $payment['reference'], 'kasera_pay');

                return 'paid';
            }
            if (in_array($status, self::FAILED, true)) {
                return 'expired';
            }
        } catch (Throwable $e) {
            Log::error('[kasera] custom payment sync failed '.$payment['reference'].': '.$e->getMessage());
        }

        return 'pending';
    }
}
