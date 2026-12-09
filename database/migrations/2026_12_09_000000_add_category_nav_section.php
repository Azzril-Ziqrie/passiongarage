<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** categories.nav_section: kategori yang tampil sebagai menu sendiri di navbar (diatur dari dashboard). Idempotent. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('categories', 'nav_section')) {
            DB::statement('ALTER TABLE `categories` ADD COLUMN `nav_section` TINYINT(1) NOT NULL DEFAULT 0 AFTER `has_size`');
            // Perilaku lama: PGMerch dan Vintage adalah section navbar.
            DB::table('categories')->whereIn('slug', ['pgmerch', 'vintage'])->update(['nav_section' => 1]);
        }
    }

    public function down(): void
    {
        // Sengaja kosong: kolom berisi pengaturan admin.
    }
};
