<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Services\CurrencyService;
use App\Support\Pricing;
use App\Support\Variants;
use Illuminate\Support\Facades\DB;

/**
 * Barang yang akan di-checkout, sesuai mode:
 *   buy_now → session buy_now (dulu getBuyNowItemsFromSession())
 *   member  → keranjang aktif di tabel carts/cart_items (dulu getMemberCartItems())
 *   guest   → session guest_cart (dulu getGuestCartItemsFromSession())
 * Setiap baris: cart_item_id, product_id, product_size_id, name, slug, thumbnail, size_name, category_slug,
 * quantity, price, currency, line_total, stock, weight_gram.
 */
final readonly class LoadCheckoutItems
{
    public function __construct(
        private FindCheckoutProductSize $findProductSize,
        private Pricing $pricing,
    ) {}

    /** @return list<array<string, mixed>> */
    public function handle(CheckoutMode $mode, ?int $userId): array
    {
        return match (true) {
            $mode === CheckoutMode::BuyNow => $this->buyNowItems(),
            $userId !== null => $this->memberItems($userId),
            default => $this->guestItems(),
        };
    }

    /** @return list<array<string, mixed>> */
    private function guestItems(): array
    {
        $sessionCart = session('guest_cart', []);
        if (!is_array($sessionCart) || !$sessionCart) {
            return [];
        }

        $items = [];
        foreach ($sessionCart as $sessionItem) {
            $slug = trim((string) ($sessionItem['slug'] ?? ''));
            $productSizeId = (int) ($sessionItem['product_size_id'] ?? 0);
            $quantity = (int) ($sessionItem['quantity'] ?? 0);
            if ($slug === '' || $productSizeId <= 0 || $quantity <= 0) {
                continue;
            }
            $row = $this->findProductSize->handle($productSizeId, $slug);
            if (!$row || (int) $row['stock'] <= 0) {
                continue;
            }
            $items[] = $this->itemFromRow($row, min($quantity, (int) $row['stock']));
        }
        return $items;
    }

    /** @return list<array<string, mixed>> */
    private function buyNowItems(): array
    {
        $buyNow = session('buy_now', []);
        if (!is_array($buyNow) || !$buyNow) {
            return [];
        }
        $productId = (int) ($buyNow['product_id'] ?? 0);
        $productSizeId = (int) ($buyNow['product_size_id'] ?? 0);
        $quantity = (int) ($buyNow['quantity'] ?? 0);
        if ($productId <= 0 || $productSizeId <= 0 || $quantity <= 0) {
            return [];
        }
        $row = $this->findProductSize->handle($productSizeId);
        if (!$row || (int) $row['product_id'] !== $productId || (int) $row['stock'] <= 0) {
            return [];
        }
        $quantity = min($quantity, (int) $row['stock']);
        session()->put('buy_now.quantity', $quantity);

        return [$this->itemFromRow($row, $quantity)];
    }

    /** @return list<array<string, mixed>> */
    private function memberItems(int $userId): array
    {
        $cartId = DB::table('carts')->where('user_id', $userId)->where('status', 'active')->value('id');
        if ($cartId === null) {
            return [];
        }

        $rows = DB::table('cart_items as ci')
            ->join('products as p', 'p.id', '=', 'ci.product_id')
            ->leftJoin('product_sizes as ps', 'ps.id', '=', 'ci.product_size_id')
            ->leftJoin('sizes as s', 's.id', '=', 'ps.size_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->selectRaw(
                'ci.id AS cart_item_id, ci.product_id, ci.product_size_id, ci.quantity,
                 p.name, p.slug, p.thumbnail, p.price_idr, p.price_usd, p.weight_gram,
                 p.discount_percent, p.discount_start_at, p.discount_end_at, p.is_discount_active,
                 ' . Variants::sizeLabelSql() . ' AS size_name, COALESCE(c.slug,\'fashion\') AS category_slug,
                 ps.stock'
            )
            ->where('ci.cart_id', $cartId)
            ->orderByDesc('ci.id')
            ->get();

        $items = [];
        foreach ($rows as $row) {
            $item = (array) $row;
            $price = $this->pricing->finalPrice($item);
            $item['line_total'] = $price * (int) $item['quantity'];
            $item['currency'] = CurrencyService::BASE_CURRENCY;
            $item['price'] = $price;
            $item['stock'] = (int) $item['stock'];
            $items[] = $item;
        }
        return $items;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function itemFromRow(array $row, int $quantity): array
    {
        $price = $this->pricing->finalPrice($row);
        return [
            'cart_item_id' => null,
            'product_id' => (int) $row['product_id'],
            'product_size_id' => (int) $row['product_size_id'],
            'name' => $row['name'],
            'slug' => $row['slug'],
            'thumbnail' => $row['thumbnail'],
            'size_name' => $row['size_name'],
            'category_slug' => $row['category_slug'] ?? 'fashion',
            'quantity' => $quantity,
            'price' => $price,
            'currency' => CurrencyService::BASE_CURRENCY,
            'line_total' => $price * $quantity,
            'stock' => (int) $row['stock'],
            'weight_gram' => (int) $row['weight_gram'],
        ];
    }
}
