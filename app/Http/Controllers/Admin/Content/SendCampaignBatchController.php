<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\SendCampaignBatch;
use App\Http\Requests\Admin\Content\SendCampaignBatchRequest;
use Illuminate\Http\JsonResponse;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * POST /admin/campaign-email — kirim satu batch (AJAX). Balasan JSON:
 * {sent, failed[], next, total, done} atau {error}.
 */
final class SendCampaignBatchController
{
    public function __construct(
        private readonly SendCampaignBatch $sendBatch,
    ) {}

    public function __invoke(SendCampaignBatchRequest $request): JsonResponse
    {
        if (!class_exists(PHPMailer::class)) {
            return response()->json(['error' => 'PHPMailer is not installed.']);
        }

        return response()->json($this->sendBatch->handle($request->payload()));
    }
}
