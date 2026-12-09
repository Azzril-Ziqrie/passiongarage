<?php
/**
 * SEKALI PAKAI: jalankan migrasi database yang belum jalan (tanpa SSH), lalu hapus diri sendiri.
 * Aman: pakai "migrate --force" (hanya menambah, TIDAK menghapus data).
 *
 * Cara pakai:
 *  1. Tambah baris ini di .env server:  MIGRATE_TOKEN=isi-token-acak-panjang
 *  2. Buka: https://passion-garage.id/run-migrate.php?token=isi-token-acak-panjang
 *  3. Setelah sukses file ini terhapus otomatis. Hapus juga dari repo (git rm) supaya tidak ter-deploy lagi.
 */
declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');

$root = dirname(__DIR__);
$token = '';
foreach (@file($root.'/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    if (str_starts_with($line, 'MIGRATE_TOKEN=')) {
        $token = trim(substr($line, 14), " \t\"'");
    }
}
if ($token === '' || strlen($token) < 16 || ! hash_equals($token, (string) ($_GET['token'] ?? ''))) {
    http_response_code(403);
    exit('Forbidden');
}

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

try {
    $kernel->call('migrate', ['--force' => true]);
    echo "MIGRATE:\n".$kernel->output()."\n";
    foreach (['config:clear', 'route:clear', 'view:clear', 'cache:clear'] as $cmd) {
        $kernel->call($cmd);
        echo $cmd.": ok\n";
    }
    foreach (['storage/app/public', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $dir) {
        if (! is_dir($root.'/'.$dir)) {
            @mkdir($root.'/'.$dir, 0775, true);
        }
    }
    echo "\nSELESAI. File ini dihapus: ".(@unlink(__FILE__) ? 'ya' : 'GAGAL, hapus manual lewat File Manager')."\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo 'GAGAL: '.$e->getMessage()."\n";
}
