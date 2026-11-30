<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\SavePromoCodePayload;
use App\Models\PromoCode;
use Illuminate\Database\QueryException;

/** Insert / update kode promo. Kode ganda (unique) → pesan "That code already exists.". */
final readonly class SavePromoCode
{
    /** SQLSTATE pelanggaran constraint (unique) di MySQL. */
    private const INTEGRITY_VIOLATION = '23000';

    public function handle(SavePromoCodePayload $payload): void
    {
        try {
            if ($payload->id > 0) {
                PromoCode::query()->whereKey($payload->id)->update($payload->toArray());

                return;
            }

            PromoCode::query()->insert($payload->toArray());
        } catch (QueryException $e) {
            throw $this->failure($e);
        }
    }

    private function failure(QueryException $e): CatalogActionException
    {
        $message = (string) $e->getCode() === self::INTEGRITY_VIOLATION
            ? 'That code already exists.'
            : 'Could not save: ' . $e->getMessage();

        return new CatalogActionException($message, 0, $e);
    }
}
