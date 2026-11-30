<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\BuildSitemapXml;
use Illuminate\Http\Response;

final readonly class SitemapController
{
    public function __construct(
        private BuildSitemapXml $build,
    ) {}

    public function __invoke(): Response
    {
        return response($this->build->handle(), 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
