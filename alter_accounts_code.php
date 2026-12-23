<?php
/**
 * Alter accounts.code from CHAR(4) to VARCHAR(20)
 * to support sub-account codes like 3010-0001
 */

$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) die('Connection failed: ' . $mysqli->connect_error);

echo "=== ALTER ACCOUNTS TABLE ===" . PHP_EOL . PHP_EOL;

echo "Current structure:" . PHP_EOL;
$result = $mysqli->query("DESCRIBE accounts");
while ($row = $result->fetch_assoc()) {
    if ($row['Field'] == 'code') {
        echo "  code: {$row['Type']}" . PHP_EOL;
    }
}

echo PHP_EOL . "Altering code column from CHAR(4) to VARCHAR(20)..." . PHP_EOL;

$result = $mysqli->query("ALTER TABLE accounts MODIFY COLUMN code VARCHAR(20) NOT NULL");

if ($result) {
    echo "✅ Successfully altered accounts.code to VARCHAR(20)" . PHP_EOL . PHP_EOL;
    
    // Verify
    echo "New structure:" . PHP_EOL;
    $result = $mysqli->query("DESCRIBE accounts");
    while ($row = $result->fetch_assoc()) {
        if ($row['Field'] == 'code') {
            echo "  code: {$row['Type']}" . PHP_EOL;
        }
    }
    
    // Test insert
    echo PHP_EOL . "Testing sub-account insert..." . PHP_EOL;
    $testCode = '3010-TEST';
    $testName = 'Test Sub Account';
    $result = $mysqli->query("
        INSERT INTO accounts (code, name, type, subtype, normal_balance, is_active, created_at, updated_at)
        VALUES ('{$testCode}', '{$testName}', 'equity', '', 'credit', 1, NOW(), NOW())
    ");
    
    if ($result) {
        echo "✓ Test insert successful! Sub-accounts will work now." . PHP_EOL;
        $mysqli->query("DELETE FROM accounts WHERE code = '{$testCode}'");
    } else {
        echo "✗ Test insert failed: " . $mysqli->error . PHP_EOL;
    }
    
} else {
    echo "❌ ERROR: " . $mysqli->error . PHP_EOL;
}

$mysqli->close();
