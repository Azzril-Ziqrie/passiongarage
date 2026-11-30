<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\BuildRobotsTxt;
use Illuminate\Http\Response;

final readonly class RobotsController
{
    public function __construct(
        private BuildRobotsTxt $build,
    ) {}

    public function __invoke(): Response
    {
        return response($this->build->handle(), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
