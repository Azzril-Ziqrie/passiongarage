<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Services\CampaignMailService;
use Illuminate\Contracts\View\View;

/** GET /admin/campaign-email (dulu admin/campaign-email.php). */
final class ShowCampaignEmailController
{
    public function __construct(
        private readonly CampaignMailService $campaign,
    ) {}

    public function __invoke(): View
    {
        return view('admin.content.campaign-email', [
            'recipientCount' => count($this->campaign->recipients()),
        ]);
    }
}
