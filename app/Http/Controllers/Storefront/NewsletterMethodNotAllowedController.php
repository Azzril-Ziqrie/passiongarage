<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use Illuminate\Http\JsonResponse;

/** GET /newsletter: versi lama membalas 405 JSON untuk metode selain POST. */
final readonly class NewsletterMethodNotAllowedController
{
    public function __invoke(): JsonResponse
    {
        return NewsletterController::reply(405, false, 'Method not allowed.');
    }
}
