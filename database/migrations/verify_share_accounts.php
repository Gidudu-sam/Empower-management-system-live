<?php
/**
 * Verification Script: Member Share Accounts System
 * 
 * Run this script AFTER the migration to verify everything is set up correctly
 * 
 * Usage: php verify_share_accounts.php
 */

$rootPath = dirname(dirname(__DIR__));

// Bootstrap the application properly
require_once $rootPath . '/app/config/bootstrap_env.php';
require_once $rootPath . '/app/config/config.php';
require_once $rootPath . '/app/config/database.php';
require_once $rootPath . '/core/Autoloader.php';

echo "\n";
echo "================================================================================\n";
echo "Share Accounts System Verification\n";
echo "================================================================================\n\n";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $allPassed = true;
    
    // Test 1: Check if member_share_accounts table exists
    echo "[Test 1] Checking if member_share_accounts table exists...\n";
    try {
        $pdo->query("SELECT 1 FROM member_share_accounts LIMIT 1");
        echo "   ✓ PASS: Table exists\n\n";
    } catch (PDOException $e) {
        echo "   ✗ FAIL: Table does not exist\n\n";
        $allPassed = false;
    }
    
    // Test 2: Check if share_account_id column exists in share_transactions
    echo "[Test 2] Checking if share_transactions has share_account_id column...\n";
    try {
        $stmt = $pdo->query("DESCRIBE share_transactions share_account_id");
        if ($stmt->rowCount() > 0) {
            echo "   ✓ PASS: Column exists\n\n";
        } else {
            echo "   ✗ FAIL: Column does not exist\n\n";
            $allPassed = false;
        }
    } catch (PDOException $e) {
        echo "   ✗ FAIL: Column does not exist\n\n";
        $allPassed = false;
    }
    
    // Test 3: Check if SHR sequence exists
    echo "[Test 3] Checking if SHR sequence exists...\n";
    $stmt = $pdo->query("SELECT * FROM journal_number_sequences WHERE prefix = 'SHR'");
    if ($stmt->rowCount() > 0) {
        $seq = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "   ✓ PASS: Sequence exists (last_number: {$seq['last_number']})\n\n";
    } else {
        echo "   ✗ FAIL: SHR sequence not found\n\n";
        $allPassed = false;
    }
    
    // Test 4: Check member_share_accounts data
    echo "[Test 4] Checking member_share_accounts population...\n";
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN account_id IS NOT NULL THEN 1 ELSE 0 END) as with_gl_account,
            SUM(CASE WHEN account_number IS NOT NULL THEN 1 ELSE 0 END) as with_account_number
        FROM member_share_accounts
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($stats['total'] > 0) {
        echo "   ✓ PASS: {$stats['total']} share accounts exist\n";
        echo "   ✓ PASS: {$stats['with_gl_account']} linked to GL accounts\n";
        echo "   ✓ PASS: {$stats['with_account_number']} have account numbers\n\n";
    } else {
        echo "   ✗ FAIL: No share accounts found (run populate script)\n\n";
        $allPassed = false;
    }
    
    // Test 5: Check GL accounts created
    echo "[Test 5] Checking GL sub-accounts under 3010...\n";
    $stmt = $pdo->query("
        SELECT COUNT(*) as count 
        FROM accounts 
        WHERE parent_id = 24 AND code LIKE '3010-%'
    ");
    $glCount = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($glCount['count'] > 0) {
        echo "   ✓ PASS: {$glCount['count']} GL sub-accounts created\n\n";
    } else {
        echo "   ✗ FAIL: No GL sub-accounts found\n\n";
        $allPassed = false;
    }
    
    // Test 6: Check data integrity
    echo "[Test 6] Checking data integrity...\n";
    
    // Check if all member_share_accounts have valid member_id
    $stmt = $pdo->query("
        SELECT COUNT(*) as count 
        FROM member_share_accounts msa 
        LEFT JOIN members m ON m.id = msa.member_id 
        WHERE m.id IS NULL
    ");
    $orphaned = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($orphaned['count'] == 0) {
        echo "   ✓ PASS: All share accounts have valid members\n";
    } else {
        echo "   ✗ FAIL: {$orphaned['count']} orphaned share accounts\n";
        $allPassed = false;
    }
    
    // Check if all member_share_accounts have valid account_id
    $stmt = $pdo->query("
        SELECT COUNT(*) as count 
        FROM member_share_accounts msa 
        LEFT JOIN accounts a ON a.id = msa.account_id 
        WHERE a.id IS NULL
    ");
    $invalidGL = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($invalidGL['count'] == 0) {
        echo "   ✓ PASS: All share accounts link to valid GL accounts\n";
    } else {
        echo "   ✗ FAIL: {$invalidGL['count']} share accounts with invalid GL links\n";
        $allPassed = false;
    }
    
    // Check for duplicate member_share_accounts
    $stmt = $pdo->query("
        SELECT member_id, COUNT(*) as count 
        FROM member_share_accounts 
        GROUP BY member_id 
        HAVING count > 1
    ");
    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($duplicates) == 0) {
        echo "   ✓ PASS: No duplicate share accounts per member\n\n";
    } else {
        echo "   ✗ FAIL: " . count($duplicates) . " members have duplicate share accounts\n\n";
        $allPassed = false;
    }
    
    // Test 7: Check share_transactions linkage
    echo "[Test 7] Checking share_transactions linkage...\n";
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN share_account_id IS NOT NULL THEN 1 ELSE 0 END) as linked,
            SUM(CASE WHEN share_account_id IS NULL THEN 1 ELSE 0 END) as unlinked
        FROM share_transactions
    ");
    $txnStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($txnStats['total'] > 0) {
        $linkPercent = round(($txnStats['linked'] / $txnStats['total']) * 100, 1);
        echo "   • Total transactions: {$txnStats['total']}\n";
        echo "   • Linked: {$txnStats['linked']} ({$linkPercent}%)\n";
        echo "   • Unlinked: {$txnStats['unlinked']}\n";
        
        if ($txnStats['unlinked'] == 0) {
            echo "   ✓ PASS: All transactions linked\n\n";
        } else {
            echo "   ⚠ WARNING: Some transactions not linked (may need manual fix)\n\n";
        }
    } else {
        echo "   ℹ INFO: No share transactions exist yet\n\n";
    }
    
    // Test 8: Sample data verification
    echo "[Test 8] Sample share accounts...\n";
    $stmt = $pdo->query("
        SELECT 
            msa.account_number,
            m.member_number,
            CONCAT(COALESCE(m.first_name, ''), ' ', COALESCE(m.last_name, m.business_name)) as member_name,
            a.code as gl_code,
            a.name as gl_name,
            msa.status
        FROM member_share_accounts msa
        INNER JOIN members m ON m.id = msa.member_id
        INNER JOIN accounts a ON a.id = msa.account_id
        ORDER BY msa.id
        LIMIT 3
    ");
    
    $samples = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($samples) > 0) {
        echo "   " . str_repeat("-", 110) . "\n";
        printf("   %-15s %-15s %-25s %-15s %-10s\n", "Share Acc", "Member No", "Member Name", "GL Code", "Status");
        echo "   " . str_repeat("-", 110) . "\n";
        
        foreach ($samples as $row) {
            printf(
                "   %-15s %-15s %-25s %-15s %-10s\n",
                $row['account_number'],
                $row['member_number'],
                substr($row['member_name'], 0, 25),
                $row['gl_code'],
                $row['status']
            );
        }
        echo "   " . str_repeat("-", 110) . "\n";
        echo "   ✓ Sample data looks good\n\n";
    } else {
        echo "   ✗ No sample data available\n\n";
    }
    
    // Test 9: Check if services/models exist
    echo "[Test 9] Checking if required files exist...\n";
    
    $files = [
        'app/models/MemberShareAccountModel.php' => 'MemberShareAccountModel',
        'app/services/MemberShareAccountService.php' => 'MemberShareAccountService',
    ];
    
    foreach ($files as $file => $name) {
        $fullPath = $rootPath . '/' . $file;
        if (file_exists($fullPath)) {
            echo "   ✓ PASS: $name exists\n";
        } else {
            echo "   ✗ FAIL: $name not found at $file\n";
            $allPassed = false;
        }
    }
    echo "\n";
    
    // Final summary
    echo "================================================================================\n";
    if ($allPassed) {
        echo "✓ ALL TESTS PASSED - Share Accounts System Ready!\n";
        echo "================================================================================\n\n";
        
        echo "Next Steps:\n";
        echo "  1. Update journal posting code to use member-specific GL accounts\n";
        echo "  2. Test share transaction posting with a test member\n";
        echo "  3. Update reports to display individual share accounts\n";
        echo "  4. Update member registration to auto-create share accounts\n\n";
        
        echo "Quick Start:\n";
        echo "  require_once 'app/services/MemberShareAccountService.php';\n";
        echo "  \$service = new MemberShareAccountService();\n";
        echo "  \$glAccountId = \$service->getGLAccountId(\$memberId);\n";
        echo "  // Use \$glAccountId when posting journal entries\n\n";
        
    } else {
        echo "✗ SOME TESTS FAILED - Review errors above\n";
        echo "================================================================================\n\n";
        echo "Troubleshooting:\n";
        echo "  1. Run the migration script: php run_share_accounts_migration.php\n";
        echo "  2. Check database connection settings\n";
        echo "  3. Verify database user has proper permissions\n";
        echo "  4. Check for SQL errors in the migration output\n\n";
    }
    
} catch (Exception $e) {
    echo "\n❌ ERROR: Verification failed!\n";
    echo "Error: " . $e->getMessage() . "\n\n";
    exit(1);
}
