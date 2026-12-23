<?php
/**
 * Create Individual Share Sub-Accounts for Each Member
 * 
 * This creates a GL account for each member with share ownership:
 * - 3010-0001 for member 1
 * - 3010-0002 for member 2, etc.
 * 
 * Then posts opening balances to journal_lines so they appear in Trial Balance
 */

$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) {
    die('Connection failed: ' . $mysqli->connect_error);
}

echo "=== CREATE MEMBER SHARE SUB-ACCOUNTS ===" . PHP_EOL . PHP_EOL;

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
    ORDER BY m.member_number
");

if (!$result) {
    die("ERROR: " . $mysqli->error . PHP_EOL);
}

$members = [];
while ($row = $result->fetch_assoc()) {
    $members[] = $row;
}

echo "Found " . count($members) . " members with share ownership" . PHP_EOL;
$grandTotal = array_sum(array_column($members, 'total_shares'));
echo "Total Share Capital: Shs " . number_format($grandTotal, 2) . PHP_EOL . PHP_EOL;

// Step 2: Get parent account info
$result = $mysqli->query("SELECT id, code, name, type, normal_balance FROM accounts WHERE code = '3010'");
if (!$result || $result->num_rows == 0) {
    die("ERROR: Parent account 3010 not found!" . PHP_EOL);
}
$parentAccount = $result->fetch_assoc();
echo "Parent Account: {$parentAccount['code']} - {$parentAccount['name']}" . PHP_EOL . PHP_EOL;

// Step 3: Check if sub-accounts already exist
$result = $mysqli->query("SELECT COUNT(*) as cnt FROM accounts WHERE code LIKE '3010-%'");
$existing = $result->fetch_assoc()['cnt'];

if ($existing > 0) {
    echo "⚠️  Found {$existing} existing sub-accounts under 3010-%" . PHP_EOL;
    echo "Do you want to:" . PHP_EOL;
    echo "  1. Skip existing and create missing ones" . PHP_EOL;
    echo "  2. Delete all and recreate (WARNING: will lose history)" . PHP_EOL;
    echo PHP_EOL;
    echo "For now, skipping to prevent data loss..." . PHP_EOL . PHP_EOL;
}

// Step 4: Create sub-accounts for each member
echo "Creating member share sub-accounts..." . PHP_EOL;
$accountsCreated = 0;
$accountsSkipped = 0;
$memberAccountMap = []; // member_id => account_id

foreach ($members as $member) {
    // Generate account code: 3010-0001, 3010-0002, etc.
    $subAccountCode = '3010-' . str_pad($member['member_id'], 4, '0', STR_PAD_LEFT);
    
    // Check if already exists
    $stmt = $mysqli->prepare("SELECT id FROM accounts WHERE code = ?");
    $stmt->bind_param('s', $subAccountCode);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $existingAccount = $result->fetch_assoc();
        $accountsSkipped++;
        $memberAccountMap[$member['member_id']] = $existingAccount['id'];
        continue;
    }
    
    // Create new account
    $accountName = "Share Capital - {$member['member_name']} ({$member['member_number']})";
    
    $stmt = $mysqli->prepare("
        INSERT INTO accounts 
        (code, name, type, normal_balance, is_active, created_at, updated_at)
        VALUES (?, ?, 'equity', 'credit', 1, NOW(), NOW())
    ");
    $stmt->bind_param('ss', $subAccountCode, $accountName);
    
    if ($stmt->execute()) {
        $newAccountId = $mysqli->insert_id;
        $memberAccountMap[$member['member_id']] = $newAccountId;
        $accountsCreated++;
        echo "  ✓ Created {$subAccountCode} - {$member['member_name']}: Shs " . number_format($member['total_shares'], 2) . PHP_EOL;
    } else {
        echo "  ✗ ERROR creating account for {$member['member_name']}: " . $stmt->error . PHP_EOL;
    }
}

echo PHP_EOL . "Summary: Created {$accountsCreated} accounts, skipped {$accountsSkipped} existing" . PHP_EOL . PHP_EOL;

