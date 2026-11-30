<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

/**
 * Hasil satu aksi form admin konten: pesan sukses (alert hijau) atau pesan error (alert merah).
 * Keduanya null = tidak ada pesan (sama seperti versi lama, mis. toggle dengan id kosong).
 */
final readonly class ContentActionResult
{
    private function __construct(
        public ?string $message,
        public ?string $error,
    ) {}

    public static function success(string $message): self
    {
        return new self($message, null);
    }

    public static function failure(string $error): self
    {
        return new self(null, $error);
    }

    public static function silent(): self
    {
        return new self(null, null);
    }

    /** @return array<string, string> data flash untuk redirect()->with() */
    public function flash(): array
    {
        return array_filter(
            ['message' => $this->message, 'error' => $this->error],
            static fn (?string $value): bool => $value !== null,
        );
    }
}
