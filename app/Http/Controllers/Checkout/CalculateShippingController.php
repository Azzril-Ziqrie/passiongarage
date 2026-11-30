<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\CalculateShippingRequest;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;

/** POST /config/calculate-shipping.php — ongkir internasional via RajaOngkir (endpoint lama, tidak dipakai checkout saat ini). */
final class CalculateShippingController extends Controller
{
    public function __invoke(CalculateShippingRequest $request, ShippingService $shipping): JsonResponse
    {
        $payload = $request->payload();
        return ShippingService::json($shipping->calculateShippingResponse($payload->destination, $payload->courier, $payload->weight, $payload->price));
    }
}
