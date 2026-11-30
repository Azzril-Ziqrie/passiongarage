<?php

declare(strict_types=1);

namespace App\Actions\Storefront;

/**
 * Teks artikel Research → paragraf (dipisah baris kosong). (dulu researchParagraphs())
 * View mencetak tiap paragraf dengan nl2br(e(...)).
 */
final readonly class SplitResearchParagraphs
{
    /** @return array<int, string> */
    public function handle(?string $text): array
    {
        $paragraphs = [];
        foreach (preg_split('/\R{2,}/', trim((string) $text)) ?: [] as $para) {
            if (trim($para) !== '') {
                $paragraphs[] = trim($para);
            }
        }

        return $paragraphs;
    }
}
