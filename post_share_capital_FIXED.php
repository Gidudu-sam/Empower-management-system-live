<?php
/**
 * Post Share Capital Opening Balances to journal_lines
 * 
 * Fixed version that correctly:
 * 1. Sums ALL share_transactions (not filtered by type)
 * 2. Uses correct column names (entry_number not journal_number)
 * 3. Inserts into journal_lines with correct columns
 */

$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) {
    die('Connection failed: ' . $mysqli->connect_error);
}

echo "=== POST SHARE CAPITAL TO GL (FIXED) ===" . PHP_EOL . PHP_EOL;

// Step 1: Get total share capital from ALL share_transactions
$result = $mysqli->query("SELECT SUM(amount) as total_shares FROM share_transactions");
if (!$result) die("ERROR: " . $mysqli->error . PHP_EOL);

$row = $result->fetch_assoc();
$totalShares = (float)$row['total_shares'];

echo "Total Share Capital: Shs " . number_format($totalShares, 2) . PHP_EOL . PHP_EOL;

if ($totalShares == 0) {
    die("ERROR: No shares found in share_transactions table!" . PHP_EOL);
}

// Step 2: Get account IDs
$result = $mysqli->query("SELECT id, code, name FROM accounts WHERE code IN ('3010', '3020')");
$accounts = [];
while ($row = $result->fetch_assoc()) {
    $accounts[$row['code']] = $row;
}

$shareCapitalId = $accounts['3010']['id'] ?? null;
$retainedEarningsId = $accounts['3020']['id'] ?? null;

if (!$shareCapitalId || !$retainedEarningsId) {
    die("ERROR: Missing accounts - 3010 or 3020 not found" . PHP_EOL);
}

echo "Accounts found:" . PHP_EOL;
echo "  3010 (ID {$shareCapitalId}): {$accounts['3010']['name']}" . PHP_EOL;
echo "  3020 (ID {$retainedEarningsId}): {$accounts['3020']['name']}" . PHP_EOL . PHP_EOL;

// Step 3: Check if already posted
$result = $mysqli->query("
    SELECT je.id, je.entry_number
    FROM journal_entries je
    JOIN journal_lines jl ON jl.journal_entry_id = je.id
    WHERE jl.account_id = {$shareCapitalId}
      AND jl.credit = {$totalShares}
      AND je.description LIKE '%Share Capital%'
    LIMIT 1
");

if ($result && $result->num_rows > 0) {
    $existing = $result->fetch_assoc();
    echo "⚠️  Already posted! Entry {$existing['entry_number']} (ID {$existing['id']})" . PHP_EOL;
    echo "Checking current Trial Balance totals..." . PHP_EOL . PHP_EOL;
} else {
    echo "No existing entry found. Creating new journal entry..." . PHP_EOL . PHP_EOL;
    
    // Get next entry number
    $result = $mysqli->query("SELECT MAX(CAST(SUBSTRING(entry_number, 3) AS UNSIGNED)) as max_num FROM journal_entries");
    $row = $result->fetch_assoc();
    $nextNum = ((int)$row['max_num'] ?? 0) + 1;
    $entryNumber = 'JE' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);
    
    echo "New Entry Number: {$entryNumber}" . PHP_EOL;
    
    // Create journal entry
    $entryDate = date('Y-m-d');
    $description = "Share Capital Opening Balance from share_transactions";
    
    $stmt = $mysqli->prepare("
        INSERT INTO journal_entries 
        (entry_number, entry_date, description, status, posted, reversed, data_classification, created_at, updated_at)
        VALUES (?, ?, ?, 1, 1, 0, 'live', NOW(), NOW())
    ");
    
    if (!$stmt) {
        die("ERROR preparing journal_entries insert: " . $mysqli->error . PHP_EOL);
    }
    
    $stmt->bind_param('sss', $entryNumber, $entryDate, $description);
    
    if (!$stmt->execute()) {
        die("ERROR inserting journal_entries: " . $stmt->error . PHP_EOL);
    }
    
    $jeId = $mysqli->insert_id;
    echo "Created journal entry ID: {$jeId}" . PHP_EOL . PHP_EOL;
    
    // Insert journal lines
    echo "Posting to journal_lines..." . PHP_EOL;
    
    // Line 1: Debit Retained Earnings
    $stmt = $mysqli->prepare("
        INSERT INTO journal_lines 
        (journal_entry_id, account_id, debit, credit, description, created_at)
        VALUES (?, ?, ?, 0.00, 'Share Capital Opening Balance', NOW())
    ");
    
    if (!$stmt) {
        die("ERROR preparing journal_lines insert: " . $mysqli->error . PHP_EOL);
    }
    
    $stmt->bind_param('iid', $jeId, $retainedEarningsId, $totalShares);
    
    if (!$stmt->execute()) {
        die("ERROR inserting debit line: " . $stmt->error . PHP_EOL);
    }
    
    echo "  ✓ DR 3020 Retained Earnings: Shs " . number_format($totalShares, 2) . PHP_EOL;
    
    // Line 2: Credit Share Capital
    $stmt = $mysqli->prepare("
        INSERT INTO journal_lines 
        (journal_entry_id, account_id, debit, credit, description, created_at)
        VALUES (?, ?, 0.00, ?, 'Share Capital Opening Balance', NOW())
    ");
    
    $stmt->bind_param('iid', $jeId, $shareCapitalId, $totalShares);
    
    if (!$stmt->execute()) {
        die("ERROR inserting credit line: " . $stmt->error . PHP_EOL);
    }
    
    echo "  ✓ CR 3010 Share Capital: Shs " . number_format($totalShares, 2) . PHP_EOL . PHP_EOL;
}

// Verification
echo "=== VERIFICATION ===" . PHP_EOL;
$result = $mysqli->query("
    SELECT 
        a.code,
        a.name,
        COALESCE(SUM(jl.debit), 0) as total_debit,
        COALESCE(SUM(jl.credit), 0) as total_credit
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    WHERE a.code IN ('3010', '3020')
    GROUP BY a.id, a.code, a.name
    ORDER BY a.code
");

echo "Current balances in journal_lines:" . PHP_EOL;
while ($row = $result->fetch_assoc()) {
    $net = $row['total_credit'] - $row['total_debit'];
    echo "  {$row['code']} {$row['name']}" . PHP_EOL;
    echo "    Debits:  Shs " . number_format($row['total_debit'], 2) . PHP_EOL;
    echo "    Credits: Shs " . number_format($row['total_credit'], 2) . PHP_EOL;
    echo "    Net:     Shs " . number_format($net, 2) . PHP_EOL;
}

echo PHP_EOL . "✅ DONE!" . PHP_EOL;
echo "Refresh your Trial Balance - Share Capital (3010) should now show:" . PHP_EOL;
echo "   Credit Balance: Shs " . number_format($totalShares, 2) . PHP_EOL;

$mysqli->close();
