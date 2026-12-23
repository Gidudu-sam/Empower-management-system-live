<?php
/**
 * Consolidate Share Capital for Clean Trial Balance
 * 
 * Strategy:
 * - Remove individual 3010-XXXX sub-accounts from GL
 * - Post consolidated total to parent 3010 account only
 * - Individual member tracking stays in share_transactions table
 * - Member share pages will query share_transactions for breakdown
 */

$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) die('Connection failed: ' . $mysqli->connect_error);

echo "=== CONSOLIDATE SHARE CAPITAL FOR CLEAN TRIAL BALANCE ===" . PHP_EOL . PHP_EOL;

// Step 1: Get total share capital
$result = $mysqli->query("SELECT SUM(amount) as total FROM share_transactions");
$totalShares = $result->fetch_assoc()['total'];
echo "Total Share Capital: Shs " . number_format($totalShares, 2) . PHP_EOL . PHP_EOL;

// Step 2: Delete journal lines for sub-accounts
echo "Removing individual member journal lines..." . PHP_EOL;
$result = $mysqli->query("
    DELETE jl FROM journal_lines jl
    JOIN accounts a ON a.id = jl.account_id
    WHERE a.code LIKE '3010-%'
");
$deletedLines = $mysqli->affected_rows;
echo "  ✓ Deleted {$deletedLines} individual member journal lines" . PHP_EOL;

// Step 3: Delete sub-accounts from accounts table
echo "Removing individual member GL accounts..." . PHP_EOL;
$result = $mysqli->query("DELETE FROM accounts WHERE code LIKE '3010-%'");
$deletedAccounts = $mysqli->affected_rows;
echo "  ✓ Deleted {$deletedAccounts} sub-accounts" . PHP_EOL . PHP_EOL;

// Step 4: Get account IDs
$result = $mysqli->query("SELECT id FROM accounts WHERE code = '3010'");
$shareCapitalId = $result->fetch_assoc()['id'];

$result = $mysqli->query("SELECT id FROM accounts WHERE code = '3020'");
$retainedEarningsId = $result->fetch_assoc()['id'];

// Step 5: Check if consolidated entry already exists
$result = $mysqli->query("
    SELECT jl.id, je.entry_number
    FROM journal_lines jl
    JOIN journal_entries je ON je.id = jl.journal_entry_id
    WHERE jl.account_id = {$shareCapitalId}
      AND jl.credit = {$totalShares}
    LIMIT 1
");

if ($result->num_rows > 0) {
    $existing = $result->fetch_assoc();
    echo "✓ Consolidated entry already exists: {$existing['entry_number']}" . PHP_EOL . PHP_EOL;
} else {
    echo "Creating consolidated journal entry..." . PHP_EOL;
    
    // Get next entry number
    $result = $mysqli->query("SELECT MAX(CAST(SUBSTRING(entry_number, 3) AS UNSIGNED)) as max_num FROM journal_entries");
    $row = $result->fetch_assoc();
    $nextNum = ((int)$row['max_num'] ?? 0) + 1;
    $entryNumber = 'JE' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);
    
    // Create journal entry
    $entryDate = date('Y-m-d');
    $description = "Share Capital Opening Balance - Consolidated";
    
    $stmt = $mysqli->prepare("
        INSERT INTO journal_entries 
        (entry_number, entry_date, description, status, posted, reversed, data_classification, created_at, updated_at)
        VALUES (?, ?, ?, 1, 1, 0, 'live', NOW(), NOW())
    ");
    $stmt->bind_param('sss', $entryNumber, $entryDate, $description);
    $stmt->execute();
    $jeId = $mysqli->insert_id;
    
    echo "  Created entry: {$entryNumber}" . PHP_EOL;
    
    // Insert journal lines
    // Debit Retained Earnings
    $stmt = $mysqli->prepare("
        INSERT INTO journal_lines 
        (journal_entry_id, account_id, debit, credit, description, created_at)
        VALUES (?, ?, ?, 0.00, 'Share Capital Opening Balance', NOW())
    ");
    $stmt->bind_param('iid', $jeId, $retainedEarningsId, $totalShares);
    $stmt->execute();
    
    // Credit Share Capital (consolidated)
    $stmt = $mysqli->prepare("
        INSERT INTO journal_lines 
        (journal_entry_id, account_id, debit, credit, description, created_at)
        VALUES (?, ?, 0.00, ?, 'Share Capital Opening Balance', NOW())
    ");
    $stmt->bind_param('iid', $jeId, $shareCapitalId, $totalShares);
    $stmt->execute();
    
    echo "  ✓ Posted consolidated entry" . PHP_EOL . PHP_EOL;
}

// Step 6: Verification
echo "=== VERIFICATION ===" . PHP_EOL;

// Check accounts table
$result = $mysqli->query("SELECT COUNT(*) as cnt FROM accounts WHERE code LIKE '3010%'");
$accountCount = $result->fetch_assoc()['cnt'];
echo "Accounts starting with 3010: {$accountCount}" . PHP_EOL;
echo "  (Should be 1 - only parent account 3010)" . PHP_EOL . PHP_EOL;

// Check GL balance
$result = $mysqli->query("
    SELECT 
        a.code,
        a.name,
        COALESCE(SUM(jl.credit), 0) - COALESCE(SUM(jl.debit), 0) as balance
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    WHERE a.code = '3010'
    GROUP BY a.id, a.code, a.name
");

$row = $result->fetch_assoc();
echo "Trial Balance will show:" . PHP_EOL;
echo "  {$row['code']} - {$row['name']}" . PHP_EOL;
echo "  Credit Balance: Shs " . number_format($row['balance'], 2) . PHP_EOL . PHP_EOL;

// Check share_transactions still has member data
$result = $mysqli->query("
    SELECT COUNT(DISTINCT member_id) as member_count,
           SUM(amount) as total
    FROM share_transactions
");
$shareData = $result->fetch_assoc();
echo "Member share data (operational table):" . PHP_EOL;
echo "  Members with shares: {$shareData['member_count']}" . PHP_EOL;
echo "  Total: Shs " . number_format($shareData['total'], 2) . PHP_EOL . PHP_EOL;

echo "Match: " . (abs($row['balance'] - $shareData['total']) < 1 ? "✅ PERFECT" : "❌ MISMATCH") . PHP_EOL . PHP_EOL;

echo "╔════════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║                    ✅ CONSOLIDATION COMPLETE                    ║" . PHP_EOL;
echo "╠════════════════════════════════════════════════════════════════╣" . PHP_EOL;
echo "║  Trial Balance: Shows ONE line for Share Capital (3010)        ║" . PHP_EOL;
echo "║  Member Pages: Will show individual balances from              ║" . PHP_EOL;
echo "║                share_transactions table                        ║" . PHP_EOL;
echo "╚════════════════════════════════════════════════════════════════╝" . PHP_EOL;

$mysqli->close();
