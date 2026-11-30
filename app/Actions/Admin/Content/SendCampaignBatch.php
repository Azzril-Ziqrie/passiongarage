<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Http\Payloads\Admin\Content\CampaignBatchPayload;
use App\Services\CampaignMailService;

/**
 * Kirim satu batch kampanye email (BATCH_SIZE penerima mulai $offset). Browser memanggil berulang
 * sampai 'done'. (dulu blok POST di admin/campaign-email.php)
 */
final readonly class SendCampaignBatch
{
    private const TIME_LIMIT_SECONDS = 120;

    public function __construct(
        private CampaignMailService $campaign,
    ) {}

    /** @return array{sent: int, failed: string[], next: int, total: int, done: bool} */
    public function handle(CampaignBatchPayload $payload): array
    {
        set_time_limit(self::TIME_LIMIT_SECONDS);

        $recipients = $this->campaign->recipients();
        $batch  = array_slice($recipients, $payload->offset, CampaignMailService::BATCH_SIZE);
        $result = $this->campaign->sendBatch($batch, $payload->subject, $payload->message);
        $next   = $payload->offset + count($batch);

        return $result + [
            'next'  => $next,
            'total' => count($recipients),
            'done'  => $next >= count($recipients),
        ];
    }
}
