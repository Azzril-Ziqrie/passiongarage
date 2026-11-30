<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\PromoCode;
use App\Support\PromoRules;

/** Semua kode promo untuk tabel admin (aktif dulu, lalu id terbaru), lengkap dengan label & status siap tampil. */
final readonly class FetchPromoCodes
{
    private const STATUS_INACTIVE = 'Inactive';
    private const STATUS_EXPIRED = 'Expired';
    private const STATUS_SCHEDULED = 'Scheduled';
    private const STATUS_USED_UP = 'Used up';
    private const STATUS_ACTIVE = 'Active';

    /** @return list<array<string, mixed>> */
    public function handle(): array
    {
        $promos = [];
        $rows = PromoCode::query()->toBase()->orderByDesc('is_active')->orderByDesc('id')->get();

        foreach ($rows as $row) {
            $promo = (array) $row;
            $status = $this->status($promo);

            $promos[] = $promo + [
                'status' => $status,
                'status_class' => strtolower(str_replace(' ', '', $status)),
                'discount_label' => PromoRules::label($promo),
                'min_spend_label' => (float) $promo['min_subtotal'] > 0 ? ddFormatMoney((float) $promo['min_subtotal']) : '—',
                'starts_label' => $promo['starts_at'] ? date('d M Y', (int) strtotime((string) $promo['starts_at'])) : 'Now',
                'ends_label' => $promo['ends_at'] ? date('d M Y', (int) strtotime((string) $promo['ends_at'])) : 'No end',
            ];
        }

        return $promos;
    }

    /** @param array<string, mixed> $promo */
    private function status(array $promo): string
    {
        $now = time();

        return match (true) {
            (int) $promo['is_active'] !== 1 => self::STATUS_INACTIVE,
            !empty($promo['ends_at']) && $now > strtotime((string) $promo['ends_at']) => self::STATUS_EXPIRED,
            !empty($promo['starts_at']) && $now < strtotime((string) $promo['starts_at']) => self::STATUS_SCHEDULED,
            $promo['usage_limit'] !== null && (int) $promo['used_count'] >= (int) $promo['usage_limit'] => self::STATUS_USED_UP,
            default => self::STATUS_ACTIVE,
        };
    }
}
