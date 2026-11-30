<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\UnsubscribeEmail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /unsubscribe?email=…&token=… (dulu unsubscribe.php). Tanpa site gate, sama seperti dulu. */
final readonly class UnsubscribeController
{
    public function __construct(
        private UnsubscribeEmail $unsubscribe,
    ) {}

    public function __invoke(Request $request): View
    {
        $email = strtolower(trim(self::queryString($request, 'email')));
        $valid = $this->unsubscribe->handle($email, self::queryString($request, 'token'));

        return view('storefront.unsubscribe', ['valid' => $valid, 'email' => $email]);
    }

    private static function queryString(Request $request, string $key): string
    {
        $value = $request->query($key, '');

        return is_string($value) ? $value : '';
    }
}
