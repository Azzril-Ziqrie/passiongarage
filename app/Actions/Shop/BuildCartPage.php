<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Services\CurrencyService;
use App\Support\Variants;
use Illuminate\Support\Facades\DB;

/**
 * Isi halaman cart (keranjang database milik pelanggan login), dulu bagian query di cart.php.
 * Harga baris selalu harga USD terkini dari produk (baris keranjang lama masih menyimpan harga rupiah).
 */
final readonly class BuildCartPage
{
    public function __construct(
        private CurrencyService $currency,
    ) {}

    /**
     * @return array{cartItems: array<int, array<string, mixed>>, cartTotal: float, cartCount: int}
     */
    public function handle(int $userId): array
    {
        $cartId = DB::table('carts')
            ->where('user_id', $userId)
            ->where('status', AddToCart::CART_STATUS_ACTIVE)
            ->value('id');

        $cartItems = [];
        $cartTotal = 0.0;
        $cartCount = 0;

        if ($cartId === null) {
            return compact('cartItems', 'cartTotal', 'cartCount');
        }

        $rows = DB::table('cart_items as ci')
            ->join('products as p', 'p.id', '=', 'ci.product_id')
            ->join('product_sizes as ps', 'ps.id', '=', 'ci.product_size_id')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->leftJoin('categories as cat', 'cat.id', '=', 'p.category_id')
            ->where('ci.cart_id', $cartId)
            ->orderByDesc('ci.id')
            ->get([
                'ci.id', 'ci.quantity', 'ci.price', 'p.price_idr', 'p.price_usd',
                'p.name', 'p.slug', 'p.thumbnail',
                DB::raw(Variants::sizeLabelSql() . ' AS size_name'),
                DB::raw("COALESCE(cat.name, 'Fashion') AS category_name"),
                DB::raw("COALESCE(cat.slug, 'fashion') AS category_slug"),
            ]);

        foreach ($rows as $row) {
            $item = (array) $row;
            $item['price'] = $this->currency->productBasePrice($item);
            $cartCount += (int) $item['quantity'];
            $cartTotal += (float) $item['price'] * (int) $item['quantity'];
            $cartItems[] = $item;
        }

        return compact('cartItems', 'cartTotal', 'cartCount');
    }
}
