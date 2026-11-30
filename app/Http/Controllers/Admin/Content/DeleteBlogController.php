<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\DeleteBlogArticle;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\BlogIdRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-blogs/delete — hapus artikel + galerinya (dulu action=delete). */
final class DeleteBlogController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly DeleteBlogArticle $action,
    ) {}

    public function __invoke(BlogIdRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle($request->payload()->id), 'admin/dashboard-blogs');
    }
}