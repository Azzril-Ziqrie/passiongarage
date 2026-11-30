<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\CreateHeroSlide;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\SaveHeroSlideRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-hero — tambah slide hero (dulu action=create). */
final class CreateHeroSlideController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly CreateHeroSlide $action,
    ) {}

    public function __invoke(SaveHeroSlideRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle($request->payload()), 'admin/dashboard-hero');
    }
}