<?php
require_once __DIR__ . '/includes/db.php';

try {
    $pdo = getPDO();
    $sql = "
    CREATE TABLE IF NOT EXISTS ous (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ou_path VARCHAR(255) UNIQUE NOT NULL,
        description VARCHAR(255)
    );

    CREATE TABLE IF NOT EXISTS user_ous (
        user_id INT,
        ou_id INT,
        PRIMARY KEY (user_id, ou_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (ou_id) REFERENCES ous(id) ON DELETE CASCADE
    );
    ";
    
    $pdo->exec($sql);
    echo "Database migrated successfully.\n";
} catch (PDOException $e) {
    echo "Error migrating database: " . $e->getMessage() . "\n";
}
