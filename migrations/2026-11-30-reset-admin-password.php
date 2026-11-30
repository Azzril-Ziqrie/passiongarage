<?php
// Reset password admin ke "passiongarage" (password lama terlupa). Jalan sekali saat halaman pertama dibuka setelah deploy.
// Setelah login, ganti password lewat Dashboard -> Change password.
return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS admin_settings (
            setting_key   VARCHAR(50) NOT NULL PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $pdo->prepare(
        "INSERT INTO admin_settings (setting_key, setting_value) VALUES ('password_hash', :h)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    )->execute(['h' => '$2y$10$G7Uez2bFRxy5McB2H7aD/uSk8yG5gLa6ka2YWygdf9CLdgffq8fOC']);
};
