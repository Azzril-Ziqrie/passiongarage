<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

/**
 * Format tampilan order di halaman admin (dulu fungsi orderDate(), orderState(),
 * statusBadgeClass() di admin/dashboard-orders.php & admin/order-detail.php).
 */
final readonly class OrderPresenter
{
    /** Filter daftar order: nilai payment_status => label. */
    public const FILTERS = [
        '' => 'All',
        'pending' => 'Pending',
        'waiting_verification' => 'Waiting review',
        'paid' => 'Approved',
        'failed' => 'Rejected',
    ];

    /** "26 July 2026 at 06.31" */
    public static function date(?string $value): string
    {
        $time = $value ? strtotime($value) : false;

        return $time ? date('j F Y \a\t H.i', $time) : '';
    }

    /** "#00042" */
    public static function number(int|string $id): string
    {
        return '#' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Satu status yang terbaca manusia untuk banner & chip.
     *
     * @param array<string, mixed> $order
     * @return array{0: string, 1: string} [label, tone]
     */
    public static function state(array $order): array
    {
        $payment = strtolower((string) ($order['payment_status'] ?? ''));
        $fulfillment = strtolower((string) ($order['fulfillment_status'] ?? ''));

        return match (true) {
            $fulfillment === 'cancelled' => ['Order cancelled', 'muted'],
            $payment === 'failed' => ['Payment rejected', 'bad'],
            $payment === 'expired' => ['Payment expired', 'muted'],
            $payment === 'waiting_verification' => ['Waiting for review', 'warn'],
            $payment !== 'paid' => ['Awaiting payment', 'warn'],
            $fulfillment === 'completed' => ['Order fulfilled', 'good'],
            $fulfillment === 'shipped' => ['Order shipped', 'good'],
            default => ['Paid · processing', 'info'],
        };
    }

    /** Kelas CSS badge status di halaman order-detail. */
    public static function badgeClass(string $status): string
    {
        return match (strtolower(trim($status))) {
            'paid' => 'paid',
            'waiting_verification' => 'waiting',
            'failed' => 'failed',
            'processing' => 'processing',
            default => 'pending',
        };
    }

    /** Status kosong dianggap 'pending' (sama seperti versi lama). */
    public static function normalizeStatus(mixed $status): string
    {
        $value = strtolower(trim((string) $status));

        return $value === '' ? 'pending' : $value;
    }
}
