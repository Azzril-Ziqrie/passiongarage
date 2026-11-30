<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\DestinationSearchRequest;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;

/** GET /config/get-international-destinations.php?search=&limit=&offset= — tujuan internasional RajaOngkir (tidak dipakai checkout saat ini). */
final class InternationalDestinationsController extends Controller
{
    public function __invoke(DestinationSearchRequest $request, ShippingService $shipping): JsonResponse
    {
        $payload = $request->payload();
        return ShippingService::json($shipping->internationalDestinationsResponse($payload->search, $payload->limit, $payload->offset));
    }
}
