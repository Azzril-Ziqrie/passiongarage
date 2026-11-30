<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\CatalogActionException;
use App\Actions\Admin\Catalog\CreateCategory;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use App\Http\Requests\Admin\Catalog\StoreCategoryRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-categories — form "Add New Category". */
final readonly class StoreCategoryController
{
    public function __construct(
        private CreateCategory $createCategory,
    ) {}

    public function __invoke(StoreCategoryRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $redirect = redirect()->to(url('admin/dashboard-categories'));

        try {
            $this->createCategory->handle($payload);
        } catch (CatalogActionException $e) {
            return $redirect->with(CatalogFormRequest::FLASH_ERROR, $e->getMessage());
        }

        return $redirect->with(CatalogFormRequest::FLASH_MESSAGE, "Category '{$payload->name}' added successfully.");
    }
}
