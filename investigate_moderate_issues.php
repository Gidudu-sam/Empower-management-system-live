<?php
/**
 * Investigation of Moderate Issues (5-8)
 * 
 * NO CHANGES MADE - INVESTIGATION ONLY
 */

$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) die('Connection failed: ' . $mysqli->connect_error);

echo "╔════════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║         MODERATE ISSUES INVESTIGATION (READ-ONLY)              ║" . PHP_EOL;
echo "╚════════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ═══════════════════════════════════════════════════════════════
// ISSUE 5: 84 Accounts with Zero Transactions
// ═══════════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "ISSUE 5: ACCOUNTS WITH ZERO TRANSACTIONS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

$result = $mysqli->query("
    SELECT 
        a.id,
        a.code,
        a.name,
        a.type,
        a.is_active,
        a.is_system,
        COUNT(jl.id) as transaction_count
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    GROUP BY a.id
    HAVING transaction_count = 0
    ORDER BY a.type, a.code
");

$zeroAccounts = [];
while ($row = $result->fetch_assoc()) {
    $zeroAccounts[] = $row;
}

echo "Total accounts with zero transactions: " . count($zeroAccounts) . PHP_EOL . PHP_EOL;

// Group by type
$byType = [];
foreach ($zeroAccounts as $acc) {
    $byType[$acc['type']][] = $acc;
}

echo "Breakdown by type:" . PHP_EOL;
foreach ($byType as $type => $accounts) {
    echo "  {$type}: " . count($accounts) . " accounts" . PHP_EOL;
}
echo PHP_EOL;

// Show sample of each type
echo "Sample accounts (first 5 per type):" . PHP_EOL . PHP_EOL;
foreach ($byType as $type => $accounts) {
    echo "  " . strtoupper($type) . ":" . PHP_EOL;
    foreach (array_slice($accounts, 0, 5) as $acc) {
        $status = $acc['is_active'] ? 'Active' : 'Inactive';
        $system = $acc['is_system'] ? ' [SYSTEM]' : '';
        echo "    {$acc['code']} - {$acc['name']} ({$status}){$system}" . PHP_EOL;
    }
    if (count($accounts) > 5) {
        echo "    ... and " . (count($accounts) - 5) . " more" . PHP_EOL;
    }
    echo PHP_EOL;
}

// Analysis
echo "Analysis:" . PHP_EOL;
$activeZero = array_filter($zeroAccounts, fn($a) => $a['is_active'] == 1);
$inactiveZero = array_filter($zeroAccounts, fn($a) => $a['is_active'] == 0);
$systemZero = array_filter($zeroAccounts, fn($a) => $a['is_system'] == 1);

echo "  Active accounts with no transactions: " . count($activeZero) . PHP_EOL;
echo "  Inactive accounts with no transactions: " . count($inactiveZero) . PHP_EOL;
echo "  System accounts with no transactions: " . count($systemZero) . PHP_EOL . PHP_EOL;

echo "Recommendations:" . PHP_EOL;
echo "  1. Consider hiding inactive accounts from reports" . PHP_EOL;
echo "  2. Add 'Hide zero-balance accounts' checkbox on reports" . PHP_EOL;
echo "  3. Mark unused accounts as inactive in Chart of Accounts" . PHP_EOL . PHP_EOL;

// ═══════════════════════════════════════════════════════════════
// ISSUE 6: 7 Journal Entries Without Accounting Periods
// ═══════════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "ISSUE 6: JOURNAL ENTRIES WITHOUT ACCOUNTING PERIODS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

$result = $mysqli->query("
    SELECT 
        je.id,
        je.entry_number,
        je.entry_date,
        je.description,
        je.source_module,
        je.financial_year_id,
        je.accounting_period_id,
        je.created_at,
        COUNT(jl.id) as line_count,
        SUM(jl.debit) as total_debit
    FROM journal_entries je
    LEFT JOIN journal_lines jl ON jl.journal_entry_id = je.id
    WHERE je.accounting_period_id IS NULL
      AND je.data_classification = 'live'
    GROUP BY je.id
    ORDER BY je.entry_date DESC
");

echo "Entries without accounting period:" . PHP_EOL . PHP_EOL;
$noPeriodEntries = [];
while ($row = $result->fetch_assoc()) {
    $noPeriodEntries[] = $row;
    printf("ID: %d | %s | Date: %s | Lines: %d | Amount: %s\n",
        $row['id'],
        $row['entry_number'],
        $row['entry_date'],
        $row['line_count'],
        number_format($row['total_debit'], 2)
    );
    echo "  Description: " . substr($row['description'], 0, 60) . PHP_EOL;
    echo "  Source: " . ($row['source_module'] ?: 'manual') . PHP_EOL;
    echo "  Created: " . $row['created_at'] . PHP_EOL . PHP_EOL;
}

if (count($noPeriodEntries) > 0) {
    echo "Impact:" . PHP_EOL;
    echo "  - These entries won't appear when filtering by accounting period" . PHP_EOL;
    echo "  - Reports filtered by period will be incomplete" . PHP_EOL;
    echo "  - May cause reconciliation issues" . PHP_EOL . PHP_EOL;
    
    // Check which periods they should belong to
    echo "Suggested period assignments:" . PHP_EOL;
    foreach ($noPeriodEntries as $entry) {
        $result2 = $mysqli->query("
            SELECT id, name, start_date, end_date
            FROM accounting_periods
            WHERE '{$entry['entry_date']}' BETWEEN start_date AND end_date
            LIMIT 1
        ");
        
        if ($result2->num_rows > 0) {
            $period = $result2->fetch_assoc();
            echo "  {$entry['entry_number']} → Period: {$period['name']} (ID {$period['id']})" . PHP_EOL;
        } else {
            echo "  {$entry['entry_number']} → ⚠️ No matching period for date {$entry['entry_date']}" . PHP_EOL;
        }
    }
    echo PHP_EOL;
    
    echo "Recommendation:" . PHP_EOL;
    echo "  Run SQL to auto-assign periods based on entry_date" . PHP_EOL;
    echo "  SQL provided in recommendations document" . PHP_EOL . PHP_EOL;
} else {
    echo "✅ All journal entries have accounting periods assigned!" . PHP_EOL . PHP_EOL;
}

// ═══════════════════════════════════════════════════════════════
// ISSUE 7: No Drill-Down from Reports to GL
// ═══════════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "ISSUE 7: DRILL-DOWN FUNCTIONALITY ANALYSIS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

echo "Current State:" . PHP_EOL;
echo "  Checking if drill-down links exist in report views..." . PHP_EOL . PHP_EOL;

// Check Trial Balance view
$tbView = file_get_contents('app/views/accounting-reports/trial-balance.php');
$hasDrillDown = strpos($tbView, 'report-general-ledger') !== false;

if ($hasDrillDown) {
    echo "✅ Trial Balance HAS drill-down links to General Ledger" . PHP_EOL;
    
    // Find the actual link pattern
    preg_match('/href="([^"]+report-general-ledger[^"]+)"/', $tbView, $matches);
    if (!empty($matches[1])) {
        echo "  Link pattern found: " . $matches[1] . PHP_EOL;
    }
} else {
    echo "❌ Trial Balance has NO drill-down links" . PHP_EOL;
}
echo PHP_EOL;

// Check Income Statement view
$isView = file_get_contents('app/views/accounting-reports/income-statement.php');
$hasDrillDownIS = strpos($isView, 'report-general-ledger') !== false;

if ($hasDrillDownIS) {
    echo "✅ Income Statement HAS drill-down links" . PHP_EOL;
} else {
    echo "❌ Income Statement has NO drill-down links" . PHP_EOL;
}
echo PHP_EOL;

// Check Balance Sheet view
$bsView = file_get_contents('app/views/accounting-reports/balance-sheet.php');
$hasDrillDownBS = strpos($bsView, 'report-general-ledger') !== false;

if ($hasDrillDownBS) {
    echo "✅ Balance Sheet HAS drill-down links" . PHP_EOL;
} else {
    echo "❌ Balance Sheet has NO drill-down links" . PHP_EOL;
}
echo PHP_EOL;

echo "Analysis:" . PHP_EOL;
if ($hasDrillDown && $hasDrillDownIS && $hasDrillDownBS) {
    echo "  All reports already have drill-down functionality!" . PHP_EOL;
    echo "  Users can click account codes to view General Ledger" . PHP_EOL;
} elseif ($hasDrillDown || $hasDrillDownIS || $hasDrillDownBS) {
    echo "  Some reports have drill-down, but not all" . PHP_EOL;
    echo "  Inconsistent UX across reports" . PHP_EOL;
} else {
    echo "  No drill-down links found in any report" . PHP_EOL;
    echo "  Users cannot investigate transactions from reports" . PHP_EOL;
}
echo PHP_EOL;

echo "What drill-down should enable:" . PHP_EOL;
echo "  1. Click account code → View General Ledger for that account" . PHP_EOL;
echo "  2. Click amount → See journal entries for that account/period" . PHP_EOL;
echo "  3. From GL → Click entry number → View full journal entry" . PHP_EOL;
echo "  4. From entry → View source transaction (loan, expense, etc.)" . PHP_EOL . PHP_EOL;

echo "Example flow:" . PHP_EOL;
echo "  Trial Balance → 3010 Share Capital (67.7M)" . PHP_EOL;
echo "    ↓ Click code" . PHP_EOL;
echo "  General Ledger → Shows all 109 member lines" . PHP_EOL;
echo "    ↓ Click entry JE02808" . PHP_EOL;
echo "  Journal Entry Detail → Full entry with all lines" . PHP_EOL;
echo "    ↓ Click member name" . PHP_EOL;
echo "  Member Profile → View share transactions" . PHP_EOL . PHP_EOL;

// ═══════════════════════════════════════════════════════════════
// ISSUE 8: No Prior Period Comparisons
// ═══════════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "ISSUE 8: PRIOR PERIOD COMPARISON ANALYSIS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

echo "Current State:" . PHP_EOL;
echo "  Reports show only current period data" . PHP_EOL;
echo "  No comparison columns in any report" . PHP_EOL . PHP_EOL;

// Check available financial years and periods
$result = $mysqli->query("
    SELECT 
        fy.id,
        fy.name,
        fy.start_date,
        fy.end_date,
        COUNT(DISTINCT ap.id) as period_count,
        COUNT(DISTINCT je.id) as entry_count
    FROM financial_years fy
    LEFT JOIN accounting_periods ap ON ap.financial_year_id = fy.id
    LEFT JOIN journal_entries je ON je.financial_year_id = fy.id
    GROUP BY fy.id
    ORDER BY fy.start_date DESC
");

echo "Available Financial Years:" . PHP_EOL;
$years = [];
while ($row = $result->fetch_assoc()) {
    $years[] = $row;
    printf("  %s: %d periods, %d entries (%s to %s)\n",
        $row['name'],
        $row['period_count'],
        $row['entry_count'],
        $row['start_date'],
        $row['end_date']
    );
}
echo PHP_EOL;

if (count($years) >= 2) {
    echo "✅ Multiple financial years available for comparison" . PHP_EOL . PHP_EOL;
    
    // Check data quality for comparison
    $fy1 = $years[0]; // Most recent
    $fy2 = $years[1]; // Prior year
    
    echo "Comparison feasibility ({$fy1['name']} vs {$fy2['name']}):" . PHP_EOL;
    
    // Check if both have data
    if ($fy1['entry_count'] > 0 && $fy2['entry_count'] > 0) {
        echo "  ✅ Both years have journal entries" . PHP_EOL;
        
        // Check account activity in both years
        $result = $mysqli->query("
            SELECT 
                SUM(CASE WHEN je.financial_year_id = {$fy1['id']} THEN 1 ELSE 0 END) as current_entries,
                SUM(CASE WHEN je.financial_year_id = {$fy2['id']} THEN 1 ELSE 0 END) as prior_entries,
                COUNT(DISTINCT a.id) as accounts_used
            FROM accounts a
            JOIN journal_lines jl ON jl.account_id = a.id
            JOIN journal_entries je ON je.id = jl.journal_entry_id
            WHERE je.financial_year_id IN ({$fy1['id']}, {$fy2['id']})
        ");
        $comparison = $result->fetch_assoc();
        
        echo "  Current year entries: " . $comparison['current_entries'] . PHP_EOL;
        echo "  Prior year entries: " . $comparison['prior_entries'] . PHP_EOL;
        echo "  Accounts with activity in both: " . $comparison['accounts_used'] . PHP_EOL;
        
    } else {
        echo "  ⚠️ One or both years have no data" . PHP_EOL;
    }
} else {
    echo "⚠️ Only one financial year available" . PHP_EOL;
    echo "  Need at least 2 years for meaningful comparison" . PHP_EOL;
}
echo PHP_EOL;

echo "What comparison features would enable:" . PHP_EOL;
echo "  1. Income Statement:" . PHP_EOL;
echo "     - Current period vs prior period" . PHP_EOL;
echo "     - % change in revenue/expenses" . PHP_EOL;
echo "     - Trend analysis" . PHP_EOL . PHP_EOL;
echo "  2. Balance Sheet:" . PHP_EOL;
echo "     - Current vs prior year-end" . PHP_EOL;
echo "     - Asset/liability growth" . PHP_EOL;
echo "     - Working capital changes" . PHP_EOL . PHP_EOL;
echo "  3. Trial Balance:" . PHP_EOL;
echo "     - Period-over-period changes" . PHP_EOL;
echo "     - Variance analysis" . PHP_EOL . PHP_EOL;

echo "Example comparison view:" . PHP_EOL;
echo "  Account              2026        2025      Change      %" . PHP_EOL;
echo "  Loan Interest     15,000,000  12,000,000  +3,000,000  +25%" . PHP_EOL;
echo "  Service Fees       4,688,004   3,500,000  +1,188,004  +34%" . PHP_EOL . PHP_EOL;

// Check for accounting periods comparison
$result = $mysqli->query("
    SELECT 
        ap.id,
        ap.name,
        ap.start_date,
        ap.end_date,
        COUNT(DISTINCT je.id) as entry_count
    FROM accounting_periods ap
    LEFT JOIN journal_entries je ON je.accounting_period_id = ap.id
    GROUP BY ap.id
    ORDER BY ap.start_date DESC
    LIMIT 5
");

echo "Recent Accounting Periods:" . PHP_EOL;
while ($row = $result->fetch_assoc()) {
    printf("  %s: %d entries (%s to %s)\n",
        $row['name'],
        $row['entry_count'],
        $row['start_date'],
        $row['end_date']
    );
}
echo PHP_EOL;

echo "Recommendation:" . PHP_EOL;
echo "  Add comparison columns showing:" . PHP_EOL;
echo "  - Prior period (same period last year)" . PHP_EOL;
echo "  - Prior month/quarter" . PHP_EOL;
echo "  - % variance" . PHP_EOL;
echo "  - Trend indicators (↑ ↓ →)" . PHP_EOL . PHP_EOL;

$mysqli->close();

echo "╔════════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║                  INVESTIGATION COMPLETE                        ║" . PHP_EOL;
echo "║              No changes made to database                       ║" . PHP_EOL;
echo "╚════════════════════════════════════════════════════════════════╝" . PHP_EOL;
