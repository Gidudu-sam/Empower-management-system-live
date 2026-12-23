<?php
/**
 * Comprehensive Analysis of Accounting Reports
 * 
 * This investigates potential issues in Trial Balance, Income Statement, and Balance Sheet
 */

$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) die('Connection failed: ' . $mysqli->connect_error);

echo "╔════════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║         ACCOUNTING REPORTS ANALYSIS & RECOMMENDATIONS          ║" . PHP_EOL;
echo "╚════════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// === 1. TRIAL BALANCE ANALYSIS ===
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "1. TRIAL BALANCE ANALYSIS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

// Check if TB balances
$result = $mysqli->query("
    SELECT 
        COALESCE(SUM(jl.debit), 0) as total_debits,
        COALESCE(SUM(jl.credit), 0) as total_credits,
        COALESCE(SUM(jl.debit), 0) - COALESCE(SUM(jl.credit), 0) as difference
    FROM journal_lines jl
    JOIN journal_entries je ON je.id = jl.journal_entry_id
    WHERE je.data_classification = 'live'
");
$tb = $result->fetch_assoc();

echo "Current Trial Balance Status:" . PHP_EOL;
echo "  Total Debits:  Shs " . number_format($tb['total_debits'], 2) . PHP_EOL;
echo "  Total Credits: Shs " . number_format($tb['total_credits'], 2) . PHP_EOL;
echo "  Difference:    Shs " . number_format($tb['difference'], 2) . PHP_EOL;
echo "  Status: " . (abs($tb['difference']) < 1 ? "✅ BALANCED" : "❌ UNBALANCED") . PHP_EOL . PHP_EOL;

// Check for accounts with zero activity
$result = $mysqli->query("
    SELECT COUNT(*) as zero_activity_count
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    WHERE jl.id IS NULL
");
$zeroAccounts = $result->fetch_assoc()['zero_activity_count'];
echo "Accounts with no transactions: {$zeroAccounts}" . PHP_EOL;
echo "  Issue: These show as empty lines in Trial Balance" . PHP_EOL;
echo "  Recommendation: Filter out zero-balance accounts or mark as 'show_in_reports'" . PHP_EOL . PHP_EOL;

// === 2. INCOME STATEMENT ANALYSIS ===
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "2. INCOME STATEMENT ANALYSIS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

$result = $mysqli->query("
    SELECT 
        SUM(CASE WHEN a.type = 'income' THEN jl.credit - jl.debit ELSE 0 END) as total_income,
        SUM(CASE WHEN a.type = 'expense' THEN jl.debit - jl.credit ELSE 0 END) as total_expenses
    FROM journal_lines jl
    JOIN journal_entries je ON je.id = jl.journal_entry_id
    JOIN accounts a ON a.id = jl.account_id
    WHERE je.data_classification = 'live'
      AND a.type IN ('income', 'expense')
");
$is = $result->fetch_assoc();
$netIncome = $is['total_income'] - $is['total_expenses'];

echo "Current P&L Status:" . PHP_EOL;
echo "  Total Income:    Shs " . number_format($is['total_income'], 2) . PHP_EOL;
echo "  Total Expenses:  Shs " . number_format($is['total_expenses'], 2) . PHP_EOL;
echo "  Net Income:      Shs " . number_format($netIncome, 2) . ($netIncome >= 0 ? " (Profit)" : " (Loss)") . PHP_EOL . PHP_EOL;

// Check for subtypes
$result = $mysqli->query("
    SELECT DISTINCT a.subtype, COUNT(*) as count
    FROM accounts a
    WHERE a.type IN ('income', 'expense')
    GROUP BY a.subtype
");
echo "Income/Expense Subtypes:" . PHP_EOL;
while ($row = $result->fetch_assoc()) {
    $subtype = $row['subtype'] ?: '(none)';
    echo "  {$subtype}: {$row['count']} accounts" . PHP_EOL;
}
echo "  Recommendation: Use subtypes for grouping (e.g., operating_income, operating_expense, other_income)" . PHP_EOL . PHP_EOL;

// === 3. BALANCE SHEET ANALYSIS ===
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "3. BALANCE SHEET ANALYSIS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

// Check opening balances status
$result = $mysqli->query("
    SELECT 
        fy.id,
        fy.name,
        fy.is_closed,
        COUNT(obb.id) as opening_balance_batches,
        SUM(CASE WHEN obb.status = 'posted' THEN 1 ELSE 0 END) as posted_batches
    FROM financial_years fy
    LEFT JOIN opening_balance_batches obb ON obb.financial_year_id = fy.id
    GROUP BY fy.id, fy.name, fy.is_closed, fy.start_date
    ORDER BY fy.start_date DESC
    LIMIT 3
");

echo "Financial Years & Opening Balances:" . PHP_EOL;
if ($result) {
while ($row = $result->fetch_assoc()) {
    $status = $row['is_closed'] ? 'Closed' : 'Open';
    $obStatus = $row['posted_batches'] > 0 ? "✅ Posted" : "❌ Not Posted";
    echo "  {$row['name']} ({$status}): {$obStatus}" . PHP_EOL;
}
} else {
    echo "  Error querying financial years: " . $mysqli->error . PHP_EOL;
}
echo PHP_EOL;

// Calculate BS equation
$result = $mysqli->query("
    SELECT 
        SUM(CASE WHEN a.type = 'asset' AND a.subtype != 'contra_asset' 
                 THEN jl.debit - jl.credit 
                 WHEN a.type = 'asset' AND a.subtype = 'contra_asset'
                 THEN jl.credit - jl.debit
                 ELSE 0 END) as total_assets,
        SUM(CASE WHEN a.type = 'liability' THEN jl.credit - jl.debit ELSE 0 END) as total_liabilities,
        SUM(CASE WHEN a.type = 'equity' THEN jl.credit - jl.debit ELSE 0 END) as total_equity
    FROM journal_lines jl
    JOIN journal_entries je ON je.id = jl.journal_entry_id
    JOIN accounts a ON a.id = jl.account_id
    WHERE je.data_classification = 'live'
      AND je.source_module != 'opening_balances'
");
$bs = $result->fetch_assoc();
$bsDifference = $bs['total_assets'] - ($bs['total_liabilities'] + $bs['total_equity']);

echo "Balance Sheet Equation (excluding opening balances):" . PHP_EOL;
echo "  Assets:      Shs " . number_format($bs['total_assets'], 2) . PHP_EOL;
echo "  Liabilities: Shs " . number_format($bs['total_liabilities'], 2) . PHP_EOL;
echo "  Equity:      Shs " . number_format($bs['total_equity'], 2) . PHP_EOL;
echo "  Difference:  Shs " . number_format($bsDifference, 2) . PHP_EOL;
echo "  Status: " . (abs($bsDifference) < 1 ? "✅ BALANCED" : "⚠️  UNBALANCED (may need year-end close)") . PHP_EOL . PHP_EOL;

// === 4. DATA QUALITY ISSUES ===
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "4. DATA QUALITY ANALYSIS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

// Check for journal entries without classification
$result = $mysqli->query("
    SELECT data_classification, COUNT(*) as count
    FROM journal_entries
    GROUP BY data_classification
");
echo "Journal Entry Classifications:" . PHP_EOL;
while ($row = $result->fetch_assoc()) {
    echo "  {$row['data_classification']}: {$row['count']} entries" . PHP_EOL;
}
echo PHP_EOL;

// Check for reversed entries
$result = $mysqli->query("SELECT COUNT(*) as count FROM journal_entries WHERE reversed = 1");
$reversedCount = $result->fetch_assoc()['count'];
echo "Reversed journal entries: {$reversedCount}" . PHP_EOL;
echo "  Note: These should not appear in reports (filtered by data_classification)" . PHP_EOL . PHP_EOL;

// Check for entries without periods
$result = $mysqli->query("
    SELECT COUNT(*) as count
    FROM journal_entries
    WHERE accounting_period_id IS NULL AND data_classification = 'live'
");
$noPeriod = $result->fetch_assoc()['count'];
echo "Live entries without accounting period: {$noPeriod}" . PHP_EOL;
if ($noPeriod > 0) {
    echo "  ⚠️  Issue: These entries won't filter correctly by period" . PHP_EOL;
    echo "  Recommendation: Assign accounting periods to all entries" . PHP_EOL;
}
echo PHP_EOL;

// === 5. ACCOUNT STRUCTURE ISSUES ===
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "5. CHART OF ACCOUNTS ANALYSIS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

$result = $mysqli->query("
    SELECT type, COUNT(*) as count
    FROM accounts
    GROUP BY type
    ORDER BY type
");
echo "Accounts by Type:" . PHP_EOL;
while ($row = $result->fetch_assoc()) {
    echo "  {$row['type']}: {$row['count']} accounts" . PHP_EOL;
}
echo PHP_EOL;

// Check for duplicate account codes
$result = $mysqli->query("
    SELECT code, COUNT(*) as count
    FROM accounts
    GROUP BY code
    HAVING count > 1
");
$duplicates = $result->num_rows;
if ($duplicates > 0) {
    echo "⚠️  Duplicate account codes found: {$duplicates}" . PHP_EOL;
    while ($row = $result->fetch_assoc()) {
        echo "  Code: {$row['code']} appears {$row['count']} times" . PHP_EOL;
    }
} else {
    echo "✅ No duplicate account codes" . PHP_EOL;
}
echo PHP_EOL;

// === 6. SPECIFIC ISSUES ===
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "6. SPECIFIC ACCOUNT CHECKS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

// Check Share Capital
$result = $mysqli->query("
    SELECT 
        a.code,
        a.name,
        COALESCE(SUM(jl.credit - jl.debit), 0) as gl_balance,
        (SELECT SUM(amount) FROM share_transactions) as share_trans_total
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    WHERE a.code = '3010'
    GROUP BY a.id
");
$shareCap = $result->fetch_assoc();
echo "Share Capital (3010):" . PHP_EOL;
echo "  GL Balance:            Shs " . number_format($shareCap['gl_balance'], 2) . PHP_EOL;
echo "  share_transactions:    Shs " . number_format($shareCap['share_trans_total'], 2) . PHP_EOL;
$scMatch = abs($shareCap['gl_balance'] - $shareCap['share_trans_total']) < 1;
echo "  Reconciliation: " . ($scMatch ? "✅ MATCHED" : "❌ MISMATCH") . PHP_EOL . PHP_EOL;

// Check Retained Earnings
$result = $mysqli->query("
    SELECT 
        a.code,
        a.name,
        COALESCE(SUM(jl.credit - jl.debit), 0) as balance
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    WHERE a.code = '3020'
    GROUP BY a.id
");
$re = $result->fetch_assoc();
echo "Retained Earnings (3020):" . PHP_EOL;
echo "  Balance: Shs " . number_format($re['balance'], 2) . PHP_EOL;
echo "  Note: Should accumulate prior period P&L after year-end close" . PHP_EOL . PHP_EOL;

$mysqli->close();

// === 7. RECOMMENDATIONS SUMMARY ===
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "RECOMMENDATIONS SUMMARY" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

echo "Priority 1 (Critical):" . PHP_EOL;
echo "  1. Ensure Trial Balance balances (debits = credits)" . PHP_EOL;
echo "  2. Post opening balances for all financial years" . PHP_EOL;
echo "  3. Assign accounting periods to all journal entries" . PHP_EOL . PHP_EOL;

echo "Priority 2 (Important):" . PHP_EOL;
echo "  4. Implement year-end close process (transfer P&L to Retained Earnings)" . PHP_EOL;
echo "  5. Add account subtypes for better Income Statement grouping" . PHP_EOL;
echo "  6. Filter out zero-balance accounts in Trial Balance display" . PHP_EOL . PHP_EOL;

echo "Priority 3 (Enhancement):" . PHP_EOL;
echo "  7. Add comparative columns (prior period, budget vs actual)" . PHP_EOL;
echo "  8. Add drill-down from reports to General Ledger" . PHP_EOL;
echo "  9. Add account hierarchy/parent-child for sub-totaling" . PHP_EOL;
echo "  10. Add export to Excel with proper formatting" . PHP_EOL . PHP_EOL;

echo "✅ Analysis complete!" . PHP_EOL;
