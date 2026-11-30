<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Catalog;

/** Satu kode promo yang dituju tombol Enable/Disable atau Delete. */
final readonly class PromoCodeIdPayload
{
    public function __construct(
        public int $id,
    ) {}
}
