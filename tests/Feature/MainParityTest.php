<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Admin\Catalog\SaveProduct;
use App\Actions\Orders\HandleKaseraReturn;
use App\Http\Payloads\Admin\Catalog\SaveProductPayload;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Perilaku yang dibawa dari versi PHP native (branch main) setelah port:
 * admin buat password pertama dari halaman login tanpa kunci "Too many attempts",
 * kategori tanpa ukuran disimpan sebagai satu baris "One Size",
 * dan return Kasera tidak mempercayai ?id= dari URL.
 * Berjalan di database lokal; semua perubahan di-rollback.
 */
final class MainParityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_create_first_password_from_login_page(): void
    {
        DB::table('admin_settings')->where('setting_key', 'password_hash')->delete();

        $this->get('/admin/login')->assertOk()->assertSee('Create password');

        $this->post('/admin/login', ['new_password' => 'short', 'confirm_password' => 'short'])
            ->assertRedirect()->assertSessionHas('error', 'Password must be at least 8 characters.');

        $this->post('/admin/login', ['new_password' => 'garage-secret-1', 'confirm_password' => 'garage-secret-1'])
            ->assertRedirect(url('admin/dashboard'));

        $hash = (string) DB::table('admin_settings')->where('setting_key', 'password_hash')->value('setting_value');
        $this->assertTrue(password_verify('garage-secret-1', $hash));
    }

    public function test_wrong_admin_password_never_locks_login(): void
    {
        DB::table('admin_settings')->upsert(
            [['setting_key' => 'password_hash', 'setting_value' => password_hash('right-password', PASSWORD_DEFAULT)]],
            ['setting_key'],
            ['setting_value'],
        );

        for ($i = 0; $i < 6; $i++) {
            $this->post('/admin/login', ['password' => 'wrong'])->assertSessionHas('error', 'Incorrect password.');
        }

        $this->post('/admin/login', ['password' => 'right-password'])->assertRedirect(url('admin/dashboard'));
    }

    public function test_product_in_category_without_sizes_is_saved_as_one_size(): void
    {
        $categoryId = (int) DB::table('categories')->insertGetId(['name' => 'Test No Size', 'slug' => 'test-no-size', 'has_size' => 0]);
        $productId = (int) DB::table('products')->insertGetId([
            'category_id' => $categoryId, 'name' => 'Test Frame', 'slug' => 'test-frame-parity',
            'thumbnail' => 'assets/images/products/x.jpg', 'price_usd' => 10, 'weight_gram' => 100,
        ]);

        app(SaveProduct::class)->handle(new SaveProductPayload(
            productId: $productId, name: 'Test Frame', slug: 'test-frame-parity', categoryId: $categoryId,
            description: '', composition: '', care: '', priceUsd: 10, weightGram: 100, isActive: true, isNew: false,
            thumbnail: null, sizeChart: null, detailImages: [], deleteImageIds: [],
            // Baris ukuran dari form harus diabaikan untuk kategori tanpa ukuran.
            variants: [['size_id' => 1, 'stock' => 99, 'is_active' => true]],
            oneSizeStock: 7,
        ));

        $rows = DB::table('product_sizes as ps')->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->where('ps.product_id', $productId)->get(['s.name', 'ps.stock', 'ps.is_active']);

        $this->assertCount(1, $rows);
        $this->assertSame('one size', strtolower((string) $rows[0]->name));
        $this->assertSame(7, (int) $rows[0]->stock);
        $this->assertSame(1, (int) $rows[0]->is_active);
    }

    public function test_kasera_return_ignores_transaction_id_from_url(): void
    {
        // Order tanpa ID transaksi tersimpan: ?id= di URL tidak boleh dipakai untuk menandai lunas.
        $orderId = (int) DB::table('orders')->insertGetId([
            'order_number' => 'TEST-KASERA-RETURN', 'full_name' => 'Test', 'email' => 't@example.com',
            'payment_status' => 'pending', 'grand_total' => 100,
        ]);

        $redirect = app(HandleKaseraReturn::class)->handle([
            'kasera_verify' => '1', 'order' => 'TEST-KASERA-RETURN', 'id' => 'someone-elses-paid-transaction',
        ]);

        $this->assertNull($redirect);
        $this->assertSame('pending', DB::table('orders')->where('id', $orderId)->value('payment_status'));
    }
}
