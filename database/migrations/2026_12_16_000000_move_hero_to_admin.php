<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hero homepage sekarang dibaca dari tabel hero_slides. Supaya tampilan live tidak berubah:
 * video + 5 banner yang dulu tertulis di kode dimasukkan ke daftar admin, dan baris lama yang selama ini
 * tidak tampil (hero_slides, home_media "Above products") disembunyikan, bukan dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hero_slides', 'image_mobile')) {
            DB::statement('ALTER TABLE hero_slides ADD image_mobile VARCHAR(500) DEFAULT NULL AFTER image');
        }

        DB::table('hero_slides')->update(['is_active' => 0]);
        DB::table('home_media')->where('placement', 'top')->update(['is_active' => 0]);

        DB::table('hero_slides')->insert([
            'image' => 'assets/video/hero.mp4', 'image_mobile' => 'assets/video/hero-mobile.mp4',
            'sort_order' => 0, 'is_active' => 1,
        ]);
        for ($i = 1; $i <= 5; $i++) {
            DB::table('hero_slides')->insert([
                'image' => "assets/images/hero/banner-{$i}.jpg", 'sort_order' => $i, 'is_active' => 1,
            ]);
        }
    }

    public function down(): void
    {
    }
};
