<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\ToggleContentItem;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\LookbookPhotoIdRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/lookbook/toggle — aktif/sembunyikan foto lookbook (dulu action=toggle_active). */
final class ToggleLookbookPhotoController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly ToggleContentItem $action,
    ) {}

    public function __invoke(LookbookPhotoIdRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle('lookbook_photos', $request->payload()->id), 'admin/lookbook');
    }
}