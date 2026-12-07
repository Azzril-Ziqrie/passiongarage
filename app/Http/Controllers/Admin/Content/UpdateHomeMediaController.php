<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\UpdateHomeMedia;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\SaveHomeMediaRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-home-media/update — ubah item homepage media (dulu action=update). */
final class UpdateHomeMediaController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly UpdateHomeMedia $action,
    ) {}

    public function __invoke(SaveHomeMediaRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle($request->payload()), $request->input('from') === 'community' ? 'admin/dashboard-community' : 'admin/dashboard-home-media');
    }
}