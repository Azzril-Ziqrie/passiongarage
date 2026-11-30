<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\SaveLookbookYearTitle;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\SaveLookbookYearTitleRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/lookbook/year-title — simpan judul tahun (dulu action=save_year_title). */
final class SaveLookbookYearTitleController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly SaveLookbookYearTitle $action,
    ) {}

    public function __invoke(SaveLookbookYearTitleRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle($request->payload()), 'admin/lookbook');
    }
}