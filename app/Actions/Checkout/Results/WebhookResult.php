<?php

declare(strict_types=1);

namespace App\Actions\Checkout\Results;

use Symfony\Component\HttpFoundation\Response;

/** Jawaban webhook: teks polos (error) atau JSON (sukses), seperti kasera-webhook.php lama. */
final readonly class WebhookResult
{
    /** @param array<string, mixed>|null $json */
    private function __construct(
        public int $status,
        public string $text,
        public ?array $json,
    ) {}

    public static function text(int $status, string $text): self
    {
        return new self($status, $text, null);
    }

    /** @param array<string, mixed> $json */
    public static function json(int $status, array $json): self
    {
        return new self($status, '', $json);
    }

    public function toResponse(): Response
    {
        if ($this->json !== null) {
            // Versi lama mengirim json_encode() tanpa header Content-Type khusus (text/html).
            return response((string) json_encode($this->json), $this->status);
        }
        return response($this->text, $this->status);
    }
}
