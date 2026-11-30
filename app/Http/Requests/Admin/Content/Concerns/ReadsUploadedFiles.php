<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content\Concerns;

use Illuminate\Http\UploadedFile;

/** File upload tunggal / multiple dari request, tanpa slot kosong (UPLOAD_ERR_NO_FILE). */
trait ReadsUploadedFiles
{
    protected function singleFile(string $key): ?UploadedFile
    {
        $file = $this->file($key);
        return $file instanceof UploadedFile ? $file : null;
    }

    /** @return UploadedFile[] */
    protected function multipleFiles(string $key): array
    {
        $files = $this->file($key);
        if ($files instanceof UploadedFile) {
            return [$files];
        }
        return is_array($files)
            ? array_values(array_filter($files, static fn (mixed $f): bool => $f instanceof UploadedFile))
            : [];
    }

    /** Teks form yang di-trim; string kosong → null. */
    protected function optionalText(string $key): ?string
    {
        $value = trim((string) $this->input($key, ''));
        return $value === '' ? null : $value;
    }
}
