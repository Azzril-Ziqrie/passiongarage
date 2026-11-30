<?php

declare(strict_types=1);

namespace App\Actions\Storefront;

use App\Models\EmailUnsubscribe;
use App\Services\CampaignMailService;

/**
 * Link "unsubscribe" di email kampanye (dulu unsubscribe.php). Token dicek dengan
 * CampaignMailService::unsubscribeToken() (sama dengan campaignUnsubscribeToken() lama, jadi link di email
 * yang sudah terkirim tetap berlaku). Email valid dicatat di email_unsubscribes (INSERT IGNORE).
 */
final readonly class UnsubscribeEmail
{
    public function __construct(
        private CampaignMailService $campaignMail,
    ) {}

    /** @return bool true kalau link valid dan email sudah dicatat berhenti berlangganan */
    public function handle(string $email, string $token): bool
    {
        $email = strtolower(trim($email));
        $valid = filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && hash_equals($this->campaignMail->unsubscribeToken($email), $token);

        if ($valid) {
            EmailUnsubscribe::query()->insertOrIgnore(['email' => $email]);
        }

        return $valid;
    }
}
