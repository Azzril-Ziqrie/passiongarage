<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

/** Error dari Kasera Pay API (dulu class KaseraApiException di config/kasera_client.php). */
final class KaseraApiException extends Exception
{
    public array $errorData = [];

    public int $httpStatus = 0;
}
