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
use Illuminate\Support\Facades\Mail;
use App\Services\ShippingService;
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

    public function test_all_international_shipping_is_billed_later(): void
    {
        Http::fake();
        $shipping = app(ComputeServerShippingCost::class);

        $this->assertSame(0.0, $shipping->handle('international', 'JP', 'dhl', 'DHL', 500));
        $this->assertSame(0.0, $shipping->handle('international', 'JP', 'pos', 'POS Indonesia', 500));
        $this->assertNull($shipping->handle('international', 'JP', 'jne', 'EMS', 500));
        Http::assertNothingSent();

        $this->assertTrue(ShippingService::isBilledLater(['country_code' => 'JP', 'shipping_cost' => 0]));
        $this->assertFalse(ShippingService::isBilledLater(['country_code' => 'JP', 'shipping_cost' => 25]));
        $this->assertFalse(ShippingService::isBilledLater(['country_code' => 'ID', 'shipping_cost' => 0]));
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

    public function test_rajaongkir_moves_to_the_backup_key_when_quota_is_gone(): void
    {
        config(['passion.rajaongkir.api_key' => 'first, second']);
        Http::fake(fn ($request) => $request->header('key')[0] === 'first'
            ? Http::response(['meta' => ['message' => 'Daily limit exceeded']], 429)
            : Http::response(['data' => [['service' => 'REG', 'cost' => 16000]]]));

        $this->assertSame(16000.0, app(ComputeServerShippingCost::class)->handle('domestic', '1', 'jne', 'REG', 1000));
        Http::assertSentCount(2);
    }

    public function test_signed_kasera_webhook_uses_payment_request_id(): void
    {
        config(['passion.kasera.webhook_secret' => 'whsec_local']);
        $number = 'ORD-HOOK-'.uniqid();
        $orderId = (int) DB::table('orders')->insertGetId([
            'order_number' => $number, 'full_name' => 'T', 'email' => 't@example.test',
            'payment_status' => 'pending', 'grand_total' => 1, 'kasera_payment_request_id' => 'payreq_new',
        ]);
        $send = function (string $type, string $status, string $requestId) use ($number): void {
            $body = json_encode(['type' => $type, 'data' => ['payment_request_id' => $requestId, 'external_id' => $number, 'status' => $status]]);
            $t = time();
            $this->call('POST', '/kasera-webhook.php', server: [
                'HTTP_KASERA_SIGNATURE_V1' => "t={$t},v1=".hash_hmac('sha256', "{$t}.{$body}", 'whsec_local'),
            ], content: $body)->assertOk();
        };
        $order = fn (): object => DB::table('orders')->where('id', $orderId)->first();

        // Tagihan lama yang kedaluwarsa tidak boleh mematikan tagihan yang lebih baru.
        $send('payment.expired', 'expired', 'payreq_old');
        $this->assertSame('pending', $order()->payment_status);

        Mail::fake();
        $send('payment.paid', 'succeeded', 'payreq_new');
        $this->assertSame('paid', $order()->payment_status);
        $this->assertSame('payreq_new', $order()->payment_reference);
    }
}
