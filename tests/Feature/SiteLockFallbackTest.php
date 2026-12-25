<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\SiteLock\GetSiteLockSettings;
use App\Support\SiteLockRules;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Database gagal sesaat tidak boleh mengubah status site lock. Pakai sqlite in-memory, tanpa MySQL. */
final class SiteLockFallbackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.stores.file.path' => storage_path('framework/testing/site-lock-cache'),
            'cache.stores.file.lock_path' => storage_path('framework/testing/site-lock-cache'),
        ]);
        Cache::store('file')->flush();
        Schema::create('admin_settings', static function ($table): void {
            $table->string('setting_key')->primary();
            $table->text('setting_value');
        });
    }

    public function test_open_store_stays_open_when_database_fails(): void
    {
        $this->save(false);
        $this->assertFalse($this->read()['enabled']);

        Schema::drop('admin_settings');

        $this->assertFalse($this->read()['enabled']);
    }

    public function test_locked_store_stays_locked_when_database_fails(): void
    {
        $this->save(true);
        $this->assertTrue($this->read()['enabled']);

        Schema::drop('admin_settings');

        $this->assertTrue($this->read()['enabled']);
    }

    public function test_locked_when_database_fails_and_nothing_was_read_yet(): void
    {
        Schema::drop('admin_settings');

        $this->assertTrue($this->read()['enabled']);
    }

    private function save(bool $enabled): void
    {
        DB::table('admin_settings')->insert([
            'setting_key' => SiteLockRules::KEY,
            'setting_value' => (string) json_encode(['enabled' => $enabled]),
        ]);
    }

    private function read(): array
    {
        return app(GetSiteLockSettings::class)->handle();
    }
}
