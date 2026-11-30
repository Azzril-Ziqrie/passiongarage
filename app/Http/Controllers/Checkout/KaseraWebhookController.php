<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\HandleKaseraWebhook;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * POST /kasera-webhook.php — URL ini terdaftar di dashboard Kasera, jangan diubah. Tanpa CSRF (bootstrap/app.php).
 * Body mentah diteruskan apa adanya untuk verifikasi HMAC; header signature dibaca case-insensitive
 * (dulu $_SERVER['HTTP_KASERA_SIGNATURE_V1'] ?? getallheaders()[…]).
 */
final class KaseraWebhookController extends Controller
{
    public function __invoke(Request $request, HandleKaseraWebhook $handleWebhook): Response
    {
        return $handleWebhook->handle(
            $request->getContent(),
            (string) $request->headers->get('Kasera-Signature-V1', ''),
            (string) $request->headers->get('Kasera-Signature', ''),
        )->toResponse();
    }
}
