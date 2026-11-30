<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\DeleteBlogGalleryImage;
use App\Http\Controllers\Admin\Content\Concerns\RedirectsWithResult;
use App\Http\Requests\Admin\Content\BlogGalleryIdRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-blogs/delete-gallery — hapus satu gambar galeri (dulu action=delete_gallery). */
final class DeleteBlogGalleryImageController
{
    use RedirectsWithResult;

    public function __construct(
        private readonly DeleteBlogGalleryImage $action,
    ) {}

    public function __invoke(BlogGalleryIdRequest $request): RedirectResponse
    {
        return $this->backWith($this->action->handle($request->payload()->id), 'admin/dashboard-blogs');
    }
}