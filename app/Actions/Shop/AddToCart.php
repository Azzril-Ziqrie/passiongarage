<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Actions\Analytics\TrackAnalyticsEvent;
use App\Actions\Shop\Results\JsonResult;
use App\Http\Payloads\Shop\AddToCartPayload;
use App\Services\CurrencyService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Tambah produk ke keranjang di database (dulu add-to-cart.php).
 * Pemilik cart: pelanggan login (carts.user_id dari session('user.id')) atau tamu
 * (carts.guest_token dari session('guest_token')).
 * Respons JSON sama persis: {success, message, cart_count} / {success:false, message} + 422.
 */
final readonly class AddToCart
{
    public const CART_STATUS_ACTIVE = 'active';
    public const CURRENCY = 'USD';
    public const DEFAULT_CATEGORY_SLUG = 'fashion';
    public const ONE_SIZE_NAMES = ['one size', 'onesize', 'default'];

    public function __construct(
        private ResolveGuestToken $resolveGuestToken,
        private CurrencyService $currency,
        private TrackAnalyticsEvent $trackAnalyticsEvent,
    ) {}

    public function handle(AddToCartPayload $payload): JsonResult
    {
        $userIdRaw = session(StartCustomerSession::SESSION_KEY . '.id');
        $userId = $userIdRaw !== null ? (int) $userIdRaw : null;
        $guestToken = $userId === null ? $this->resolveGuestToken->handle() : null;

        if ($payload->productId <= 0 || $payload->quantity <= 0) {
            return new JsonResult(422, ['success' => false, 'message' => 'Invalid cart request.']);
        }

        try {
            $product = $this->findProduct($payload->productId);
            $categorySlug = strtolower(trim((string) ($product['category_slug'] ?? self::DEFAULT_CATEGORY_SLUG)));
            $isFashion = $categorySlug === self::DEFAULT_CATEGORY_SLUG;

            $productSizeId = $payload->productSizeId;
            if ($productSizeId <= 0 && !$isFashion) {
                $productSizeId = $this->findOneSizeVariant($payload->productId);
            }
            if ($productSizeId <= 0) {
                throw new RuntimeException($isFashion ? 'Please select a size.' : 'Product stock is not configured yet.');
            }

            $productSize = DB::table('product_sizes as ps')
                ->join('sizes as s', 's.id', '=', 'ps.size_id')
                ->where('ps.id', $productSizeId)
                ->where('ps.product_id', $payload->productId)
                ->first(['ps.id', 'ps.product_id', 'ps.stock', 'ps.is_active', 's.name as size_name']);

            if ($productSize === null || (int) $productSize->is_active !== 1) {
                throw new RuntimeException($isFashion ? 'Selected size is not available.' : 'Product is not available.');
            }
            $stock = (int) $productSize->stock;
            if ($stock < $payload->quantity) {
                throw new RuntimeException('Not enough stock available.');
            }

            $price = $this->currency->productBasePrice($product);

            $cartCount = DB::transaction(function () use ($userId, $guestToken, $payload, $productSizeId, $stock, $price): int {
                $cartId = $this->findOrCreateCart($userId, $guestToken);
                $this->storeItem($cartId, $payload, $productSizeId, $stock, $price);

                return (int) DB::table('cart_items')->where('cart_id', $cartId)->sum('quantity');
            });

            $this->trackAnalyticsEvent->handle(
                TrackAnalyticsEvent::EVENT_ADD_TO_CART,
                (string) $product['name'],
                $payload->productId,
            );

            return new JsonResult(200, [
                'success'    => true,
                'message'    => 'Product added to cart.',
                'cart_count' => $cartCount,
            ]);
        } catch (QueryException $e) {
            // QueryException juga turunan RuntimeException: jangan tampilkan SQL ke pembeli.
            report($e);

            return new JsonResult(500, ['success' => false, 'message' => 'Could not add to cart. Please try again.']);
        } catch (Throwable $e) {
            return new JsonResult(422, ['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /** @return array<string, mixed> */
    private function findProduct(int $productId): array
    {
        $product = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->where('p.id', $productId)
            ->first([
                'p.id', 'p.name', 'p.price_idr', 'p.price_usd', 'p.is_active',
                DB::raw("COALESCE(c.slug, 'fashion') AS category_slug"),
            ]);

        if ($product === null || (int) $product->is_active !== 1) {
            throw new RuntimeException('Product is not available.');
        }
        return (array) $product;
    }

    /** Produk non-fashion tanpa pilihan ukuran: varian "One size" yang aktif & ada stok. */
    private function findOneSizeVariant(int $productId): int
    {
        return (int) DB::table('product_sizes as ps')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->where('ps.product_id', $productId)
            ->where('ps.is_active', 1)
            ->where('ps.stock', '>', 0)
            ->whereIn(DB::raw('LOWER(TRIM(s.name))'), self::ONE_SIZE_NAMES)
            ->orderBy('ps.id')
            ->value('ps.id');
    }

    private function findOrCreateCart(?int $userId, ?string $guestToken): int
    {
        $owner = $userId !== null ? ['user_id' => $userId] : ['guest_token' => $guestToken];

        $cartId = DB::table('carts')
            ->where($owner)
            ->where('status', self::CART_STATUS_ACTIVE)
            ->value('id');

        if ($cartId !== null) {
            return (int) $cartId;
        }
        return (int) DB::table('carts')->insertGetId($owner + ['status' => self::CART_STATUS_ACTIVE]);
    }

    private function storeItem(int $cartId, AddToCartPayload $payload, int $productSizeId, int $stock, float $price): void
    {
        $existing = DB::table('cart_items')
            ->where('cart_id', $cartId)
            ->where('product_size_id', $productSizeId)
            ->first(['id', 'quantity']);

        if ($existing === null) {
            DB::table('cart_items')->insert([
                'cart_id'         => $cartId,
                'product_id'      => $payload->productId,
                'product_size_id' => $productSizeId,
                'quantity'        => $payload->quantity,
                'price'           => $price,
                'currency'        => self::CURRENCY,
            ]);
            return;
        }

        $newQuantity = (int) $existing->quantity + $payload->quantity;
        if ($newQuantity > $stock) {
            throw new RuntimeException('Cart quantity exceeds available stock.');
        }

        DB::table('cart_items')->where('id', $existing->id)->update([
            'quantity' => $newQuantity,
            'price'    => $price,
            'currency' => self::CURRENCY,
        ]);
    }
}
