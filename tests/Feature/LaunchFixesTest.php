<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Checkout\ComputeServerShippingCost;
use App\Actions\Checkout\ValidateCheckoutStock;
use App\Actions\Shop\StartCustomerSession;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/** Perbaikan pra-launching. Berjalan di database lokal; semua perubahan di-rollback. */
final class LaunchFixesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function variant(): array
    {
        $suffix = uniqid();
        $categoryId = DB::table('categories')->insertGetId(['name' => "T {$suffix}", 'slug' => "t-{$suffix}"]);
        $productId = DB::table('products')->insertGetId([
            'category_id' => $categoryId, 'name' => 'T', 'slug' => "p-{$suffix}", 'price_usd' => 10, 'price_idr' => 100000, 'is_active' => 1,
        ]);
        $sizeId = DB::table('sizes')->value('id') ?? DB::table('sizes')->insertGetId(['name' => 'M']);
        $productSizeId = DB::table('product_sizes')->insertGetId([
            'product_id' => $productId, 'size_id' => $sizeId, 'stock' => 3, 'is_active' => 1,
        ]);

        return [(int) $productId, (int) $productSizeId, "p-{$suffix}"];
    }

    public function test_member_database_cart_follows_the_side_panel(): void
    {
        [$productId, $productSizeId, $slug] = $this->variant();
        $userId = (int) DB::table('users')->insertGetId(['full_name' => 'T', 'email' => uniqid().'@example.test', 'password' => 'x']);
        $session = [StartCustomerSession::SESSION_KEY => ['id' => $userId]];
        $item = ['id' => $productId, 'size_id' => $productSizeId, 'slug' => $slug, 'qty' => 2];
        $quantity = fn (): int => (int) DB::table('cart_items')
            ->join('carts', 'carts.id', '=', 'cart_items.cart_id')->where('carts.user_id', $userId)->sum('quantity');

        $this->withSession($session)->post('/sync-cart', ['cart_data' => json_encode([$item])])->assertJson(['success' => true]);
        $this->assertSame(2, $quantity());

        $this->withSession($session)->post('/sync-cart', ['cart_data' => '[]'])->assertJson(['success' => true]);
        $this->assertSame(0, $quantity());
    }

    public function test_duplicate_lines_cannot_exceed_stock(): void
    {
        [, $productSizeId] = $this->variant();
        $line = ['product_size_id' => $productSizeId, 'quantity' => 2, 'name' => 'T'];

        $this->expectException(RuntimeException::class);
        app(ValidateCheckoutStock::class)->handle([$line, $line]);
    }

    public function test_dhl_shipping_is_billed_later(): void
    {
        Http::fake();
        $shipping = app(\App\Actions\Checkout\ComputeServerShippingCost::class);

        $this->assertSame(0.0, $shipping->handle('international', 'JP', 'dhl', 'DHL', 500));
        $this->assertNull($shipping->handle('international', 'JP', 'jne', 'EMS', 500));
        Http::assertNothingSent();
    }

    public function test_international_shipping_uses_rajaongkir_rates(): void
    {
        Cache::flush();
        Http::fake([
            '*/destination/international-destination*' => Http::response(['data' => [['country_id' => '108', 'country_name' => 'Japan']]]),
            '*/calculate/international-cost' => Http::response(['data' => [['service' => 'EMS', 'cost' => 350000, 'currency' => 'IDR']]]),
            '*' => Http::response([], 500),
        ]);

        $shipping = app(ComputeServerShippingCost::class);
        $this->assertSame(350000.0, $shipping->handle('international', 'JP', 'pos', 'EMS', 500));
        $this->assertNull($shipping->handle('international', 'JP', 'pos', 'Shipping', 500));
        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/calculate/international-cost')
            && (int) $request['destination'] === 108 && (int) $request['weight'] === 500);
    }

    public function test_cheapest_rate_is_reported_for_free_shipping(): void
    {
        Http::fake(['*/calculate/domestic-cost' => Http::response(['data' => [
            ['service' => 'REG', 'cost' => 20000], ['service' => 'YES', 'cost' => 45000],
        ]])]);

        $cost = app(ComputeServerShippingCost::class)->handle('domestic', '1', 'jne', 'YES', 500, $cheapest);

        $this->assertSame(45000.0, $cost);
        $this->assertSame(20000.0, $cheapest);
    }

    public function test_rajaongkir_answers_are_reused_and_survive_an_exhausted_quota(): void
    {
        Cache::flush();
        Http::fakeSequence()
            ->push(['data' => [['service' => 'REG', 'cost' => 16000]]])
            ->push(['meta' => ['message' => 'limit']], 429);
        $shipping = app(ComputeServerShippingCost::class);
        $cost = fn (): ?float => $shipping->handle('domestic', '1', 'jne', 'REG', 1000);

        $this->assertSame(16000.0, $cost());
        $this->assertSame(16000.0, $cost());
        Http::assertSentCount(1);

        $this->travel(25)->hours();
        $this->assertSame(16000.0, $cost());
        Http::assertSentCount(2);
    }
}
