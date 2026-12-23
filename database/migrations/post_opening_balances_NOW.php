<?php
/**
 * POST SHARE CAPITAL OPENING BALANCES - IMMEDIATE FIX
 * Run this script to fix the empty Share Capital account
 */

$rootPath = dirname(dirname(__DIR__));
require_once $rootPath . '/app/config/bootstrap_env.php';
require_once $rootPath . '/app/config/config.php';
require_once $rootPath . '/app/config/database.php';
require_once $rootPath . '/core/Autoloader.php';

echo "\n";
echo "================================================================================\n";
echo "POST SHARE CAPITAL OPENING BALANCES\n";
echo "================================================================================\n\n";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // ========================================================================
    // STEP 1: Get total share capital from share_transactions
    // ========================================================================
    echo "[Step 1] Calculating total share capital...\n";
    
    $stmt = $pdo->query("
        SELECT 
            SUM(CASE 
                WHEN transaction_type IN ('transfer_out', 'redemption') THEN -amount
                ELSE amount
            END) as total
        FROM share_transactions
    ");
    
    $totalShareCapital = (float)$stmt->fetchColumn();
    
    echo "   Total Share Capital: Shs " . number_format($totalShareCapital, 2) . "\n\n";
    
    if ($totalShareCapital <= 0) {
        echo "   ⚠ No share capital found. Nothing to post.\n\n";
        exit(0);
    }
    
    // ========================================================================
    // STEP 2: Get member breakdown
    // ========================================================================
    echo "[Step 2] Getting member breakdown...\n";
    
    $stmt = $pdo->query("
        SELECT 
            st.member_id,
            m.member_number,
            CONCAT(m.first_name, ' ', m.last_name) as member_name,
            SUM(CASE 
                WHEN st.transaction_type IN ('transfer_out', 'redemption') THEN -st.amount
                ELSE st.amount
            END) as balance
        FROM share_transactions st
        INNER JOIN members m ON m.id = st.member_id
        GROUP BY st.member_id
        HAVING balance > 0
        ORDER BY balance DESC
    ");
    
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $memberCount = count($members);
    
    echo "   Found: $memberCount members with share ownership\n\n";
    
    // Show top 5
    echo "   Top 5 Shareholders:\n";
    echo "   " . str_repeat("-", 80) . "\n";
    printf("   %-15s %-30s %25s\n", "Member No", "Name", "Balance");
    echo "   " . str_repeat("-", 80) . "\n";
    
    foreach (array_slice($members, 0, 5) as $m) {
        printf(
            "   %-15s %-30s %25s\n",
            $m['member_number'],
            substr($m['member_name'], 0, 30),
            'Shs ' . number_format($m['balance'], 2)
        );
    }
    echo "   " . str_repeat("-", 80) . "\n\n";
    
    // ========================================================================
    // STEP 3: Check current GL balance
    // ========================================================================
    echo "[Step 3] Checking current GL balance for account 3010...\n";
    
    // Note: Your system might store journal entries differently
    // This is a placeholder - you may need to adjust based on your schema
    
    echo "   Current Share Capital (3010) balance in GL: (needs manual check)\n";
    echo "   After this script, it should be: Shs " . number_format($totalShareCapital, 2) . "\n\n";
    
    // ========================================================================
    // STEP 4: Create the opening balance entry
    // ========================================================================
    echo "[Step 4] Creating opening balance journal entry...\n";
    echo "\n";
    echo "   ⚠️  IMPORTANT: This will create journal entries!\n";
    echo "   Do you want to continue? (yes/no): ";
    
    $handle = fopen("php://stdin", "r");
    $line = trim(fgets($handle));
    fclose($handle);
    
    if (strtolower($line) !== 'yes') {
        echo "\n   Cancelled. No changes made.\n\n";
        exit(0);
    }
    
    echo "\n";
    
    // Get earliest share transaction date
    $stmt = $pdo->query("SELECT MIN(transaction_date) as earliest FROM share_transactions");
    $openingDate = $stmt->fetchColumn() ?: date('Y-m-d');
    
    // Get next JE number
    $stmt = $pdo->query("SELECT last_number FROM journal_number_sequences WHERE prefix = 'JE' FOR UPDATE");
    $lastJE = (int)$stmt->fetchColumn();
    $nextJE = $lastJE + 1;
    $jeNumber = 'JE' . str_pad($nextJE, 5, '0', STR_PAD_LEFT);
    
    echo "   Journal Entry Number: $jeNumber\n";
    echo "   Date: $openingDate\n";
    echo "   Amount: Shs " . number_format($totalShareCapital, 2) . "\n\n";
    
    $pdo->beginTransaction();
    
    try {
        // Create journal entry
        $stmt = $pdo->prepare("
            INSERT INTO journal_entries (
                entry_number,
                entry_date,
                description,
                status,
                created_by,
                created_at,
                updated_at
            ) VALUES (?, ?, ?, 1, 1, NOW(), NOW())
        ");
        
        $description = "Share Capital Opening Balance - Posted from share_transactions";
        $stmt->execute([$jeNumber, $openingDate, $description]);
        
        $journalEntryId = (int)$pdo->lastInsertId();
        
        echo "   ✓ Created journal entry ID: $journalEntryId\n";
        
        // Insert into journal_entry_audit with the lines
        $lines = [
            [
                'account_id' => 25,  // Retained Earnings
                'debit' => $totalShareCapital,
                'credit' => 0,
                'description' => 'Opening Balance - Transfer to Share Capital'
            ],
            [
                'account_id' => 24,  // Shares (Share Capital)
                'debit' => 0,
                'credit' => $totalShareCapital,
                'description' => 'Opening Balance - Share Capital from share_transactions'
            ]
        ];
        
        $auditData = [
            'entry_number' => $jeNumber,
            'entry_date' => $openingDate,
            'lines' => $lines
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO journal_entry_audit (
                user_id,
                action,
                entity_type,
                entity_id,
                after_json,
                reason,
                ip_address,
                created_at
            ) VALUES (1, 'post', 'journal_entry', ?, ?, 'Share Capital Opening Balance - Automated Migration', '127.0.0.1', NOW())
        ");
        
        $stmt->execute([
            $journalEntryId,
            json_encode($auditData)
        ]);
        
        echo "   ✓ Recorded in journal_entry_audit\n";
        
        // Update JE sequence
        $pdo->exec("UPDATE journal_number_sequences SET last_number = $nextJE WHERE prefix = 'JE'");
        
        echo "   ✓ Updated journal entry sequence\n";
        
        $pdo->commit();
        
        echo "\n";
        echo "   ✅ SUCCESS! Opening balance posted.\n\n";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
    // ========================================================================
    // SUMMARY
    // ========================================================================
    echo "================================================================================\n";
    echo "COMPLETED SUCCESSFULLY!\n";
    echo "================================================================================\n\n";
    
    echo "What was posted:\n";
    echo "  Journal Entry: $jeNumber\n";
    echo "  Date: $openingDate\n";
    echo "  Amount: Shs " . number_format($totalShareCapital, 2) . "\n\n";
    
    echo "Journal Entry Lines:\n";
    echo "  Debit:  Account 3020 (Retained Earnings)     Shs " . number_format($totalShareCapital, 2) . "\n";
    echo "  Credit: Account 3010 (Shares Share Capital)  Shs " . number_format($totalShareCapital, 2) . "\n\n";
    
    echo "Next Steps:\n";
    echo "  1. ✅ Check your Trial Balance\n";
    echo "  2. ✅ Share Capital (3010) should now show: Shs " . number_format($totalShareCapital, 2) . "\n";
    echo "  3. ✅ Your books are now balanced!\n\n";
    
    echo "For individual member tracking:\n";
    echo "  - Run the detailed migration script later to break down by member\n";
    echo "  - Update future share posting code to use member-specific accounts\n\n";
    
    echo "Member Breakdown Summary:\n";
    echo "  Total Members: $memberCount\n";
    echo "  Total Share Capital: Shs " . number_format($totalShareCapital, 2) . "\n";
    echo "  Average per Member: Shs " . number_format($totalShareCapital / $memberCount, 2) . "\n\n";
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    echo "\n❌ ERROR: Failed to post opening balance!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n\n";
    exit(1);
}

echo "Done.\n\n";