// Step 5: Get Retained Earnings account
$result = $mysqli->query("SELECT id FROM accounts WHERE code = '3020'");
$retainedEarningsId = $result->fetch_assoc()['id'];

// Step 6: Create journal entry with individual member lines
echo "Creating journal entry with individual member lines..." . PHP_EOL;

// Get next entry number
$result = $mysqli->query("SELECT MAX(CAST(SUBSTRING(entry_number, 3) AS UNSIGNED)) as max_num FROM journal_entries");
$row = $result->fetch_assoc();
$nextNum = ((int)$row['max_num'] ?? 0) + 1;
$entryNumber = 'JE' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);

echo "Entry Number: {$entryNumber}" . PHP_EOL;

// Create journal entry header
$entryDate = date('Y-m-d');
$description = "Share Capital Opening Balance - Individual Member Sub-Accounts";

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

// Step 7: Post journal lines
echo "Posting journal lines..." . PHP_EOL;

// Line 1: Debit Retained Earnings for total
$stmt = $mysqli->prepare("
    INSERT INTO journal_lines 
    (journal_entry_id, account_id, debit, credit, description, created_at)
    VALUES (?, ?, ?, 0.00, 'Share Capital Opening Balance', NOW())
");
$stmt->bind_param('iid', $jeId, $retainedEarningsId, $grandTotal);

if (!$stmt->execute()) {
    die("ERROR posting debit line: " . $stmt->error . PHP_EOL);
}

echo "  ✓ DR 3020 Retained Earnings: Shs " . number_format($grandTotal, 2) . PHP_EOL;

// Lines 2-N: Credit each member's share account
$linesPosted = 0;
foreach ($members as $member) {
    $accountId = $memberAccountMap[$member['member_id']] ?? null;
    
    if (!$accountId) {
        echo "  ✗ Skipping {$member['member_name']} - no account found" . PHP_EOL;
        continue;
    }
    
    $lineDescription = "{$member['member_name']} ({$member['member_number']}) - " . 
                       number_format($member['total_quantity'], 4) . " shares";
    
    $stmt = $mysqli->prepare("
        INSERT INTO journal_lines 
        (journal_entry_id, account_id, debit, credit, description, created_at)
        VALUES (?, ?, 0.00, ?, ?, NOW())
    ");
    $stmt->bind_param('iids', $jeId, $accountId, $member['total_shares'], $lineDescription);
    
    if ($stmt->execute()) {
        $linesPosted++;
    } else {
        echo "  ✗ ERROR posting {$member['member_name']}: " . $stmt->error . PHP_EOL;
    }
}

echo "  ✓ Posted {$linesPosted} credit lines to member share accounts" . PHP_EOL . PHP_EOL;

// Step 8: Verification
echo "=== VERIFICATION ===" . PHP_EOL;

$result = $mysqli->query("
    SELECT 
        a.code,
        a.name,
        COALESCE(SUM(jl.credit), 0) as total_credit
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    WHERE a.code LIKE '3010%'
    GROUP BY a.id, a.code, a.name
    HAVING total_credit > 0
    ORDER BY a.code
    LIMIT 10
");

echo "Sample member share accounts (first 10):" . PHP_EOL;
while ($row = $result->fetch_assoc()) {
    echo "  {$row['code']} - Shs " . number_format($row['total_credit'], 2) . PHP_EOL;
}

// Get total
$result = $mysqli->query("
    SELECT COALESCE(SUM(jl.credit), 0) as total
    FROM journal_lines jl
    JOIN accounts a ON a.id = jl.account_id
    WHERE a.code LIKE '3010%'
");
$total = $result->fetch_assoc()['total'];

echo PHP_EOL . "Total in all 3010-* accounts: Shs " . number_format($total, 2) . PHP_EOL;
echo "Expected total: Shs " . number_format($grandTotal, 2) . PHP_EOL;
echo "Match: " . ($total == $grandTotal ? "✅ YES" : "❌ NO") . PHP_EOL;

echo PHP_EOL . "✅ DONE!" . PHP_EOL;
echo "Each member now has their own share sub-account under 3010." . PHP_EOL;
echo "Refresh Trial Balance to see individual accounts." . PHP_EOL;

$mysqli->close();
