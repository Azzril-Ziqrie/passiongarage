<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Kategori bertingkat: section (mis. PGMerch, Vintage) → sub kategori → kategori.
 * Semua fungsi menerima daftar datar berisi minimal id dan parent_id.
 */
final class CategoryTree
{
    public const MAX_DEPTH = 3;

    /** Slug section yang punya menu sendiri di navbar. */
    public const NAV_SECTIONS = ['pgmerch', 'vintage'];

    /**
     * Urutan pohon (induk diikuti anak-anaknya); tiap baris diberi depth (0 = teratas) dan path "Induk › Anak".
     * Baris yang induknya tidak ada dianggap teratas.
     */
    public static function flatten(array $categories): array
    {
        $ids = array_flip(array_map(static fn (array $c): int => (int) $c['id'], $categories));
        $children = [];
        foreach ($categories as $c) {
            $parent = (int) ($c['parent_id'] ?? 0);
            $children[isset($ids[$parent]) ? $parent : 0][] = $c;
        }

        $out = [];
        $walk = static function (int $parent, int $depth, string $prefix) use (&$walk, &$out, $children): void {
            foreach ($children[$parent] ?? [] as $c) {
                $path = $prefix.($c['name'] ?? '');
                $out[] = $c + ['depth' => $depth, 'path' => $path];
                $walk((int) $c['id'], $depth + 1, $path.' › ');
            }
        };
        $walk(0, 0, '');

        return $out;
    }

    /** Semua keturunan sebuah kategori (tanpa dirinya), urutan pohon, depth relatif (0 = anak langsung). */
    public static function descendants(array $categories, int $id): array
    {
        $out = [];
        $base = null;
        foreach (self::flatten($categories) as $c) {
            if ($base !== null) {
                if ($c['depth'] <= $base) {
                    break;
                }
                $out[] = array_replace($c, ['depth' => $c['depth'] - $base - 1]);
            } elseif ((int) $c['id'] === $id) {
                $base = $c['depth'];
            }
        }

        return $out;
    }

    /** Pesan error bila $parentId tidak boleh menjadi induk kategori $id (0 = kategori baru); null bila boleh. */
    public static function parentError(array $categories, int $id, ?int $parentId): ?string
    {
        if ($parentId === null) {
            return null;
        }
        $byId = array_column(self::flatten($categories), null, 'id');
        if (! isset($byId[$parentId])) {
            return 'Error: Parent category not found.';
        }
        $below = $id > 0 ? self::descendants($categories, $id) : [];
        if ($parentId === $id || in_array($parentId, array_map('intval', array_column($below, 'id')), true)) {
            return 'Error: A category cannot be placed inside itself.';
        }
        $height = 1 + ($below ? 1 + max(array_column($below, 'depth')) : 0);
        if ($byId[$parentId]['depth'] + 1 + $height > self::MAX_DEPTH) {
            return 'Error: Categories can only be '.self::MAX_DEPTH.' levels deep.';
        }

        return null;
    }
}
