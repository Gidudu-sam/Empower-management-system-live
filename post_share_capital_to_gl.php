<?php
/**
 * Post Share Capital Opening Balances to GL
 * 
 * This script posts the total share capital from share_transactions 
 * into the journal_lines table so it appears in the Trial Balance.
 * 
 * Key insight: Trial Balance reads from journal_lines, NOT from journal_entries or journal_entry_audit
 */

$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) {
    die('Connection failed: ' . $mysqli->connect_error);
}

echo "=== POST SHARE CAPITAL TO GL ===" . PHP_EOL . PHP_EOL;

// Step 1: Get total share capital from share_transactions
$result = $mysqli->query("
    SELECT SUM(amount) as total_shares
    FROM share_transactions
");
if (!$result) {
    die("ERROR querying share_transactions: " . $mysqli->error . PHP_EOL);
}
$row = $result->fetch_assoc();
$totalShares = (float)$row['total_shares'];

echo "Total Share Capital from share_transactions: Shs " . number_format($totalShares, 2) . PHP_EOL;

// Step 2: Get account IDs
$result = $mysqli->query("SELECT id, code, name FROM accounts WHERE code IN ('3010', '3020')");
$accounts = [];
while ($row = $result->fetch_assoc()) {
    $accounts[$row['code']] = $row;
}

$shareCapitalAccountId = $accounts['3010']['id'] ?? null;
$retainedEarningsAccountId = $accounts['3020']['id'] ?? null;

if (!$shareCapitalAccountId || !$retainedEarningsAccountId) {
    die("ERROR: Could not find Share Capital (3010) or Retained Earnings (3020) accounts" . PHP_EOL);
}

echo "Share Capital Account: ID {$shareCapitalAccountId} - {$accounts['3010']['name']}" . PHP_EOL;
echo "Retained Earnings Account: ID {$retainedEarningsAccountId} - {$accounts['3020']['name']}" . PHP_EOL . PHP_EOL;

// Step 3: Check if we already posted this
$result = $mysqli->query("
    SELECT je.id, je.journal_number, je.entry_date, je.description
    FROM journal_entries je
    WHERE je.description LIKE '%opening balance%share capital%'
       OR je.description LIKE '%Share Capital Opening Balance%'
    ORDER BY je.created_at DESC
    LIMIT 1
");

if (!$result) {
    die("ERROR querying journal_entries: " . $mysqli->error . PHP_EOL);
}

if ($result->num_rows > 0) {
    $existing = $result->fetch_assoc();
    echo "⚠️  WARNING: Found existing journal entry:" . PHP_EOL;
    echo "   JE Number: {$existing['journal_number']}" . PHP_EOL;
    echo "   Date: {$existing['entry_date']}" . PHP_EOL;
    echo "   Description: {$existing['description']}" . PHP_EOL;
    echo "   ID: {$existing['id']}" . PHP_EOL . PHP_EOL;
    
    // Check if journal_lines exist for this entry
    $jeId = $existing['id'];
    $result2 = $mysqli->query("
        SELECT COUNT(*) as line_count
        FROM journal_lines
        WHERE journal_entry_id = {$jeId}
    ");
    $lineCount = $result2->fetch_assoc()['line_count'];
    
    if ($lineCount > 0) {
        echo "   This entry already has {$lineCount} lines in journal_lines table." . PHP_EOL;
        echo "   The share capital SHOULD be appearing in Trial Balance." . PHP_EOL . PHP_EOL;
        
        // Show what's in journal_lines
        echo "Current journal_lines for this entry:" . PHP_EOL;
        $result3 = $mysqli->query("
            SELECT jl.*, a.code, a.name
            FROM journal_lines jl
            JOIN accounts a ON a.id = jl.account_id
            WHERE jl.journal_entry_id = {$jeId}
        ");
        while ($line = $result3->fetch_assoc()) {
            echo "   Account: {$line['code']} - {$line['name']}" . PHP_EOL;
            echo "      Debit: " . number_format($line['debit'], 2) . PHP_EOL;
            echo "      Credit: " . number_format($line['credit'], 2) . PHP_EOL;
        }
        
        $mysqli->close();
        exit(0);
    } else {
        echo "   ❌ This entry has NO lines in journal_lines table!" . PHP_EOL;
        echo "   This is why it doesn't appear in Trial Balance." . PHP_EOL;
        echo "   We need to add the lines to journal_lines." . PHP_EOL . PHP_EOL;
        
        $journalEntryId = $jeId;
        $journalNumber = $existing['journal_number'];
    }
} else {
    echo "No existing journal entry found. Creating new one..." . PHP_EOL . PHP_EOL;
    
    // Step 4: Get next journal number
    $result = $mysqli->query("
        SELECT current_number 
        FROM journal_number_sequences 
        WHERE year = YEAR(CURDATE())
    ");
    
    if (!$result) {
        die("ERROR querying journal_number_sequences: " . $mysqli->error . PHP_EOL);
    }
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $currentNumber = (int)$row['current_number'];
        $nextNumber = $currentNumber + 1;
        
        // Update sequence
        $mysqli->query("
            UPDATE journal_number_sequences 
            SET current_number = {$nextNumber}
            WHERE year = YEAR(CURDATE())
        ");
    } else {
        $nextNumber = 1;
        $mysqli->query("
            INSERT INTO journal_number_sequences (year, current_number)
            VALUES (YEAR(CURDATE()), 1)
        ");
    }
    
    $journalNumber = 'JE' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    echo "New Journal Number: {$journalNumber}" . PHP_EOL;
    
    // Step 5: Create journal entry
    $entryDate = date('Y-m-d');
    $description = "Share Capital Opening Balance - Posted from share_transactions";
    
    $stmt = $mysqli->prepare("
        INSERT INTO journal_entries 
        (journal_number, entry_date, description, status, data_classification, created_at, updated_at)
        VALUES (?, ?, ?, 'posted', 'live', NOW(), NOW())
    ");
    $stmt->bind_param('sss', $journalNumber, $entryDate, $description);
    $stmt->execute();
    $journalEntryId = $mysqli->insert_id;
    
    echo "Created journal entry ID: {$journalEntryId}" . PHP_EOL . PHP_EOL;
    
    // Also create audit entry
    $linesJson = json_encode([
        [
            'account_id' => $retainedEarningsAccountId,
            'account_code' => '3020',
            'account_name' => 'Retained Earnings',
            'debit' => $totalShares,
            'credit' => 0
        ],
        [
            'account_id' => $shareCapitalAccountId,
            'account_code' => '3010',
            'account_name' => 'Share Capital',
            'debit' => 0,
            'credit' => $totalShares
        ]
    ]);
    
    $stmt = $mysqli->prepare("
        INSERT INTO journal_entry_audit
        (journal_entry_id, action, user_id, lines, created_at)
        VALUES (?, 'created', 1, ?, NOW())
    ");
    $action = 'created';
    $stmt->bind_param('is', $journalEntryId, $linesJson);
    $stmt->execute();
}

// Step 6: Insert into journal_lines (THIS IS THE KEY!)
echo "Inserting lines into journal_lines table..." . PHP_EOL;

// Debit Retained Earnings
$stmt = $mysqli->prepare("
    INSERT INTO journal_lines 
    (journal_entry_id, account_id, debit, credit, created_at, updated_at)
    VALUES (?, ?, ?, 0, NOW(), NOW())
");
$stmt->bind_param('iid', $journalEntryId, $retainedEarningsAccountId, $totalShares);
$stmt->execute();
echo "   ✓ Debit Retained Earnings (3020): Shs " . number_format($totalShares, 2) . PHP_EOL;

// Credit Share Capital
$stmt = $mysqli->prepare("
    INSERT INTO journal_lines 
    (journal_entry_id, account_id, debit, credit, created_at, updated_at)
    VALUES (?, ?, 0, ?, NOW(), NOW())
");
$stmt->bind_param('iid', $journalEntryId, $shareCapitalAccountId, $totalShares);
$stmt->execute();
echo "   ✓ Credit Share Capital (3010): Shs " . number_format($totalShares, 2) . PHP_EOL . PHP_EOL;

// Step 7: Verify
echo "=== VERIFICATION ===" . PHP_EOL;
$result = $mysqli->query("
    SELECT 
        a.code,
        a.name,
        COALESCE(SUM(jl.debit), 0) as total_debit,
        COALESCE(SUM(jl.credit), 0) as total_credit
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    WHERE a.id IN ({$shareCapitalAccountId}, {$retainedEarningsAccountId})
    GROUP BY a.id, a.code, a.name
    ORDER BY a.code
");

echo "Account balances in journal_lines:" . PHP_EOL;
while ($row = $result->fetch_assoc()) {
    echo "   {$row['code']} - {$row['name']}" . PHP_EOL;
    echo "      Total Debits:  Shs " . number_format($row['total_debit'], 2) . PHP_EOL;
    echo "      Total Credits: Shs " . number_format($row['total_credit'], 2) . PHP_EOL;
    $net = $row['total_credit'] - $row['total_debit'];
    echo "      Net Balance:   Shs " . number_format($net, 2) . PHP_EOL;
}

echo PHP_EOL . "✅ DONE! Share Capital should now appear in Trial Balance." . PHP_EOL;
echo "   Refresh the Trial Balance report to see Shs " . number_format($totalShares, 2) . " in account 3010." . PHP_EOL;

$mysqli->close();
