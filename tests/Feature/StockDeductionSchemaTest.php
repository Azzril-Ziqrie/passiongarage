<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Orders\MarkOrderPaid;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Database live: product_sizes tidak punya kolom updated_at. Pelunasan order harus tetap jalan. */
final class StockDeductionSchemaTest extends TestCase
{
    public function test_order_is_paid_and_stock_deducted_without_product_sizes_updated_at(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::connection()->getPdo()->sqliteCreateFunction('NOW', static fn (): string => date('Y-m-d H:i:s'));

        Schema::create('product_sizes', static function ($t): void {
            $t->id();
            $t->integer('stock');
            $t->boolean('is_active');
        });
        Schema::create('orders', static function ($t): void {
            $t->id();
            foreach (['order_number', 'payment_status', 'fulfillment_status', 'payment_provider', 'payment_reference', 'updated_at'] as $column) {
                $t->string($column)->nullable();
            }
        });
        Schema::create('order_items', static function ($t): void {
            $t->id();
            $t->integer('order_id');
            $t->integer('product_size_id');
            $t->integer('quantity');
            $t->string('product_name');
            $t->string('size_name')->nullable();
        });
        Schema::create('order_status_logs', static function ($t): void {
            $t->id();
            $t->integer('order_id');
            foreach (['status_type', 'status_value', 'notes'] as $column) {
                $t->string($column);
            }
        });
        DB::table('product_sizes')->insert(['id' => 1, 'stock' => 2, 'is_active' => 1]);
        DB::table('orders')->insert(['id' => 1, 'order_number' => 'ORD-1', 'payment_status' => 'pending']);
        DB::table('order_items')->insert(['order_id' => 1, 'product_size_id' => 1, 'quantity' => 1, 'product_name' => 'Kacamata']);

        $result = app(MarkOrderPaid::class)->handle(1, 'paypal', 'REF-1', 'test');

        $this->assertSame([], $result['warnings']);
        $this->assertSame(1, (int) DB::table('product_sizes')->value('stock'));
        $this->assertSame('paid', DB::table('orders')->value('payment_status'));
    }
}
