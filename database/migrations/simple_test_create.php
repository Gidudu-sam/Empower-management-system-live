<?php

$rootPath = dirname(dirname(__DIR__));
require_once $rootPath . '/app/config/bootstrap_env.php';
require_once $rootPath . '/app/config/config.php';
require_once $rootPath . '/app/config/database.php';
require_once $rootPath . '/core/Autoloader.php';

echo "Testing table creation...\n\n";

$db = Database::getInstance();
$pdo = $db->getConnection();

echo "1. Checking if table exists...\n";
$stmt = $pdo->query("SHOW TABLES LIKE 'member_share_accounts'");
echo "   Result: " . ($stmt->rowCount() > 0 ? "EXISTS" : "DOES NOT EXIST") . "\n\n";

if ($stmt->rowCount() == 0) {
    echo "2. Creating table...\n";
    $sql = "CREATE TABLE `member_share_accounts` (
        `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
        `member_id` INT(10) UNSIGNED NOT NULL,
        `account_id` INT(10) UNSIGNED NOT NULL,
        `account_number` VARCHAR(20) NOT NULL UNIQUE,
        `status` ENUM('active', 'closed', 'dormant') NOT NULL DEFAULT 'active',
        `opened_date` DATE NOT NULL,
        `closed_date` DATE NULL,
        `closed_by` INT(10) UNSIGNED NULL,
        `closed_reason` TEXT NULL,
        `created_by` INT(10) UNSIGNED NOT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `unique_member_share_account` (`member_id`),
        UNIQUE KEY `unique_account_link` (`account_id`),
        KEY `idx_account_number` (`account_number`),
        KEY `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    try {
        $pdo->exec($sql);
        echo "   ✓ Table created successfully!\n\n";
    } catch (PDOException $e) {
        echo "   ✗ Error: " . $e->getMessage() . "\n\n";
        exit(1);
    }
    
    echo "3. Verifying table exists...\n";
    $stmt = $pdo->query("SHOW TABLES LIKE 'member_share_accounts'");
    echo "   Result: " . ($stmt->rowCount() > 0 ? "EXISTS" : "DOES NOT EXIST") . "\n\n";
    
    echo "✓ Test successful!\n";
} else {
    echo "Table already exists. No action taken.\n";
}
