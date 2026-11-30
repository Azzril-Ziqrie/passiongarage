<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\Catalog\CategoriesPageController;
use App\Http\Controllers\Admin\Catalog\DeleteCategoryController;
use App\Http\Controllers\Admin\Catalog\DeleteProductController;
use App\Http\Controllers\Admin\Catalog\DeletePromoCodeController;
use App\Http\Controllers\Admin\Catalog\DiscountPageController;
use App\Http\Controllers\Admin\Catalog\ProductManagerPageController;
use App\Http\Controllers\Admin\Catalog\ProductSortPageController;
use App\Http\Controllers\Admin\Catalog\PromoCodesPageController;
use App\Http\Controllers\Admin\Catalog\SaveDiscountController;
use App\Http\Controllers\Admin\Catalog\SaveProductController;
use App\Http\Controllers\Admin\Catalog\SavePromoCodeController;
use App\Http\Controllers\Admin\Catalog\SizesPageController;
use App\Http\Controllers\Admin\Catalog\StoreCategoryController;
use App\Http\Controllers\Admin\Catalog\StoreCustomSizeController;
use App\Http\Controllers\Admin\Catalog\TogglePromoCodeController;
use App\Http\Controllers\Admin\Catalog\UpdateCategoryController;
use App\Http\Controllers\Admin\Catalog\UpdateProductSizesController;
use App\Http\Controllers\Admin\Catalog\UpdateProductSortController;
use Illuminate\Support\Facades\Route;

/*
| Admin katalog: produk, urutan produk, kategori, ukuran & stok, diskon, kode promo.
| URL sama dengan versi PHP native tanpa ".php" (GET /admin/x.php → 301 /admin/x lewat middleware LegacyPhpRedirect).
| Halaman lama yang menangani beberapa aksi lewat field "action" dipecah menjadi route POST terpisah.
*/

Route::prefix('admin')->middleware('admin.auth')->name('admin.catalog.')->group(function (): void {
    // admin/admin_products.php + admin/update_sort.php (fetch JSON dari halaman urutan; dikecualikan dari CSRF)
    Route::get('/admin_products', ProductSortPageController::class)->name('sort');
    Route::post('/update_sort', UpdateProductSortController::class)->name('sort.update');
    Route::post('/update_sort.php', UpdateProductSortController::class)->name('sort.update.legacy');

    // admin/dashboard-product.php
    Route::get('/dashboard-product', ProductManagerPageController::class)->name('products');
    Route::post('/dashboard-product', SaveProductController::class)->name('products.save');
    Route::post('/dashboard-product/delete', DeleteProductController::class)->name('products.delete');

    // admin/dashboard-categories.php
    Route::get('/dashboard-categories', CategoriesPageController::class)->name('categories');
    Route::post('/dashboard-categories', StoreCategoryController::class)->name('categories.store');
    Route::post('/dashboard-categories/update', UpdateCategoryController::class)->name('categories.update');
    Route::post('/dashboard-categories/delete', DeleteCategoryController::class)->name('categories.delete');

    // admin/dashboard-size.php
    Route::get('/dashboard-size', SizesPageController::class)->name('sizes');
    Route::post('/dashboard-size', UpdateProductSizesController::class)->name('sizes.update');
    Route::post('/dashboard-size/custom-size', StoreCustomSizeController::class)->name('sizes.custom');

    // admin/set-diskon.php
    Route::get('/set-diskon', DiscountPageController::class)->name('discount');
    Route::post('/set-diskon', SaveDiscountController::class)->name('discount.save');

    // admin/promo-codes.php
    Route::get('/promo-codes', PromoCodesPageController::class)->name('promos');
    Route::post('/promo-codes', SavePromoCodeController::class)->name('promos.save');
    Route::post('/promo-codes/toggle', TogglePromoCodeController::class)->name('promos.toggle');
    Route::post('/promo-codes/delete', DeletePromoCodeController::class)->name('promos.delete');
});
