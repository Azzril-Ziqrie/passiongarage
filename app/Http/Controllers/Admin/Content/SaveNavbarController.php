<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Catalog\SaveNavbarSections;
use App\Http\Requests\Admin\Content\SaveNavbarRequest;
use Illuminate\Http\RedirectResponse;
use Throwable;

/** POST /admin/dashboard-navbar — simpan pengaturan navbar. */
final readonly class SaveNavbarController
{
    public function __construct(
        private SaveNavbarSections $saveNavbarSections,
    ) {}

    public function __invoke(SaveNavbarRequest $request): RedirectResponse
    {
        $page = redirect(url('admin/dashboard-navbar'));

        try {
            $this->saveNavbarSections->handle($request->payload());
        } catch (Throwable $e) {
            return $page->with('error', 'Could not save the navbar: '.$e->getMessage());
        }

        return $page->with('message', 'Navbar saved.');
    }
}
