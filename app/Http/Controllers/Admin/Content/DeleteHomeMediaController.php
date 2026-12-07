<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\DeleteHomeMedia;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\HomeMediaItemIdRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-home-media/delete — hapus item homepage media (dulu action=delete). */
final class DeleteHomeMediaController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly DeleteHomeMedia $action,
    ) {}

    public function __invoke(HomeMediaItemIdRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle($request->payload()->id), $request->input('from') === 'community' ? 'admin/dashboard-community' : 'admin/dashboard-home-media');
    }
}