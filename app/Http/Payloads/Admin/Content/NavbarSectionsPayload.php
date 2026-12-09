<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

/** Isian halaman Navbar: nama tampilan per kategori dan kategori mana yang jadi menu sendiri. */
final readonly class NavbarSectionsPayload
{
    /**
     * @param  array<int, string>  $names  id kategori => nama
     * @param  list<int>  $navIds  id kategori yang tampil di navbar
     * @param  list<int>  $barIds  id kategori yang tampil di bar bawah banner beranda
     * @param  array<int, int>  $orders  id kategori => urutan (kecil tampil lebih dulu)
     */
    public function __construct(
        public array $names,
        public array $navIds,
        public array $barIds = [],
        public array $orders = [],
    ) {}
}
