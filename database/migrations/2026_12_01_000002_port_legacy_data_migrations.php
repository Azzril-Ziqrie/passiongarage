<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi data dari folder migrations/ versi PHP native. Dicatat di tabel schema_migrations lama,
 * jadi yang sudah pernah jalan di produksi tidak diulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->once('2026-11-28-bottom-banner-pg.php', function (): void {
            // Banner bawah (placement 'bottom') diganti 3 banner PassionGarage. Item lama hanya dinonaktifkan.
            $banners = [
                'assets/images/home/pg-banner-6.webp',
                'assets/images/home/pg-banner-7.webp',
                'assets/images/home/pg-banner-8.webp',
            ];
            DB::table('home_media')->where('placement', 'bottom')->whereNotIn('media', $banners)->update(['is_active' => 0]);
            foreach ($banners as $i => $media) {
                $id = DB::table('home_media')->where('placement', 'bottom')->where('media', $media)->value('id');
                $id === null
                    ? DB::table('home_media')->insert([
                        'media' => $media, 'placement' => 'bottom', 'width' => 1920, 'height' => 1080,
                        'sort_order' => $i, 'is_active' => 1,
                    ])
                    : DB::table('home_media')->where('id', $id)->update(['sort_order' => $i, 'is_active' => 1]);
            }
        });

        $this->once('2026-11-28-hide-journal.php', function (): void {
            // Deretan foto Journal di beranda disembunyikan (bisa dinyalakan lagi dari admin).
            DB::table('home_media')->where('placement', 'journal')->update(['is_active' => 0]);
        });

        // Migrasi skema lama (kolom warna, is_new, ukuran S-M/L-XL) sudah ditangani migrasi sebelumnya
        // atau berupa data awal; tandai sebagai selesai supaya tercatat konsisten.
        foreach ([
            '2026-11-21-product-images-color.php',
            '2026-11-21-product-variant-colors.php',
            '2026-11-21-products-is-new.php',
        ] as $name) {
            $this->once($name, static function (): void {});
        }
    }

    public function down(): void
    {
    }

    private function once(string $name, callable $migration): void
    {
        if (DB::table('schema_migrations')->where('name', $name)->exists()) {
            return;
        }
        $migration();
        DB::table('schema_migrations')->insert(['name' => $name]);
    }
};
