<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\LinkPage\GetLinkPage;
use App\Services\AdminAuth;
use Illuminate\Contracts\View\View;

/** GET /links — halaman link untuk bio Instagram. Sengaja di luar site gate. */
final class LinksController
{
    public function __construct(
        private readonly GetLinkPage $getLinkPage,
        private readonly AdminAuth $adminAuth,
    ) {}

    public function __invoke(): View
    {
        $page = $this->getLinkPage->handle();
        abort_if(! $page['enabled'] && ! $this->adminAuth->isLoggedIn(), 404);

        return view('links.show', ['page' => $page]);
    }
}
