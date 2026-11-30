<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content\Concerns;

/** Link boleh relatif atau http(s)/mailto; skema lain (javascript:, data:) ditolak. (dulu isSafeLink()) */
trait ChecksSafeLink
{
    protected function unsafeLinkMessage(): string
    {
        return 'Link must be a relative path or start with http(s)://.';
    }

    protected function isSafeLink(string $link): bool
    {
        if ($link === '') {
            return true;
        }
        $scheme = parse_url($link, PHP_URL_SCHEME);
        return $scheme === null || $scheme === false || in_array(strtolower($scheme), ['http', 'https', 'mailto'], true);
    }
}
