<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Announcement bar di paling atas halaman depan (di atas navbar). (dulu includes/announcement.php)
 * Diatur dari admin (/admin/dashboard-announcement), disimpan sebagai satu baris JSON di admin_settings
 * (key "announcement").
 *
 * Baca/simpan: App\Actions\Announcement\*; HTML: App\Support\AnnouncementRenderer.
 */
final readonly class AnnouncementRules
{
    public const KEY = 'announcement';

    /** Bar kedua: menempel di atas section Community di beranda. Pengaturannya sama, key terpisah. */
    public const COMMUNITY_KEY = 'announcement_community';

    /** Bar ketiga: tulisan berjalan di bawah banner hero. */
    public const TICKER_KEY = 'announcement_ticker';

    /** Nilai field "bar" di form admin → key admin_settings. */
    public const BARS = [
        'top' => self::KEY,
        'community' => self::COMMUNITY_KEY,
        'ticker' => self::TICKER_KEY,
    ];

    public const ANIMATIONS = [
        'marquee' => 'Scrolling ticker',
        'slide' => 'Slide up, one message at a time',
        'fade' => 'Fade, one message at a time',
        'drift' => 'Fade + drift right, then hold still',
        'static' => 'No animation',
    ];

    public const DEFAULTS = [
        'enabled' => false,
        'messages' => [],
        'link' => '',
        'animation' => 'marquee',
        'speed' => 25,
    ];

    /** Bar bawah banner sudah tampil sebelum bisa diatur dari admin, jadi default-nya menyala. */
    public const TICKER_DEFAULTS = [
        'enabled' => true,
        'messages' => ['PASSION GARAGE'],
        'link' => '',
        'animation' => 'marquee',
        'speed' => 60,
    ];

    /** Ticker bawah banner mengulang pesannya sampai sebanyak ini, supaya rapat tanpa celah kosong. */
    public const TICKER_MIN_ITEMS = 12;

    /** Animasi yang menampilkan satu pesan sekaligus dan berganti tiap $speed detik. */
    public const ROTATING = ['slide', 'fade', 'drift'];

    public const MESSAGE_MAX_LENGTH = 160;

    public const MAX_MESSAGES = 10;

    public const SPEED_MIN = 2;

    public const SPEED_MAX = 120;

    /** Rapikan input (form atau JSON tersimpan) ke bentuk yang aman dipakai. (dulu announcementNormalize()) */
    public static function normalize(array $in): array
    {
        $messages = $in['messages'] ?? [];
        if (is_string($messages)) {
            $messages = preg_split('/\R/', $messages) ?: [];
        }
        $messages = array_values(array_filter(array_map(
            static fn (mixed $m): string => mb_substr(trim((string) $m), 0, self::MESSAGE_MAX_LENGTH),
            (array) $messages
        ), static fn (string $m): bool => $m !== ''));

        $animation = (string) ($in['animation'] ?? '');

        return [
            'enabled' => ! empty($in['enabled']),
            'messages' => array_slice($messages, 0, self::MAX_MESSAGES),
            'link' => trim((string) ($in['link'] ?? '')),
            'animation' => isset(self::ANIMATIONS[$animation]) ? $animation : self::DEFAULTS['animation'],
            'speed' => max(self::SPEED_MIN, min(self::SPEED_MAX, (int) ($in['speed'] ?? self::DEFAULTS['speed']))),
        ];
    }
}
