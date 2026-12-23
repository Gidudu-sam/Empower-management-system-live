<?php
/**
 * Post Individual Member Share Lines to General Ledger
 * 
 * This creates proper control account structure:
 * - Trial Balance: Shows ONE consolidated line for 3010
 * - General Ledger: Shows 109 individual member credit lines
 * - Full audit trail from GL to member records
 */

$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) die('Connection failed: ' . $mysqli->connect_error);

echo "=== POST INDIVIDUAL MEMBER LINES TO GENERAL LEDGER ===" . PHP_EOL . PHP_EOL;

// Step 1: Get all members with shares
$result = $mysqli->query("
    SELECT 
        m.id as member_id,
        m.member_number,
        CONCAT(m.first_name, ' ', m.last_name) as member_name,
        SUM(st.amount) as total_shares,
        SUM(st.quantity) as total_quantity
    FROM members m
    JOIN share_transactions st ON st.member_id = m.id
    GROUP BY m.id, m.member_number, m.first_name, m.last_name
    HAVING total_shares > 0
    ORDER BY total_shares DESC
");

$members = [];
while ($row = $result->fetch_assoc()) {
    $members[] = $row;
}

$grandTotal = array_sum(array_column($members, 'total_shares'));

echo "Found " . count($members) . " members with share ownership" . PHP_EOL;
echo "Total Share Capital: Shs " . number_format($grandTotal, 2) . PHP_EOL . PHP_EOL;

// Step 2: Get account IDs
$result = $mysqli->query("SELECT id FROM accounts WHERE code = '3010'");
$shareCapitalId = $result->fetch_assoc()['id'];

$result = $mysqli->query("SELECT id FROM accounts WHERE code = '3020'");
$retainedEarningsId = $result->fetch_assoc()['id'];

// Step 3: Delete old consolidated entry
echo "Removing old consolidated journal entry..." . PHP_EOL;
$result = $mysqli->query("
    DELETE jl FROM journal_lines jl
    JOIN journal_entries je ON je.id = jl.journal_entry_id
    WHERE je.description LIKE '%Share Capital Opening Balance - Consolidated%'
");
$deletedLines = $mysqli->affected_rows;
echo "  ✓ Deleted {$deletedLines} old lines" . PHP_EOL . PHP_EOL;

// Step 4: Create new journal entry with individual member lines
echo "Creating journal entry with individual member lines..." . PHP_EOL;

// Get next entry number
$result = $mysqli->query("SELECT MAX(CAST(SUBSTRING(entry_number, 3) AS UNSIGNED)) as max_num FROM journal_entries");
$row = $result->fetch_assoc();
$nextNum = ((int)$row['max_num'] ?? 0) + 1;
$entryNumber = 'JE' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);

echo "Entry Number: {$entryNumber}" . PHP_EOL;

// Create journal entry header
$entryDate = date('Y-m-d');
$description = "Share Capital Opening Balance - Individual Member Detail";

$stmt = $mysqli->prepare("
    INSERT INTO journal_entries 
    (entry_number, entry_date, description, status, posted, reversed, data_classification, created_at, updated_at)
    VALUES (?, ?, ?, 1, 1, 0, 'live', NOW(), NOW())
");
$stmt->bind_param('sss', $entryNumber, $entryDate, $description);

if (!$stmt->execute()) {
    die("ERROR creating journal entry: " . $stmt->error . PHP_EOL);
}

$jeId = $mysqli->insert_id;
echo "Created journal entry ID: {$jeId}" . PHP_EOL . PHP_EOL;

// Step 5: Post journal lines
echo "Posting journal lines..." . PHP_EOL;

// Line 1: Debit Retained Earnings for total
$stmt = $mysqli->prepare("
    INSERT INTO journal_lines 
    (journal_entry_id, account_id, debit, credit, description, created_at)
    VALUES (?, ?, ?, 0.00, 'Share Capital Opening Balance - Total', NOW())
");
$stmt->bind_param('iid', $jeId, $retainedEarningsId, $grandTotal);

if (!$stmt->execute()) {
    die("ERROR posting debit line: " . $stmt->error . PHP_EOL);
}

echo "  ✓ DR 3020 Retained Earnings: Shs " . number_format($grandTotal, 2) . PHP_EOL;
echo "  Posting individual member credit lines..." . PHP_EOL;

// Lines 2-N: Credit Share Capital for each member (all to same account 3010)
$linesPosted = 0;
$stmt = $mysqli->prepare("
    INSERT INTO journal_lines 
    (journal_entry_id, account_id, debit, credit, description, created_at)
    VALUES (?, ?, 0.00, ?, ?, NOW())
");

foreach ($members as $member) {
    $lineDescription = sprintf(
        "%s (%s) - %s shares @ Shs 20,000",
        $member['member_name'],
        $member['member_number'],
        number_format($member['total_quantity'], 4)
    );
    
    $stmt->bind_param('iids', $jeId, $shareCapitalId, $member['total_shares'], $lineDescription);
    
    if ($stmt->execute()) {
        $linesPosted++;
    } else {
        echo "  ✗ ERROR posting {$member['member_name']}: " . $stmt->error . PHP_EOL;
    }
}

echo "  ✓ Posted {$linesPosted} credit lines to Share Capital (3010)" . PHP_EOL . PHP_EOL;

// Step 6: Verification
echo "=== VERIFICATION ===" . PHP_EOL . PHP_EOL;

// Check journal lines for account 3010
$result = $mysqli->query("
    SELECT COUNT(*) as line_count,
           COALESCE(SUM(credit), 0) as total_credits
    FROM journal_lines
    WHERE account_id = {$shareCapitalId}
");
$glCheck = $result->fetch_assoc();

echo "General Ledger for Account 3010:" . PHP_EOL;
echo "  Transaction lines: {$glCheck['line_count']}" . PHP_EOL;
echo "  Total credits: Shs " . number_format($glCheck['total_credits'], 2) . PHP_EOL . PHP_EOL;

// Check Trial Balance calculation (net balance)
$result = $mysqli->query("
    SELECT 
        COALESCE(SUM(credit), 0) - COALESCE(SUM(debit), 0) as net_balance
    FROM journal_lines
    WHERE account_id = {$shareCapitalId}
");
$trialBalance = $result->fetch_assoc()['net_balance'];

echo "Trial Balance (net balance for 3010):" . PHP_EOL;
echo "  Shs " . number_format($trialBalance, 2) . PHP_EOL . PHP_EOL;

// Show sample of GL lines
echo "Sample General Ledger lines (top 10):" . PHP_EOL;
$result = $mysqli->query("
    SELECT jl.credit, jl.description, je.entry_date
    FROM journal_lines jl
    JOIN journal_entries je ON je.id = jl.journal_entry_id
    WHERE jl.account_id = {$shareCapitalId}
    ORDER BY jl.credit DESC
    LIMIT 10
");

while ($row = $result->fetch_assoc()) {
    printf("  %s | Shs %12s | %s\n", 
           $row['entry_date'],
           number_format($row['credit'], 2),
           substr($row['description'], 0, 50)
    );
}

echo PHP_EOL;
echo "Match: " . (abs($trialBalance - $grandTotal) < 1 ? "✅ PERFECT" : "❌ MISMATCH") . PHP_EOL . PHP_EOL;

echo "╔════════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║              ✅ INDIVIDUAL MEMBER LINES POSTED                  ║" . PHP_EOL;
echo "╠════════════════════════════════════════════════════════════════╣" . PHP_EOL;
echo "║  Trial Balance: ONE line for 3010 = Shs " . str_pad(number_format($trialBalance, 2), 15) . "     ║" . PHP_EOL;
echo "║  General Ledger: {$linesPosted} individual member lines                   ║" . PHP_EOL;
echo "║  Full audit trail from GL to member records                    ║" . PHP_EOL;
echo "╚════════════════════════════════════════════════════════════════╝" . PHP_EOL;

$mysqli->close();
