<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\CreateBlogArticle;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\SaveBlogRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-blogs — artikel baru (dulu action=create). */
final class CreateBlogController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly CreateBlogArticle $action,
    ) {}

    public function __invoke(SaveBlogRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle($request->payload()), 'admin/dashboard-blogs');
    }
}