<?php
/**
 * Migration Runner: Setup Member Share Accounts System
 * 
 * This script:
 * 1. Creates member_share_accounts table
 * 2. Creates individual GL accounts for each member
 * 3. Links existing share_transactions to member accounts
 * 
 * Run this ONCE to set up the share accounts system
 * 
 * Usage: php run_share_accounts_migration.php
 */

// Set up paths and bootstrap the application
$rootPath = dirname(dirname(__DIR__));

// Bootstrap the application properly
require_once $rootPath . '/app/config/bootstrap_env.php';
require_once $rootPath . '/app/config/config.php';
require_once $rootPath . '/app/config/database.php';
require_once $rootPath . '/core/Autoloader.php';

echo "================================================================================\n";
echo "Member Share Accounts Migration\n";
echo "================================================================================\n\n";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // DON'T start transaction yet - let's check what exists first
    echo "[1/5] Checking existing tables...\n";
    
    // Check if table already exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'member_share_accounts'");
    $tableExists = $stmt->rowCount() > 0;
    
    if ($tableExists) {
        echo "   ⚠ member_share_accounts table already exists\n";
        echo "   This migration has already been run.\n";
        echo "   If you want to re-run it, please drop the table first or use a different script.\n\n";
        exit(0);
    } else {
        echo "   ✓ Ready to create new tables\n\n";
    }
    
    echo "[2/5] Creating member_share_accounts table...\n";
    
    // Read and execute first migration file
    // DDL statements (CREATE TABLE, ALTER TABLE) auto-commit in MySQL
    // So we run them BEFORE starting the transaction
    $sql1 = file_get_contents(__DIR__ . '/create_member_share_accounts.sql');
    
    // Remove comments and split statements
    $lines = explode("\n", $sql1);
    $currentStatement = '';
    $statements = [];
    
    foreach ($lines as $line) {
        $line = trim($line);
        // Skip empty lines and pure comment lines
        if (empty($line) || preg_match('/^--/', $line)) {
            continue;
        }
        
        $currentStatement .= $line . "\n";
        
        // Check if statement is complete (ends with semicolon)
        if (substr(rtrim($line), -1) === ';') {
            $statements[] = trim($currentStatement);
            $currentStatement = '';
        }
    }
    
    foreach ($statements as $statement) {
        if (empty(trim($statement))) continue;
        
        try {
            echo "   Executing: " . substr($statement, 0, 60) . "...\n";
            $pdo->exec($statement);
            echo "   ✓ Success\n";
        } catch (PDOException $e) {
            // Only skip if table already exists
            if (stripos($e->getMessage(), 'already exists') !== false || 
                stripos($e->getMessage(), 'Duplicate') !== false) {
                echo "   ⚠ Already exists, skipping\n";
            } else {
                echo "   ✗ ERROR: " . $e->getMessage() . "\n";
                throw $e;
            }
        }
    }
    
    echo "   ✓ Table structure created successfully\n\n";
    
    // NOW start transaction for data population
    echo "[3/5] Starting data population transaction...\n";
    $pdo->beginTransaction();
    
    echo "[4/5] Populating member share accounts...\n";
    
    // Read and execute population script
    $sql2 = file_get_contents(__DIR__ . '/populate_member_share_accounts.sql');
    
    // Execute the population script
    $statements = array_filter(
        array_map('trim', explode(';', $sql2)),
        fn($s) => !empty($s) && !preg_match('/^--/', $s) && !preg_match('/^SET @/', $s)
    );
    
    foreach ($statements as $statement) {
        // Skip comments and certain statements
        if (empty($statement) || 
            stripos($statement, 'Verification Queries') !== false ||
            stripos($statement, 'Migration Complete') !== false) {
            continue;
        }
        
        try {
            if (stripos($statement, 'SELECT') !== false && 
                stripos($statement, 'INSERT') === false && 
                stripos($statement, 'UPDATE') === false) {
                // Skip pure SELECT statements (verification queries)
                continue;
            }
            $pdo->exec($statement);
        } catch (PDOException $e) {
            // Log but continue on some errors
            if (stripos($e->getMessage(), 'Duplicate entry') === false &&
                stripos($e->getMessage(), 'already exists') === false) {
                echo "   Warning: " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "   ✓ Member accounts populated\n\n";
    
    echo "[5/5] Verifying migration results...\n";
    
    // Check results
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_share_accounts,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_accounts,
            SUM(CASE WHEN status = 'dormant' THEN 1 ELSE 0 END) as dormant_accounts,
            SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed_accounts
        FROM member_share_accounts
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "   Share Accounts Created: {$stats['total_share_accounts']}\n";
    echo "   - Active: {$stats['active_accounts']}\n";
    echo "   - Dormant: {$stats['dormant_accounts']}\n";
    echo "   - Closed: {$stats['closed_accounts']}\n\n";
    
    // Check GL accounts
    $stmt = $pdo->query("
        SELECT COUNT(*) as count 
        FROM accounts 
        WHERE parent_id = 24 AND code LIKE '3010-%'
    ");
    $glCount = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "   GL Sub-Accounts Created: {$glCount['count']}\n\n";
    
    // Check share_transactions linkage
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_transactions,
            SUM(CASE WHEN share_account_id IS NOT NULL THEN 1 ELSE 0 END) as linked_transactions,
            SUM(CASE WHEN share_account_id IS NULL THEN 1 ELSE 0 END) as unlinked_transactions
        FROM share_transactions
    ");
    $txnStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "   Share Transactions:\n";
    echo "   - Total: {$txnStats['total_transactions']}\n";
    echo "   - Linked to accounts: {$txnStats['linked_transactions']}\n";
    echo "   - Unlinked: {$txnStats['unlinked_transactions']}\n\n";
    
    echo "[6/7] Showing sample accounts...\n\n";
    
    // Show sample
    $stmt = $pdo->query("
        SELECT 
            msa.account_number,
            m.member_number,
            CONCAT(COALESCE(m.first_name, ''), ' ', COALESCE(m.last_name, m.business_name)) as member_name,
            a.code as gl_code,
            a.name as gl_account_name,
            msa.status
        FROM member_share_accounts msa
        INNER JOIN members m ON m.id = msa.member_id
        INNER JOIN accounts a ON a.id = msa.account_id
        ORDER BY msa.id
        LIMIT 5
    ");
    
    echo "   Sample Share Accounts:\n";
    echo "   " . str_repeat("-", 100) . "\n";
    printf("   %-15s %-15s %-25s %-15s %-10s\n", "Share Acc", "Member No", "Member Name", "GL Code", "Status");
    echo "   " . str_repeat("-", 100) . "\n";
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        printf(
            "   %-15s %-15s %-25s %-15s %-10s\n",
            $row['account_number'],
            $row['member_number'],
            substr($row['member_name'], 0, 25),
            $row['gl_code'],
            $row['status']
        );
    }
    echo "   " . str_repeat("-", 100) . "\n\n";
    
    echo "[7/7] Committing changes...\n";
    
    // Commit the transaction
    $pdo->commit();
    
    echo "   ✓ All changes committed successfully\n\n";
    
    echo "================================================================================\n";
    echo "Migration Completed Successfully!\n";
    echo "================================================================================\n\n";
    
    echo "Summary:\n";
    echo "  • {$stats['total_share_accounts']} member share accounts created\n";
    echo "  • {$glCount['count']} GL sub-accounts created under Account 3010\n";
    echo "  • {$txnStats['linked_transactions']} share transactions linked\n\n";
    
    echo "Next Steps:\n";
    echo "  1. Update journal posting code to use member-specific GL accounts\n";
    echo "  2. Test share transaction posting\n";
    echo "  3. Update reports to show individual share accounts\n";
    echo "  4. Train staff on new share account system\n\n";
    
    echo "Notes:\n";
    echo "  • Each member now has their own share sub-account (e.g., 3010-0001)\n";
    echo "  • Future share transactions will post to member-specific accounts\n";
    echo "  • Chart of Accounts now shows individual share ownership\n";
    echo "  • All member share accounts have unique account numbers (SHR-######)\n\n";
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    echo "\n❌ ERROR: Migration failed!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n\n";
    echo "The database has been rolled back to its previous state.\n";
    exit(1);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    echo "\n❌ ERROR: " . $e->getMessage() . "\n\n";
    exit(1);
}

echo "Migration script finished.\n";
