<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content\Concerns;

use App\Actions\Admin\Content\ContentActionResult;
use Illuminate\Http\RedirectResponse;

/**
 * Versi lama memproses POST lalu langsung merender halaman yang sama dengan alert.
 * Di sini: POST → redirect kembali ke halaman asal (query ?edit= / ?year= ikut terjaga) + flash message / error.
 */
trait RedirectsWithResult
{
    protected function backWith(ContentActionResult $result, string $fallbackPath): RedirectResponse
    {
        return redirect()->back(302, [], url($fallbackPath))->with($result->flash());
    }
}
