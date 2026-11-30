<?php
// Dulu mengeset password admin ke "passiongarage". Diganti: password lama dihapus sekali lewat admin/_auth.php
// dan admin membuat password baru dari halaman login. File dibiarkan (tanpa aksi) supaya tercatat di schema_migrations.
return static function (PDO $pdo): void {
};
