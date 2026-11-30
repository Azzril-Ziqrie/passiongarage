<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\FetchAdminCategories;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/dashboard-categories — kelola kategori toko (dulu admin/dashboard-categories.php). */
final readonly class CategoriesPageController
{
    public function __construct(
        private FetchAdminCategories $fetchAdminCategories,
    ) {}

    public function __invoke(Request $request): View
    {
        $session = $request->session();

        return view('admin.catalog.categories', [
            'categories' => $this->fetchAdminCategories->handle(),
            // Halaman lama hanya punya satu $message; pesan error diawali "Error" (dipakai untuk kelas .alert.error).
            'message' => (string) ($session->get(CatalogFormRequest::FLASH_ERROR) ?? $session->get(CatalogFormRequest::FLASH_MESSAGE, '')),
        ]);
    }
}
