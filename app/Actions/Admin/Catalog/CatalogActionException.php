<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use RuntimeException;

/** Kegagalan aksi katalog admin; pesannya sudah final dan langsung ditampilkan ke admin (kotak alert). */
final class CatalogActionException extends RuntimeException
{
}
