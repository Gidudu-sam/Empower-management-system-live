<?php
/**
 * Populate share accounts data only
 * Run this if table already exists but needs data
 */

$rootPath = dirname(dirname(__DIR__));
require_once $rootPath . '/app/config/bootstrap_env.php';
require_once $rootPath . '/app/config/config.php';
require_once $rootPath . '/app/config/database.php';
require_once $rootPath . '/core/Autoloader.php';

echo "\n================================================================================\n";
echo "Populate Share Accounts Data\n";
echo "================================================================================\n\n";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Check table exists
    echo "[1/3] Checking member_share_accounts table...\n";
    $stmt = $pdo->query("SHOW TABLES LIKE 'member_share_accounts'");
    if ($stmt->rowCount() == 0) {
        echo "   ✗ Table does not exist. Run the full migration first.\n\n";
        exit(1);
    }
    echo "   ✓ Table exists\n\n";
    
    // Check if already populated
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM member_share_accounts");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    
    if ($count > 0) {
        echo "   ⚠ WARNING: Table already has $count records\n";
        echo "   Do you want to continue? This will add more accounts. (y/n): ";
        $handle = fopen ("php://stdin","r");
        $line = fgets($handle);
        if(trim($line) != 'y'){
            echo "   Cancelled.\n\n";
            exit(0);
        }
        fclose($handle);
        echo "\n";
    }
    
    echo "[2/3] Creating share accounts for members...\n";
    
    // Use the service to create accounts
    require_once $rootPath . '/app/services/MemberShareAccountService.php';
    $service = new MemberShareAccountService();
    
    $result = $service->createForAllMembers(1); // User ID 1 (admin)
    
    echo "   Total members processed: {$result['total_members']}\n";
    echo "   Accounts created: {$result['created']}\n";
    echo "   Failed: {$result['failed']}\n";
    
    if ($result['failed'] > 0) {
        echo "\n   Errors:\n";
        foreach ($result['errors'] as $error) {
            echo "   - $error\n";
        }
    }
    
    echo "\n[3/3] Verification...\n";
    
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active
        FROM member_share_accounts
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "   Total Share Accounts: {$stats['total']}\n";
    echo "   Active: {$stats['active']}\n\n";
    
    // Show sample
    $stmt = $pdo->query("
        SELECT 
            msa.account_number,
            m.member_number,
            CONCAT(m.first_name, ' ', m.last_name) as name,
            a.code as gl_code
        FROM member_share_accounts msa
        INNER JOIN members m ON m.id = msa.member_id
        INNER JOIN accounts a ON a.id = msa.account_id
        LIMIT 5
    ");
    
    echo "   Sample Accounts:\n";
    echo "   " . str_repeat("-", 80) . "\n";
    printf("   %-15s %-15s %-30s %-15s\n", "Share Acc", "Member No", "Name", "GL Code");
    echo "   " . str_repeat("-", 80) . "\n";
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        printf(
            "   %-15s %-15s %-30s %-15s\n",
            $row['account_number'],
            $row['member_number'],
            substr($row['name'], 0, 30),
            $row['gl_code']
        );
    }
    echo "   " . str_repeat("-", 80) . "\n\n";
    
    echo "================================================================================\n";
    echo "✓ Population Complete!\n";
    echo "================================================================================\n\n";
    
} catch (Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n\n";
    exit(1);
}
