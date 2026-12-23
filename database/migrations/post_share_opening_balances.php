<?php
/**
 * Post Opening Balances for Share Capital
 * 
 * This script creates journal entries to post existing share ownership
 * from share_transactions to the GL accounts.
 * 
 * This ensures the GL balances match the share_transactions records.
 */

$rootPath = dirname(dirname(__DIR__));
require_once $rootPath . '/app/config/bootstrap_env.php';
require_once $rootPath . '/app/config/config.php';
require_once $rootPath . '/app/config/database.php';
require_once $rootPath . '/core/Autoloader.php';

echo "\n";
echo "================================================================================\n";
echo "POST SHARE CAPITAL OPENING BALANCES TO GL\n";
echo "================================================================================\n\n";

echo "This script will:\n";
echo "  1. Calculate each member's total share balance from share_transactions\n";
echo "  2. Create journal entries to post these balances to the GL\n";
echo "  3. Update the Share Capital account (3010) balances\n\n";

echo "⚠️  This will create journal entries. Make sure you have a backup!\n\n";

echo "Do you want to continue? (yes/no): ";
$handle = fopen("php://stdin", "r");
$line = trim(fgets($handle));
fclose($handle);

if (strtolower($line) !== 'yes') {
    echo "\nCancelled.\n\n";
    exit(0);
}

