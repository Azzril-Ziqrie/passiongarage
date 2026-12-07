<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\FreeShippingRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FreeShippingTest extends TestCase
{
    public static function cases(): array
    {
        return [
            'nonaktif' => [false, 'all', 'domestic', 999.0, false],
            'tepat di minimum' => [true, 'all', 'domestic', 150.0, true],
            'kurang 1 sen' => [true, 'all', 'domestic', 149.99, false],
            'domestik saja, kirim luar negeri' => [true, 'domestic', 'international', 200.0, false],
            'internasional saja, kirim domestik' => [true, 'international', 'domestic', 200.0, false],
            'internasional saja, kirim luar negeri' => [true, 'international', 'international', 200.0, true],
        ];
    }

    #[DataProvider('cases')]
    public function test_applies(bool $enabled, string $scope, string $mode, float $subtotal, bool $expected): void
    {
        $settings = ['enabled' => $enabled, 'scope' => $scope, 'min_subtotal' => 150.0];

        $this->assertSame($expected, FreeShippingRules::applies($settings, $mode, $subtotal));
    }
}
