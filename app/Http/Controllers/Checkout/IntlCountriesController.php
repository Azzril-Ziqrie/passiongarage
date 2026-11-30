<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\DestinationSearchRequest;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;

/** GET /config/get-intl-countries.php?search=&limit= — negara tujuan (daftar statis), bentuk {success, raw: {data: [...]}}. */
final class IntlCountriesController extends Controller
{
    public function __invoke(DestinationSearchRequest $request, ShippingService $shipping): JsonResponse
    {
        $payload = $request->payload();
        return ShippingService::json($shipping->intlCountriesResponse($payload->search, $payload->limit));
    }
}
