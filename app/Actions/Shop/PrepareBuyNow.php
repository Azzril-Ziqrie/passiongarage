<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Actions\Shop\Results\BuyNowResult;
use App\Http\Payloads\Shop\BuyNowPayload;
use Illuminate\Support\Facades\DB;

/**
 * "Buy now" (dulu buy-now.php): pilih varian, batasi jumlah ke stok, simpan di session('buy_now'),
 * lalu checkout membaca sesi itu lewat checkout?mode=buy_now.
 */
final readonly class PrepareBuyNow
{
    public const SESSION_KEY = 'buy_now';
    /** Nilai 'redirect' di JSON — string lama dipertahankan (URL .php dialihkan 301 ke versi tanpa ekstensi). */
    public const JSON_CHECKOUT_REDIRECT = 'checkout.php?mode=buy_now';
    /** Tujuan redirect browser (request non-AJAX), relatif ke root situs. */
    public const CHECKOUT_REDIRECT = 'checkout?mode=buy_now';
    public const HOME_REDIRECT = '/';
    public const DEFAULT_CATEGORY_SLUG = 'fashion';

    public function handle(BuyNowPayload $payload): BuyNowResult
    {
        if ($payload->productId <= 0) {
            return $this->fail('Invalid product.', 422, self::HOME_REDIRECT);
        }

        $product = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->where('p.id', $payload->productId)
            ->first(['p.id', 'p.name', 'p.slug', 'p.is_active', DB::raw("COALESCE(c.slug, 'fashion') AS category_slug")]);

        if ($product === null || (int) $product->is_active !== 1) {
            return $this->fail('Product is not available.', 404, self::HOME_REDIRECT);
        }

        $productPage = 'product?slug=' . urlencode((string) $product->slug);
        $isFashion = strtolower((string) ($product->category_slug ?? self::DEFAULT_CATEGORY_SLUG)) === self::DEFAULT_CATEGORY_SLUG;

        $productSizeId = $payload->productSizeId;
        if ($productSizeId <= 0) {
            if ($isFashion) {
                return $this->fail('Please select a size first.', 422, $productPage);
            }
            $productSizeId = $this->findDefaultVariant($payload->productId);
        }
        if ($productSizeId <= 0) {
            return $this->fail('This product has no available stock.', 422, $productPage);
        }

        $size = DB::table('product_sizes as ps')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->where('ps.id', $productSizeId)
            ->where('ps.product_id', $payload->productId)
            ->first(['ps.id', 'ps.product_id', 'ps.stock', 'ps.is_active', 's.name as size_name']);

        if ($size === null || (int) $size->is_active !== 1) {
            return $this->fail('Selected option is not available.', 422, $productPage);
        }

        $stock = (int) $size->stock;
        if ($stock <= 0) {
            return $this->fail('This product is sold out.', 422, $productPage);
        }

        $quantity = min($payload->quantity, $stock);

        session([self::SESSION_KEY => [
            'product_id'      => $payload->productId,
            'product_size_id' => $productSizeId,
            'quantity'        => $quantity,
            'currency'        => 'USD',
            'created_at'      => time(),
        ]]);

        return new BuyNowResult(
            success: true,
            message: 'Checkout is ready.',
            status: 200,
            redirect: self::CHECKOUT_REDIRECT,
            extra: [
                'redirect'        => self::JSON_CHECKOUT_REDIRECT,
                'product_size_id' => $productSizeId,
                'quantity'        => $quantity,
            ],
        );
    }

    /** Produk non-fashion: varian aktif ber-stok, "One size" didahulukan. */
    private function findDefaultVariant(int $productId): int
    {
        return (int) DB::table('product_sizes as ps')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->where('ps.product_id', $productId)
            ->where('ps.is_active', 1)
            ->where('ps.stock', '>', 0)
            ->orderByRaw("CASE WHEN LOWER(s.name) IN ('one size', 'onesize', 'default') THEN 0 ELSE 1 END")
            ->orderBy('s.sort_order')
            ->orderBy('s.name')
            ->orderBy('ps.id')
            ->value('ps.id');
    }

    private function fail(string $message, int $status, string $redirect): BuyNowResult
    {
        return new BuyNowResult(success: false, message: $message, status: $status, redirect: $redirect);
    }
}
