<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\DestinationSearchRequest;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;

/** GET /config/get-domestic-destinations.php?search=&limit=&offset= — tujuan domestik RajaOngkir; JS membaca result.raw.data. */
final class DomesticDestinationsController extends Controller
{
    public function __invoke(DestinationSearchRequest $request, ShippingService $shipping): JsonResponse
    {
        $payload = $request->payload();
        return ShippingService::json($shipping->domesticDestinationsResponse($payload->search, $payload->limit, $payload->offset));
    }
}