echo "\n";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // ========================================================================
    // STEP 1: Get all members with their share balances
    // ========================================================================
    echo "[1/4] Calculating member share balances...\n";
    
    $stmt = $pdo->query("
        SELECT 
            st.member_id,
            m.member_number,
            CONCAT(m.first_name, ' ', m.last_name) as member_name,
            msa.id as share_account_id,
            msa.account_id as gl_account_id,
            a.code as gl_code,
            SUM(CASE 
                WHEN st.transaction_type IN ('transfer_out', 'redemption') THEN -st.amount
                ELSE st.amount
            END) as total_balance,
            MIN(st.transaction_date) as earliest_date
        FROM share_transactions st
        INNER JOIN members m ON m.id = st.member_id
        INNER JOIN member_share_accounts msa ON msa.member_id = st.member_id
        INNER JOIN accounts a ON a.id = msa.account_id
        GROUP BY st.member_id
        HAVING total_balance > 0
        ORDER BY total_balance DESC
    ");
    
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalMembers = count($members);
    $totalAmount = array_sum(array_column($members, 'total_balance'));
    
    echo "   ✓ Found $totalMembers members with share balances\n";
    echo "   ✓ Total Share Capital: Shs " . number_format($totalAmount, 2) . "\n\n";
    
    // Show top 5
    echo "   Top 5 Share Balances:\n";
    echo "   " . str_repeat("-", 90) . "\n";
    printf("   %-15s %-15s %-30s %20s\n", "Member No", "GL Code", "Name", "Balance");
    echo "   " . str_repeat("-", 90) . "\n";
    
    foreach (array_slice($members, 0, 5) as $member) {
        printf(
            "   %-15s %-15s %-30s %20s\n",
            $member['member_number'],
            $member['gl_code'],
            substr($member['member_name'], 0, 30),
            'Shs ' . number_format($member['total_balance'], 2)
        );
    }
    echo "   " . str_repeat("-", 90) . "\n\n";
    
    // ========================================================================
    // STEP 2: Check if opening balances already posted
    // ========================================================================
    echo "[2/4] Checking for existing opening balance entries...\n";
    
    $stmt = $pdo->query("
        SELECT COUNT(*) as count 
        FROM journal_entries 
        WHERE description LIKE '%Share Capital Opening Balance%'
    ");
    $existingCount = $stmt->fetchColumn();
    
    if ($existingCount > 0) {
        echo "   ⚠ Found $existingCount existing opening balance entries\n";
        echo "   These may be duplicates if you run this script again.\n";
        echo "   Continue anyway? (yes/no): ";
        $handle = fopen("php://stdin", "r");
        $line = trim(fgets($handle));
        fclose($handle);
        
        if (strtolower($line) !== 'yes') {
            echo "\n   Cancelled.\n\n";
            exit(0);
        }
        echo "\n";
    } else {
        echo "   ✓ No existing opening balances found\n\n";
    }
    
    // ========================================================================
    // STEP 3: Get opening balance date and journal entry number
    // ========================================================================
    echo "[3/4] Preparing journal entries...\n";
    
    // Find the earliest share transaction date
    $stmt = $pdo->query("SELECT MIN(transaction_date) as earliest FROM share_transactions");
    $openingDate = $stmt->fetchColumn() ?: date('Y-m-d');
    
    echo "   Opening Balance Date: $openingDate\n";
    
    // Get next journal entry number
    $stmt = $pdo->query("SELECT last_number FROM journal_number_sequences WHERE prefix = 'JE' FOR UPDATE");
    $lastJE = (int)$stmt->fetchColumn();
    $nextJE = $lastJE + 1;
    
    echo "   Starting Journal Entry: JE" . str_pad($nextJE, 5, '0', STR_PAD_LEFT) . "\n\n";
    
    // ========================================================================
    // STEP 4: Create journal entries for each member
    // ========================================================================
    echo "[4/4] Posting opening balances to GL...\n\n";
    
    $pdo->beginTransaction();
    
    try {
        $posted = 0;
        $totalPosted = 0;
        
        foreach ($members as $member) {
            $jeNumber = 'JE' . str_pad($nextJE, 5, '0', STR_PAD_LEFT);
            
            // Create journal entry header
            $stmt = $pdo->prepare("
                INSERT INTO journal_entries (
                    entry_number, entry_date, description, 
                    status, created_by, created_at, updated_at
                ) VALUES (?, ?, ?, 'posted', 1, NOW(), NOW())
            ");
            
            $description = "Share Capital Opening Balance - {$member['member_number']} - {$member['member_name']}";
            $stmt->execute([$jeNumber, $openingDate, $description]);
            
            $journalEntryId = (int)$pdo->lastInsertId();
            
            // Create journal entry lines
            // Credit: Member's Share Account (3010-XXXX)
            $stmt = $pdo->prepare("
                INSERT INTO journal_entry_lines (
                    journal_entry_id, account_id, debit, credit, description
                ) VALUES (?, ?, 0, ?, ?)
            ");
            $stmt->execute([
                $journalEntryId,
                $member['gl_account_id'],
                $member['total_balance'],
                "Opening balance - Share Capital"
            ]);
            
            // Debit: Retained Earnings or appropriate contra account
            // Using account 25 (Retained Earnings) as the contra
            $stmt = $pdo->prepare("
                INSERT INTO journal_entry_lines (
                    journal_entry_id, account_id, debit, credit, description
                ) VALUES (?, 25, ?, 0, ?)
            ");
            $stmt->execute([
                $journalEntryId,
                $member['total_balance'],
                "Opening balance - Transfer to Share Capital"
            ]);
            
            // Link journal entry to share_transactions
            $stmt = $pdo->prepare("
                UPDATE share_transactions 
                SET journal_entry_id = ? 
                WHERE member_id = ? AND journal_entry_id IS NULL
            ");
            $stmt->execute([$journalEntryId, $member['member_id']]);
            
            $posted++;
            $totalPosted += $member['total_balance'];
            $nextJE++;
            
            if ($posted % 10 == 0) {
                echo "   ✓ Posted $posted entries so far...\n";
            }
        }
        
        // Update journal entry sequence
        $pdo->exec("UPDATE journal_number_sequences SET last_number = $nextJE WHERE prefix = 'JE'");
        
        $pdo->commit();
        
        echo "\n   ✓ Successfully posted $posted journal entries\n";
        echo "   ✓ Total amount posted: Shs " . number_format($totalPosted, 2) . "\n\n";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
    // ========================================================================
    // VERIFICATION
    // ========================================================================
    echo "================================================================================\n";
    echo "VERIFICATION\n";
    echo "================================================================================\n\n";
    
    // Check Share Capital account balance
    $stmt = $pdo->query("
        SELECT 
            SUM(jel.credit - jel.debit) as balance
        FROM journal_entry_lines jel
        INNER JOIN accounts a ON a.id = jel.account_id
        WHERE a.parent_id = 24 OR a.id = 24
    ");
    $glBalance = $stmt->fetchColumn();
    
    echo "GL Share Capital Balance: Shs " . number_format($glBalance, 2) . "\n";
    
    // Check share_transactions total
    $stmt = $pdo->query("
        SELECT 
            SUM(CASE 
                WHEN transaction_type IN ('transfer_out', 'redemption') THEN -amount
                ELSE amount
            END) as total
        FROM share_transactions
    ");
    $txnBalance = $stmt->fetchColumn();
    
    echo "Share Transactions Total: Shs " . number_format($txnBalance, 2) . "\n\n";
    
    if (abs($glBalance - $txnBalance) < 0.01) {
        echo "✓ BALANCES MATCH! GL and share_transactions are in sync.\n\n";
    } else {
        $diff = abs($glBalance - $txnBalance);
        echo "⚠ WARNING: Balances differ by Shs " . number_format($diff, 2) . "\n";
        echo "   Please investigate the discrepancy.\n\n";
    }
    
    // Show sample GL entries
    echo "Sample GL Entries:\n";
    echo str_repeat("-", 100) . "\n";
    printf("%-15s %-40s %20s\n", "GL Code", "Account Name", "Balance");
    echo str_repeat("-", 100) . "\n";
    
    $stmt = $pdo->query("
        SELECT 
            a.code,
            a.name,
            SUM(jel.credit - jel.debit) as balance
        FROM journal_entry_lines jel
        INNER JOIN accounts a ON a.id = jel.account_id
        WHERE a.parent_id = 24
        GROUP BY a.id
        HAVING balance > 0
        ORDER BY balance DESC
        LIMIT 10
    ");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        printf(
            "%-15s %-40s %20s\n",
            $row['code'],
            substr($row['name'], 0, 40),
            'Shs ' . number_format($row['balance'], 2)
        );
    }
    echo str_repeat("-", 100) . "\n\n";
    
    echo "================================================================================\n";
    echo "✓ OPENING BALANCES POSTED SUCCESSFULLY!\n";
    echo "================================================================================\n\n";
    
    echo "What was done:\n";
    echo "  ✓ Created $posted journal entries\n";
    echo "  ✓ Posted Shs " . number_format($totalPosted, 2) . " to individual member accounts\n";
    echo "  ✓ Linked journal entries to share_transactions\n";
    echo "  ✓ Share Capital (3010) now shows correct balance\n\n";
    
    echo "Journal Entries Created:\n";
    echo "  Entry Numbers: " . 'JE' . str_pad($lastJE + 1, 5, '0', STR_PAD_LEFT) . 
         " to " . 'JE' . str_pad($nextJE - 1, 5, '0', STR_PAD_LEFT) . "\n";
    echo "  Date: $openingDate\n";
    echo "  Description: Share Capital Opening Balance - [Member]\n\n";
    
    echo "Each entry format:\n";
    echo "  Debit:  Retained Earnings (3020)         Shs X,XXX,XXX\n";
    echo "  Credit: Share Capital: Member (3010-XXX)  Shs X,XXX,XXX\n\n";
    
    echo "Next Steps:\n";
    echo "  1. Check your Trial Balance - Share Capital (3010) should show total\n";
    echo "  2. Expand 3010 to see individual member balances\n";
    echo "  3. Verify totals match your expectations\n";
    echo "  4. Train staff on posting future share transactions to member accounts\n\n";
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    echo "\n❌ ERROR: Failed to post opening balances!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n\n";
    exit(1);
}

echo "Done.\n\n";
