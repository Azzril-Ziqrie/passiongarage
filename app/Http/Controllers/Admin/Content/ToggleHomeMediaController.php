<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\ToggleContentItem;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\HomeMediaItemIdRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-home-media/toggle — aktif/sembunyikan item homepage media (dulu action=toggle). */
final class ToggleHomeMediaController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly ToggleContentItem $action,
    ) {}

    public function __invoke(HomeMediaItemIdRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle('home_media', $request->payload()->id), $request->input('from') === 'community' ? 'admin/dashboard-community' : 'admin/dashboard-home-media');
    }
}