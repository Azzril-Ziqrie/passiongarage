<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\FetchProductManagerData;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * GET /admin/dashboard-product — Product Manager (dulu admin/dashboard-product.php).
 * ?edit=ID membuka mode edit. Pesan sukses/gagal dari aksi POST datang lewat flash session.
 */
final readonly class ProductManagerPageController
{
    public function __construct(
        private FetchProductManagerData $fetchProductManagerData,
    ) {}

    public function __invoke(Request $request): View
    {
        $data = $this->fetchProductManagerData->handle((int) $request->query('edit', '0'));

        $flashError = (string) $request->session()->get(CatalogFormRequest::FLASH_ERROR, '');

        return view('admin.catalog.product-manager', $data + [
            'message' => (string) $request->session()->get(CatalogFormRequest::FLASH_MESSAGE, ''),
            // Error aksi POST menang atas error saat memuat halaman (sama seperti versi lama: error terakhir yang tampil).
            'error' => $flashError !== '' ? $flashError : $data['error'],
            // Setelah POST gagal, form diisi ulang dari isian yang dikirim (dulu $_SERVER['REQUEST_METHOD'] === 'POST').
            'isRepost' => $request->session()->hasOldInput(),
        ]);
    }
}
