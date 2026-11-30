<?php

declare(strict_types=1);

namespace App\Actions\Storefront;

use App\Http\Payloads\Storefront\NewsletterPayload;
use App\Models\NewsletterSubscriber;

/**
 * Simpan email ke newsletter_subscribers (INSERT IGNORE: email yang sudah ada tidak error).
 */
final readonly class SubscribeToNewsletter
{
    public function handle(NewsletterPayload $payload): void
    {
        NewsletterSubscriber::query()->insertOrIgnore($payload->toArray());
    }
}
