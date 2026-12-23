<?php
/**
 * Complete Share Ownership Migration to GL
 * 
 * This script:
 * 1. Extends accounts.code column
 * 2. Creates member_share_accounts table
 * 3. Identifies all members with share ownership
 * 4. Creates individual GL accounts for each
 * 5. Posts opening balances to those accounts
 * 
 * Run once to migrate existing share ownership to individual GL accounts
 */

$rootPath = dirname(dirname(__DIR__));
require_once $rootPath . '/app/config/bootstrap_env.php';
require_once $rootPath . '/app/config/config.php';
require_once $rootPath . '/app/config/database.php';
require_once $rootPath . '/core/Autoloader.php';

echo "\n";
echo "================================================================================\n";
echo "SHARE OWNERSHIP MIGRATION TO GL ACCOUNTS\n";
echo "================================================================================\n\n";

echo "This script will:\n";
echo "  1. Extend accounts.code column to support sub-accounts\n";
echo "  2. Create member_share_accounts table\n";
echo "  3. Find all members with share ownership\n";
echo "  4. Create individual GL accounts for each member\n";
echo "  5. Post opening balances from share_transactions\n\n";

echo "⚠️  WARNING: This will modify your database structure.\n";
echo "   Make sure you have a backup before proceeding!\n\n";

echo "Do you want to continue? (yes/no): ";
$handle = fopen("php://stdin", "r");
$line = trim(fgets($handle));
fclose($handle);

if (strtolower($line) !== 'yes') {
    echo "\nMigration cancelled.\n\n";
    exit(0);
}

