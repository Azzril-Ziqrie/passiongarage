<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\LinkPage\SaveLinkPage;
use App\Http\Requests\Admin\Content\SaveLinkPageRequest;
use Illuminate\Http\RedirectResponse;
use RuntimeException;
use Throwable;

/** POST /admin/dashboard-links */
final class SaveLinkPageController
{
    public function __construct(
        private readonly SaveLinkPage $saveLinkPage,
    ) {}

    public function __invoke(SaveLinkPageRequest $request): RedirectResponse
    {
        $page = redirect(url('admin/dashboard-links'));

        try {
            $this->saveLinkPage->handle($request->payload(), $request->file('image'));
        } catch (RuntimeException $e) {
            report($e);

            return $page->withInput()->with('error', $e instanceof \Illuminate\Database\QueryException ? 'Could not save. Please try again.' : $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return $page->withInput()->with('error', 'Could not save. Please try again.');
        }

        return $page->with('message', 'Links page saved.');
    }
}
