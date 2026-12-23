<?php
$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) die('Connection failed');

echo "=== ACCOUNTS TABLE STRUCTURE ===" . PHP_EOL;
$result = $mysqli->query("SHOW CREATE TABLE accounts");
$row = $result->fetch_assoc();
echo $row['Create Table'] . PHP_EOL . PHP_EOL;

echo "=== CURRENT 3010 ACCOUNTS ===" . PHP_EOL;
$result = $mysqli->query("SELECT id, code, name FROM accounts WHERE code LIKE '3010%' ORDER BY code");
while ($row = $result->fetch_assoc()) {
    echo "ID: {$row['id']} | Code: '{$row['code']}' | Name: {$row['name']}" . PHP_EOL;
}

echo PHP_EOL . "=== TEST INSERT ===" . PHP_EOL;
$testCode = '3010-TEST';
$testName = 'Test Sub Account';
$result = $mysqli->query("
    INSERT INTO accounts (code, name, type, normal_balance, is_active, created_at, updated_at)
    VALUES ('{$testCode}', '{$testName}', 'equity', 'credit', 1, NOW(), NOW())
");

if ($result) {
    echo "✓ Successfully inserted test account: {$testCode}" . PHP_EOL;
    $mysqli->query("DELETE FROM accounts WHERE code = '{$testCode}'");
} else {
    echo "✗ Failed to insert: " . $mysqli->error . PHP_EOL;
}

$mysqli->close();
