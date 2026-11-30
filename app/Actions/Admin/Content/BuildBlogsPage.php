<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use Illuminate\Support\Facades\DB;

/** Data halaman /admin/dashboard-blogs: daftar artikel + artikel yang sedang diedit (?edit=). */
final readonly class BuildBlogsPage
{
    /** @return array{blogs: array<int, array<string, mixed>>, editBlog: ?array<string, mixed>, editGallery: array<int, array<string, mixed>>} */
    public function handle(?int $editId): array
    {
        $editBlog = null;
        $editGallery = [];
        if ($editId !== null) {
            $row = DB::table('blogs')->where('id', $editId)->first();
            $editBlog = $row !== null ? (array) $row : null;
            if ($editBlog !== null) {
                $editGallery = $this->rows(DB::table('blog_gallery')->where('blog_id', $editId)->orderBy('id')->get()->all());
            }
        }

        return [
            'blogs'       => $this->rows(DB::table('blogs')->orderByDesc('created_at')->orderByDesc('id')->get()->all()),
            'editBlog'    => $editBlog,
            'editGallery' => $editGallery,
        ];
    }

    /**
     * @param object[] $rows
     * @return array<int, array<string, mixed>>
     */
    private function rows(array $rows): array
    {
        return array_map(static fn (object $row): array => (array) $row, $rows);
    }
}
