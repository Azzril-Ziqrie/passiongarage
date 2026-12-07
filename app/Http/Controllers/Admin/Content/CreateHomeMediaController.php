<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\CreateHomeMedia;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\SaveHomeMediaRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-home-media — tambah item homepage media (dulu action=create). */
final class CreateHomeMediaController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly CreateHomeMedia $action,
    ) {}

    public function __invoke(SaveHomeMediaRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle($request->payload()), $request->input('from') === 'community' ? 'admin/dashboard-community' : 'admin/dashboard-home-media');
    }
}