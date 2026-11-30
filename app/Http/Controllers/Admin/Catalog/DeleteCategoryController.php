<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\CatalogActionException;
use App\Actions\Admin\Catalog\DeleteCategory;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use App\Http\Requests\Admin\Catalog\DeleteCategoryRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-categories/delete — tombol Delete per baris kategori. */
final readonly class DeleteCategoryController
{
    public function __construct(
        private DeleteCategory $deleteCategory,
    ) {}

    public function __invoke(DeleteCategoryRequest $request): RedirectResponse
    {
        $redirect = redirect()->to(url('admin/dashboard-categories'));

        try {
            $this->deleteCategory->handle($request->payload());
        } catch (CatalogActionException $e) {
            return $redirect->with(CatalogFormRequest::FLASH_ERROR, $e->getMessage());
        }

        return $redirect->with(CatalogFormRequest::FLASH_MESSAGE, 'Category deleted successfully.');
    }
}
