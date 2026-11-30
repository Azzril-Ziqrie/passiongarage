<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkout;

use App\Http\Payloads\Checkout\DestinationSearchPayload;

/** GET /config/get-*-destinations.php & /config/get-intl-countries.php (?search=&limit=&offset=). */
final class DestinationSearchRequest extends CheckoutFormRequest
{
    public function payload(): DestinationSearchPayload
    {
        $query = $this->query->all();
        $limit = is_scalar($query['limit'] ?? null) ? (int) $query['limit'] : DestinationSearchPayload::DEFAULT_LIMIT;
        $offset = is_scalar($query['offset'] ?? null) ? (int) $query['offset'] : 0;

        return new DestinationSearchPayload(
            search: $this->queryString('search'),
            limit: $limit <= 0 ? DestinationSearchPayload::DEFAULT_LIMIT : $limit,
            offset: $offset,
        );
    }
}
