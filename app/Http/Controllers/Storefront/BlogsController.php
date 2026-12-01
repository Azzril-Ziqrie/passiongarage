<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\FetchBlogArticle;
use App\Actions\Storefront\FetchBlogArticles;
use App\Actions\Storefront\SplitBlogParagraphs;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * GET /blogs (dulu research.php, lalu blogs.php): daftar artikel, atau /blogs?id=N untuk satu artikel.
 * ?id yang tidak ditemukan → halaman daftar kosong ("Nothing here yet."), sama seperti dulu.
 */
final readonly class BlogsController
{
    public function __construct(
        private FetchBlogArticle $fetchArticle,
        private FetchBlogArticles $fetchArticles,
        private SplitBlogParagraphs $splitParagraphs,
    ) {}

    public function __invoke(Request $request): View
    {
        $article  = null;
        $gallery  = [];
        $articles = [];

        $id = (int) $request->query('id', '0');
        if ($id > 0) {
            $found = $this->fetchArticle->handle($id);
            if ($found !== null) {
                $article = $found['article'];
                $gallery = $found['gallery'];
            }
        } else {
            $articles = $this->fetchArticles->handle();
        }

        $paragraphs = $article === null ? [] : [
            ...$this->splitParagraphs->handle($article['content'] ?? null),
            ...$this->splitParagraphs->handle($article['extra_text'] ?? null),
        ];

        return view('storefront.blogs', [
            'article'    => $article,
            'gallery'    => $gallery,
            'articles'   => $articles,
            'paragraphs' => $paragraphs,
        ]);
    }
}
