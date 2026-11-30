<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\UploadLookbookPhotos;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\UploadLookbookPhotosRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/lookbook — upload foto lookbook (dulu action=upload). */
final class UploadLookbookPhotosController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly UploadLookbookPhotos $action,
    ) {}

    public function __invoke(UploadLookbookPhotosRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle($request->payload()), 'admin/lookbook');
    }
}