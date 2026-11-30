<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\SaveDiscountPayload;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/** Simpan persen diskon, jadwal mulai/selesai, dan status aktif diskon sebuah produk (dulu admin/set-diskon.php). */
final readonly class SaveProductDiscount
{
    public function handle(SaveDiscountPayload $payload): void
    {
        Product::query()
            ->whereKey($payload->productId)
            ->update($payload->toArray() + ['updated_at' => DB::raw('NOW()')]);
    }
}
