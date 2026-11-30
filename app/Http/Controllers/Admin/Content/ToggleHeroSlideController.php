<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\ToggleContentItem;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\HeroSlideIdRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-hero/toggle — aktif/sembunyikan slide hero (dulu action=toggle). */
final class ToggleHeroSlideController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly ToggleContentItem $action,
    ) {}

    public function __invoke(HeroSlideIdRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle('hero_slides', $request->payload()->id), 'admin/dashboard-hero');
    }
}