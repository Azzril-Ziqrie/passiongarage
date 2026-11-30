<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\UpdateBlogArticle;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\SaveBlogRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-blogs/update — ubah artikel (dulu action=update). */
final class UpdateBlogController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly UpdateBlogArticle $action,
    ) {}

    public function __invoke(SaveBlogRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle($request->payload()), 'admin/dashboard-blogs');
    }
}