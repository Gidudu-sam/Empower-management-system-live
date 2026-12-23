<?php
/**
 * Remove duplicate Share Capital postings
 * 
 * We now have individual member sub-accounts, so we need to remove
 * the old consolidated posting to parent account 3010
 */

$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) die('Connection failed');

echo "=== CLEANUP DUPLICATE SHARE CAPITAL POSTINGS ===" . PHP_EOL . PHP_EOL;

// Get account 3010 ID (parent account)
$result = $mysqli->query("SELECT id FROM accounts WHERE code = '3010'");
$account3010Id = $result->fetch_assoc()['id'];

// Find journal lines posted to parent 3010 (not sub-accounts)
$result = $mysqli->query("
    SELECT 
        jl.id as line_id,
        jl.journal_entry_id,
        jl.debit,
        jl.credit,
        jl.description,
        je.entry_number,
        je.entry_date,
        je.description as je_description
    FROM journal_lines jl
    JOIN journal_entries je ON je.id = jl.journal_entry_id
    WHERE jl.account_id = {$account3010Id}
      AND je.description LIKE '%Share Capital%'
    ORDER BY je.created_at DESC
");

echo "Found " . $result->num_rows . " journal lines posted to parent account 3010:" . PHP_EOL;

$linesToDelete = [];
while ($row = $result->fetch_assoc()) {
    echo "  {$row['entry_number']} | Debit: {$row['debit']} | Credit: {$row['credit']} | {$row['je_description']}" . PHP_EOL;
    $linesToDelete[] = $row['line_id'];
}

if (empty($linesToDelete)) {
    echo PHP_EOL . "No duplicate entries found. All good!" . PHP_EOL;
    $mysqli->close();
    exit(0);
}

echo PHP_EOL . "These are the OLD consolidated postings that duplicate the new individual sub-accounts." . PHP_EOL;
echo "We need to delete these " . count($linesToDelete) . " lines." . PHP_EOL . PHP_EOL;

// Delete the lines
$lineIds = implode(',', $linesToDelete);
$result = $mysqli->query("DELETE FROM journal_lines WHERE id IN ({$lineIds})");

if ($result) {
    echo "✅ Deleted " . $mysqli->affected_rows . " duplicate journal lines" . PHP_EOL . PHP_EOL;
} else {
    echo "❌ ERROR: " . $mysqli->error . PHP_EOL;
    $mysqli->close();
    exit(1);
}

// Verification
echo "=== VERIFICATION ===" . PHP_EOL;

$result = $mysqli->query("
    SELECT 
        COALESCE(SUM(jl.credit), 0) - COALESCE(SUM(jl.debit), 0) as net_balance
    FROM journal_lines jl
    JOIN accounts a ON a.id = jl.account_id
    WHERE a.code LIKE '3010%'
");
$netBalance = $result->fetch_assoc()['net_balance'];

echo "Total Share Capital (all 3010-* accounts): Shs " . number_format($netBalance, 2) . PHP_EOL;
echo "Expected: Shs 67,717,870.00" . PHP_EOL;
echo "Match: " . (abs($netBalance - 67717870) < 1 ? "✅ YES" : "❌ NO") . PHP_EOL;

$mysqli->close();
