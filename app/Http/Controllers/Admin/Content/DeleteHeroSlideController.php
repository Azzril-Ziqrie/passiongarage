<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\DeleteHeroSlide;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\HeroSlideIdRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-hero/delete — hapus slide hero (dulu action=delete). */
final class DeleteHeroSlideController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly DeleteHeroSlide $action,
    ) {}

    public function __invoke(HeroSlideIdRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle($request->payload()->id), 'admin/dashboard-hero');
    }
}