<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\DeleteLookbookPhoto;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\LookbookPhotoIdRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/lookbook/delete — hapus foto lookbook (dulu action=delete_photo). */
final class DeleteLookbookPhotoController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly DeleteLookbookPhoto $action,
    ) {}

    public function __invoke(LookbookPhotoIdRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle($request->payload()->id), 'admin/lookbook');
    }
}