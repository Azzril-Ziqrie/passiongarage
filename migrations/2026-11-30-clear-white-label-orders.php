<?php
// Sekali jalan: hapus semua order sisa white label (data brand lama) supaya PassionGarage mulai dari nol.
// Urutan anak -> induk supaya aman dengan foreign key; nomor ID direset ke 1.
// Hanya jalan sekali (tercatat di schema_migrations), order baru setelah deploy tidak tersentuh.
return static function (PDO $pdo): void {
    $tables = ['order_items', 'order_status_logs', 'campaign_claims', 'orders'];
    foreach ($tables as $table) {
        $exists = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t'
        );
        $exists->execute(['t' => $table]);
        if ((int) $exists->fetchColumn() === 0) {
            continue;
        }
        $pdo->exec("DELETE FROM `{$table}`");
        $pdo->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
    }
};
