<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\CatalogActionException;
use App\Actions\Admin\Catalog\UpdateCategory;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use App\Http\Requests\Admin\Catalog\UpdateCategoryRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-categories/update — modal "Edit Category". */
final readonly class UpdateCategoryController
{
    public function __construct(
        private UpdateCategory $updateCategory,
    ) {}

    public function __invoke(UpdateCategoryRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $redirect = redirect()->to(url('admin/dashboard-categories'));

        try {
            $this->updateCategory->handle($payload);
        } catch (CatalogActionException $e) {
            return $redirect->with(CatalogFormRequest::FLASH_ERROR, $e->getMessage());
        }

        return $redirect->with(CatalogFormRequest::FLASH_MESSAGE, "Category '{$payload->name}' updated successfully.");
    }
}
