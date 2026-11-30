<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\SubscribeToNewsletter;
use App\Http\Requests\Storefront\NewsletterRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * POST /newsletter (dan /newsletter.php). Jawaban selalu sama untuk email baru maupun yang sudah ada
 * (tidak membocorkan siapa yang berlangganan).
 */
final readonly class NewsletterController
{
    public const SUCCESS_MESSAGE = "Thanks, you're subscribed.";

    public function __construct(
        private SubscribeToNewsletter $subscribe,
    ) {}

    public function __invoke(NewsletterRequest $request): JsonResponse
    {
        $payload = $request->payload();

        // honeypot: kolom ini tersembunyi untuk manusia; bot biasanya mengisinya
        if ($payload->isBot) {
            return self::reply(200, true, self::SUCCESS_MESSAGE);
        }

        try {
            $this->subscribe->handle($payload);
        } catch (Throwable $e) {
            Log::error('[newsletter] ' . $e->getMessage());
            return self::reply(500, false, 'Something went wrong. Please try again.');
        }

        return self::reply(200, true, self::SUCCESS_MESSAGE);
    }

    public static function reply(int $status, bool $ok, string $message): JsonResponse
    {
        return response()->json(['success' => $ok, 'message' => $message], $status);
    }
}
