<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Support\Variants;
use Illuminate\Support\Facades\DB;

/**
 * Satu varian (product_size) aktif dari produk aktif, lengkap dengan data harga & label ukuran.
 * Dengan $slug: produk harus cocok dengan slug itu (dulu getProductSizeRow()); tanpa slug: cari per id saja
 * (dulu getProductSizeById()). null kalau tidak ada atau varian nonaktif.
 */
final readonly class FindCheckoutProductSize
{
    /** @return array<string, mixed>|null */
    public function handle(int $productSizeId, ?string $slug = null): ?array
    {
        $query = DB::table('product_sizes as ps')
            ->join('products as p', 'p.id', '=', 'ps.product_id')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->selectRaw(
                'p.id AS product_id, p.name, p.slug, p.thumbnail, p.price_idr, p.price_usd, p.weight_gram,
                 p.discount_percent, p.discount_start_at, p.discount_end_at, p.is_discount_active,
                 COALESCE(c.slug,\'fashion\') AS category_slug,
                 ps.id AS product_size_id, ps.stock, ps.is_active, ' . Variants::sizeLabelSql() . ' AS size_name'
            )
            ->where('ps.id', $productSizeId)
            ->where('p.is_active', 1);

        if ($slug !== null) {
            $query->where('p.slug', $slug);
        }

        $row = $query->first();
        if ($row === null || (int) $row->is_active !== 1) {
            return null;
        }
        return (array) $row;
    }
}