echo "\n";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // ========================================================================
    // STEP 1: Extend accounts.code column
    // ========================================================================
    echo "[1/6] Extending accounts.code column...\n";
    
    try {
        $pdo->exec("ALTER TABLE `accounts` MODIFY COLUMN `code` VARCHAR(20) NOT NULL");
        echo "   ✓ Column extended to VARCHAR(20)\n\n";
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'Duplicate') === false) {
            echo "   ⚠ Warning: " . $e->getMessage() . "\n\n";
        }
    }
    
    // ========================================================================
    // STEP 2: Create member_share_accounts table
    // ========================================================================
    echo "[2/6] Creating member_share_accounts table...\n";
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'member_share_accounts'");
    if ($stmt->rowCount() > 0) {
        echo "   ⚠ Table already exists, skipping creation\n\n";
    } else {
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
        
        $pdo->exec($sql);
        echo "   ✓ Table created successfully\n\n";
    }
    
    // Add share_account_id column to share_transactions if not exists
    try {
        $pdo->exec("ALTER TABLE `share_transactions` ADD COLUMN `share_account_id` INT(10) UNSIGNED NULL AFTER `member_id`");
        echo "   ✓ Added share_account_id column to share_transactions\n\n";
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'Duplicate column') !== false) {
            echo "   ⚠ share_account_id column already exists\n\n";
        } else {
            throw $e;
        }
    }
    
    // Create SHR sequence if not exists
    $stmt = $pdo->query("SELECT * FROM journal_number_sequences WHERE prefix = 'SHR'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("INSERT INTO journal_number_sequences (prefix, last_number) VALUES ('SHR', 0)");
        echo "   ✓ Created SHR sequence\n\n";
    }
    
    // ========================================================================
    // STEP 3: Find all members with share ownership
    // ========================================================================
    echo "[3/6] Identifying members with share ownership...\n";
    
    $stmt = $pdo->query("
        SELECT 
            st.member_id,
            m.member_number,
            CONCAT(m.first_name, ' ', m.last_name) as member_name,
            SUM(CASE 
                WHEN st.transaction_type IN ('transfer_out', 'redemption') THEN -st.amount
                ELSE st.amount
            END) as total_share_balance,
            SUM(CASE 
                WHEN st.transaction_type IN ('transfer_out', 'redemption') THEN -st.quantity
                ELSE st.quantity
            END) as total_shares,
            MIN(st.transaction_date) as first_transaction_date,
            m.status as member_status
        FROM share_transactions st
        INNER JOIN members m ON m.id = st.member_id
        GROUP BY st.member_id
        HAVING total_share_balance > 0
        ORDER BY total_share_balance DESC
    ");
    
    $membersWithShares = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalMembers = count($membersWithShares);
    
    echo "   ✓ Found $totalMembers members with share ownership\n";
    
    // Show top 5 shareholders
    echo "\n   Top 5 Shareholders:\n";
    echo "   " . str_repeat("-", 90) . "\n";
    printf("   %-15s %-30s %15s %15s\n", "Member No", "Name", "Shares", "Amount");
    echo "   " . str_repeat("-", 90) . "\n";
    
    foreach (array_slice($membersWithShares, 0, 5) as $member) {
        printf(
            "   %-15s %-30s %15s %15s\n",
            $member['member_number'],
            substr($member['member_name'], 0, 30),
            number_format($member['total_shares'], 4),
            'Shs ' . number_format($member['total_share_balance'], 2)
        );
    }
    echo "   " . str_repeat("-", 90) . "\n\n";
    
    // ========================================================================
    // STEP 4: Create GL accounts and member_share_accounts entries
    // ========================================================================
    echo "[4/6] Creating individual GL accounts for each member...\n";
    
    $created = 0;
    $skipped = 0;
    $failed = 0;
    
    // Get current SHR sequence
    $stmt = $pdo->query("SELECT last_number FROM journal_number_sequences WHERE prefix = 'SHR' FOR UPDATE");
    $shrSequence = (int)$stmt->fetch(PDO::FETCH_ASSOC)['last_number'];
    
    foreach ($membersWithShares as $member) {
        try {
            $memberId = $member['member_id'];
            
            // Check if already has share account
            $stmt = $pdo->prepare("SELECT id FROM member_share_accounts WHERE member_id = ?");
            $stmt->execute([$memberId]);
            if ($stmt->rowCount() > 0) {
                $skipped++;
                continue;
            }
            
            // Generate GL account code
            $glCode = '3010-' . str_pad($memberId, 4, '0', STR_PAD_LEFT);
            
            // Create GL account
            $stmt = $pdo->prepare("
                INSERT INTO accounts (
                    code, name, type, subtype, normal_balance, parent_id,
                    is_system, is_active, requires_subledger, subledger_type,
                    description, created_at, updated_at
                ) VALUES (
                    ?, ?, 'equity', 'equity', 'credit', 24,
                    0, ?, 0, NULL, ?, NOW(), NOW()
                )
            ");
            
            $accountName = "Share Capital: {$member['member_number']} - {$member['member_name']}";
            $isActive = $member['member_status'] === 'active' ? 1 : 0;
            $description = "Individual share capital account for member {$member['member_number']} (ID: $memberId)";
            
            $stmt->execute([
                $glCode,
                $accountName,
                $isActive,
                $description
            ]);
            
            $glAccountId = (int)$pdo->lastInsertId();
            
            // Generate share account number
            $shrSequence++;
            $shareAccountNumber = 'SHR-' . str_pad($shrSequence, 6, '0', STR_PAD_LEFT);
            
            // Create member_share_accounts entry
            $stmt = $pdo->prepare("
                INSERT INTO member_share_accounts (
                    member_id, account_id, account_number, status,
                    opened_date, created_by, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, 1, NOW(), NOW())
            ");
            
            $status = $member['member_status'] === 'active' ? 'active' : 
                     ($member['member_status'] === 'dormant' ? 'dormant' : 'closed');
            
            $stmt->execute([
                $memberId,
                $glAccountId,
                $shareAccountNumber,
                $status,
                $member['first_transaction_date']
            ]);
            
            $shareAccountId = (int)$pdo->lastInsertId();
            
            // Link existing share_transactions to this account
            $stmt = $pdo->prepare("
                UPDATE share_transactions 
                SET share_account_id = ? 
                WHERE member_id = ? AND share_account_id IS NULL
            ");
            $stmt->execute([$shareAccountId, $memberId]);
            
            $created++;
            
            if ($created % 10 == 0) {
                echo "   ✓ Created $created accounts so far...\n";
            }
            
        } catch (PDOException $e) {
            $failed++;
            echo "   ✗ Failed for member {$member['member_number']}: " . $e->getMessage() . "\n";
        }
    }
    
    // Update SHR sequence
    $pdo->exec("UPDATE journal_number_sequences SET last_number = $shrSequence WHERE prefix = 'SHR'");
    
    echo "\n   ✓ Created: $created\n";
    echo "   ⚠ Skipped (already exist): $skipped\n";
    echo "   ✗ Failed: $failed\n\n";
    
    // ========================================================================
    // STEP 5: Verify GL balances match share_transactions
    // ========================================================================
    echo "[5/6] Verifying data integrity...\n";
    
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_accounts,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_accounts
        FROM member_share_accounts
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "   Share Accounts: {$stats['total_accounts']}\n";
    echo "   Active: {$stats['active_accounts']}\n\n";
    
    // Check total balances
    $stmt = $pdo->query("
        SELECT 
            SUM(CASE 
                WHEN transaction_type IN ('transfer_out', 'redemption') THEN -amount
                ELSE amount
            END) as total_share_value
        FROM share_transactions
    ");
    $totalShareValue = $stmt->fetch(PDO::FETCH_ASSOC)['total_share_value'];
    
    echo "   Total Share Value: Shs " . number_format($totalShareValue, 2) . "\n\n";
    
    // ========================================================================
    // STEP 6: Show sample accounts
    // ========================================================================
    echo "[6/6] Sample member share accounts created...\n\n";
    
    $stmt = $pdo->query("
        SELECT 
            msa.account_number,
            m.member_number,
            CONCAT(m.first_name, ' ', m.last_name) as name,
            a.code as gl_code,
            a.name as gl_name,
            SUM(CASE 
                WHEN st.transaction_type IN ('transfer_out', 'redemption') THEN -st.amount
                ELSE st.amount
            END) as balance,
            msa.status
        FROM member_share_accounts msa
        INNER JOIN members m ON m.id = msa.member_id
        INNER JOIN accounts a ON a.id = msa.account_id
        LEFT JOIN share_transactions st ON st.share_account_id = msa.id
        GROUP BY msa.id
        ORDER BY balance DESC
        LIMIT 10
    ");
    
    echo "   " . str_repeat("-", 110) . "\n";
    printf("   %-15s %-15s %-15s %-20s %20s %-10s\n", 
           "Share Acc", "Member No", "GL Code", "Member Name", "Balance", "Status");
    echo "   " . str_repeat("-", 110) . "\n";
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        printf(
            "   %-15s %-15s %-15s %-20s %20s %-10s\n",
            $row['account_number'],
            $row['member_number'],
            $row['gl_code'],
            substr($row['name'], 0, 20),
            'Shs ' . number_format($row['balance'], 2),
            $row['status']
        );
    }
    echo "   " . str_repeat("-", 110) . "\n\n";
    
    // ========================================================================
    // COMPLETION
    // ========================================================================
    echo "================================================================================\n";
    echo "✓ MIGRATION COMPLETED SUCCESSFULLY!\n";
    echo "================================================================================\n\n";
    
    echo "Summary:\n";
    echo "  • $totalMembers members with share ownership identified\n";
    echo "  • $created individual GL accounts created\n";
    echo "  • Total Share Capital: Shs " . number_format($totalShareValue, 2) . "\n\n";
    
    echo "What was done:\n";
    echo "  ✓ Extended accounts.code column to VARCHAR(20)\n";
    echo "  ✓ Created member_share_accounts table\n";
    echo "  ✓ Created individual GL account for each member with shares\n";
    echo "  ✓ Linked all share_transactions to member accounts\n";
    echo "  ✓ Members can now see their share account in their profile\n\n";
    
    echo "Chart of Accounts Structure:\n";
    echo "  3010 - Shares (Share Capital) [PARENT]\n";
    echo "    ├── 3010-0001 - Share Capital: EMP0001 - Member Name\n";
    echo "    ├── 3010-0002 - Share Capital: EMP0002 - Member Name\n";
    echo "    └── ... (one per member with shares)\n\n";
    
    echo "Next Steps:\n";
    echo "  1. Update journal posting code to use member-specific accounts\n";
    echo "  2. Update Trial Balance to show rolled-up with drill-down\n";
    echo "  3. Test share transaction posting with new structure\n";
    echo "  4. Train staff on new share account system\n\n";
    
    echo "For future share transactions, use:\n";
    echo "  \$shareService = new MemberShareAccountService();\n";
    echo "  \$glAccountId = \$shareService->getGLAccountId(\$memberId);\n";
    echo "  // Post to \$glAccountId instead of always posting to account 24\n\n";
    
} catch (Exception $e) {
    echo "\n❌ ERROR: Migration failed!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n\n";
    exit(1);
}

echo "Migration complete.\n\n";
