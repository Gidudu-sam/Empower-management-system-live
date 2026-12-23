<?php
/**
 * Investigation: Loans, Expenses, and Trial Balance Imbalance
 * 
 * NO CHANGES MADE - INVESTIGATION ONLY
 * 
 * Key Questions:
 * 1. Do loans post to GL (journal_lines)?
 * 2. Where are expenses recorded?
 * 3. What's causing the 203M TB imbalance?
 */

$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) die('Connection failed: ' . $mysqli->connect_error);

echo "╔════════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║     LOANS, EXPENSES & TB IMBALANCE INVESTIGATION               ║" . PHP_EOL;
echo "╚════════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ═══════════════════════════════════════════════════════════════
// PART 1: LOANS INVESTIGATION
// ═══════════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "PART 1: LOANS INVESTIGATION" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

// Check loans table
$result = $mysqli->query("
    SELECT 
        COUNT(*) as loan_count,
        SUM(principal_amount) as total_principal,
        SUM(CASE WHEN status = 'active' THEN principal_amount ELSE 0 END) as active_principal,
        SUM(CASE WHEN status = 'disbursed' THEN principal_amount ELSE 0 END) as disbursed_principal,
        SUM(CASE WHEN status = 'fully_paid' THEN principal_amount ELSE 0 END) as paid_principal
    FROM loans
");

if (!$result) {
    die("ERROR: " . $mysqli->error . PHP_EOL);
}

$loans = $result->fetch_assoc();

echo "LOANS TABLE OVERVIEW:" . PHP_EOL;
echo "  Total loans: " . $loans['loan_count'] . PHP_EOL;
echo "  Total principal: Shs " . number_format($loans['total_principal'], 2) . PHP_EOL;
echo "  Active loans: Shs " . number_format($loans['active_principal'], 2) . PHP_EOL;
echo "  Disbursed: Shs " . number_format($loans['disbursed_principal'], 2) . PHP_EOL;
echo "  Fully paid: Shs " . number_format($loans['paid_principal'], 2) . PHP_EOL . PHP_EOL;

// Check if loans have journal_entry_id
$result = $mysqli->query("
    SELECT 
        COUNT(*) as total_loans,
        SUM(CASE WHEN journal_entry_id IS NOT NULL THEN 1 ELSE 0 END) as loans_with_je,
        SUM(CASE WHEN journal_entry_id IS NULL THEN 1 ELSE 0 END) as loans_without_je
    FROM loans
");
$jeStatus = $result->fetch_assoc();

echo "DO LOANS LINK TO JOURNAL ENTRIES?" . PHP_EOL;
echo "  Total loans: " . $jeStatus['total_loans'] . PHP_EOL;
echo "  With journal_entry_id: " . $jeStatus['loans_with_je'] . PHP_EOL;
echo "  Without journal_entry_id: " . $jeStatus['loans_without_je'] . PHP_EOL;

if ($jeStatus['loans_with_je'] > 0) {
    echo "  ✅ Loans DO post to journal entries" . PHP_EOL;
} else {
    echo "  ❌ Loans DO NOT post to journal entries" . PHP_EOL;
}
echo PHP_EOL;

// Check GL account for loans receivable
$result = $mysqli->query("
    SELECT 
        a.id,
        a.code,
        a.name,
        COALESCE(SUM(jl.debit), 0) as total_debits,
        COALESCE(SUM(jl.credit), 0) as total_credits,
        COALESCE(SUM(jl.debit - jl.credit), 0) as net_balance
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    WHERE a.name LIKE '%loan%receivable%' OR a.code LIKE '11%'
    GROUP BY a.id
    ORDER BY a.code
");

echo "LOANS RECEIVABLE IN GL:" . PHP_EOL;
$glLoansTotal = 0;
while ($row = $result->fetch_assoc()) {
    echo "  {$row['code']} - {$row['name']}" . PHP_EOL;
    echo "    Debits:  Shs " . number_format($row['total_debits'], 2) . PHP_EOL;
    echo "    Credits: Shs " . number_format($row['total_credits'], 2) . PHP_EOL;
    echo "    Balance: Shs " . number_format($row['net_balance'], 2) . PHP_EOL;
    $glLoansTotal += $row['net_balance'];
}
echo "  TOTAL GL LOANS: Shs " . number_format($glLoansTotal, 2) . PHP_EOL . PHP_EOL;

// Compare loans table vs GL
echo "RECONCILIATION: loans table vs GL:" . PHP_EOL;
echo "  Loans table (active): Shs " . number_format($loans['active_principal'], 2) . PHP_EOL;
echo "  GL (Loans Receivable): Shs " . number_format($glLoansTotal, 2) . PHP_EOL;
$loanDifference = $loans['active_principal'] - $glLoansTotal;
echo "  Difference: Shs " . number_format($loanDifference, 2) . PHP_EOL;
if (abs($loanDifference) < 1) {
    echo "  ✅ MATCHED!" . PHP_EOL;
} else {
    echo "  ❌ MISMATCH - Loans not fully posted to GL" . PHP_EOL;
}
echo PHP_EOL;

// Check loan repayments
$result = $mysqli->query("
    SELECT 
        COUNT(*) as repayment_count,
        SUM(principal_paid) as total_principal_paid,
        SUM(interest_paid) as total_interest_paid,
        SUM(CASE WHEN journal_entry_id IS NOT NULL THEN 1 ELSE 0 END) as with_je
    FROM loan_repayments
");
$repayments = $result->fetch_assoc();

echo "LOAN REPAYMENTS:" . PHP_EOL;
echo "  Total repayments: " . $repayments['repayment_count'] . PHP_EOL;
echo "  Principal paid: Shs " . number_format($repayments['total_principal_paid'], 2) . PHP_EOL;
echo "  Interest paid: Shs " . number_format($repayments['total_interest_paid'], 2) . PHP_EOL;
echo "  Repayments with journal entries: " . $repayments['with_je'] . PHP_EOL;
if ($repayments['with_je'] > 0) {
    echo "  ✅ Repayments DO post to GL" . PHP_EOL;
} else {
    echo "  ❌ Repayments DO NOT post to GL" . PHP_EOL;
}
echo PHP_EOL;

// ═══════════════════════════════════════════════════════════════
// PART 2: EXPENSES INVESTIGATION
// ═══════════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "PART 2: EXPENSES INVESTIGATION" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

// Check expenses table
$result = $mysqli->query("
    SELECT 
        COUNT(*) as expense_count,
        SUM(amount) as total_amount,
        SUM(CASE WHEN journal_entry_id IS NOT NULL THEN 1 ELSE 0 END) as with_je,
        SUM(CASE WHEN journal_entry_id IS NULL THEN 1 ELSE 0 END) as without_je,
        MIN(expense_date) as earliest_date,
        MAX(expense_date) as latest_date
    FROM expenses
");
$expenses = $result->fetch_assoc();

echo "EXPENSES TABLE OVERVIEW:" . PHP_EOL;
echo "  Total expenses: " . $expenses['expense_count'] . PHP_EOL;
echo "  Total amount: Shs " . number_format($expenses['total_amount'], 2) . PHP_EOL;
echo "  Date range: {$expenses['earliest_date']} to {$expenses['latest_date']}" . PHP_EOL;
echo "  With journal_entry_id: " . $expenses['with_je'] . PHP_EOL;
echo "  Without journal_entry_id: " . $expenses['without_je'] . PHP_EOL;

if ($expenses['with_je'] > 0) {
    echo "  ✅ Some expenses post to GL" . PHP_EOL;
} else {
    echo "  ❌ Expenses DO NOT post to GL" . PHP_EOL;
}
echo PHP_EOL;

// Check GL expense accounts
$result = $mysqli->query("
    SELECT 
        a.code,
        a.name,
        COALESCE(SUM(jl.debit), 0) as total_debits,
        COALESCE(SUM(jl.credit), 0) as total_credits,
        COALESCE(SUM(jl.debit - jl.credit), 0) as net_expense
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    WHERE a.type = 'expense'
    GROUP BY a.id
    HAVING net_expense > 0
    ORDER BY net_expense DESC
    LIMIT 10
");

echo "TOP 10 EXPENSE ACCOUNTS IN GL:" . PHP_EOL;
$glExpensesTotal = 0;
$expenseCount = 0;
while ($row = $result->fetch_assoc()) {
    echo "  {$row['code']} - " . substr($row['name'], 0, 40) . ": Shs " . number_format($row['net_expense'], 2) . PHP_EOL;
    $glExpensesTotal += $row['net_expense'];
    $expenseCount++;
}
if ($expenseCount == 0) {
    echo "  ❌ NO EXPENSES IN GL!" . PHP_EOL;
}
echo "  TOTAL (all expense accounts): Shs " . number_format($glExpensesTotal, 2) . PHP_EOL . PHP_EOL;

// Compare expenses table vs GL
echo "RECONCILIATION: expenses table vs GL:" . PHP_EOL;
echo "  Expenses table: Shs " . number_format($expenses['total_amount'], 2) . PHP_EOL;
echo "  GL (Expense accounts): Shs " . number_format($glExpensesTotal, 2) . PHP_EOL;
$expenseDifference = $expenses['total_amount'] - $glExpensesTotal;
echo "  Difference: Shs " . number_format($expenseDifference, 2) . PHP_EOL;
if (abs($expenseDifference) < 1) {
    echo "  ✅ MATCHED!" . PHP_EOL;
} else {
    echo "  ❌ MISMATCH - Expenses not fully posted to GL" . PHP_EOL;
}
echo PHP_EOL;

// Check internal vouchers (alternative expense recording)
$result = $mysqli->query("SHOW TABLES LIKE 'internal_vouchers'");
if ($result->num_rows > 0) {
    $result = $mysqli->query("
        SELECT 
            COUNT(*) as voucher_count,
            SUM(amount) as total_amount,
            SUM(CASE WHEN journal_entry_id IS NOT NULL THEN 1 ELSE 0 END) as with_je
        FROM internal_vouchers
        WHERE voucher_type = 'expense'
    ");
    
    if ($result && $result->num_rows > 0) {
        $vouchers = $result->fetch_assoc();
        echo "INTERNAL VOUCHERS (Expenses):" . PHP_EOL;
        echo "  Count: " . $vouchers['voucher_count'] . PHP_EOL;
        echo "  Total: Shs " . number_format($vouchers['total_amount'], 2) . PHP_EOL;
        echo "  With journal entries: " . $vouchers['with_je'] . PHP_EOL . PHP_EOL;
    }
}

// ═══════════════════════════════════════════════════════════════
// PART 3: TRIAL BALANCE IMBALANCE ROOT CAUSE
// ═══════════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "PART 3: TRIAL BALANCE IMBALANCE - ROOT CAUSE ANALYSIS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

// Current TB status
$result = $mysqli->query("
    SELECT 
        SUM(debit) as total_debits,
        SUM(credit) as total_credits
    FROM journal_lines jl
    JOIN journal_entries je ON je.id = jl.journal_entry_id
    WHERE je.data_classification = 'live'
");
$tb = $result->fetch_assoc();
$difference = $tb['total_debits'] - $tb['total_credits'];

echo "CURRENT TRIAL BALANCE:" . PHP_EOL;
echo "  Debits:  Shs " . number_format($tb['total_debits'], 2) . PHP_EOL;
echo "  Credits: Shs " . number_format($tb['total_credits'], 2) . PHP_EOL;
echo "  Difference: Shs " . number_format($difference, 2) . PHP_EOL . PHP_EOL;

// Check savings
$result = $mysqli->query("
    SELECT 
        COUNT(*) as account_count,
        SUM(balance) as total_balance
    FROM savings_accounts
");
$savings = $result->fetch_assoc();

echo "SAVINGS ACCOUNTS:" . PHP_EOL;
echo "  Total accounts: " . $savings['account_count'] . PHP_EOL;
echo "  Total balance: Shs " . number_format($savings['total_balance'], 2) . PHP_EOL;

// Check if savings have GL posting
$result = $mysqli->query("
    SELECT 
        a.code,
        a.name,
        COALESCE(SUM(jl.credit - jl.debit), 0) as net_balance
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    WHERE a.name LIKE '%savings%' OR a.code LIKE '20%'
    GROUP BY a.id
    ORDER BY net_balance DESC
    LIMIT 5
");

echo "  Savings in GL:" . PHP_EOL;
$glSavingsTotal = 0;
while ($row = $result->fetch_assoc()) {
    echo "    {$row['code']} - " . substr($row['name'], 0, 35) . ": Shs " . number_format($row['net_balance'], 2) . PHP_EOL;
    $glSavingsTotal += $row['net_balance'];
}
echo "  Total savings in GL: Shs " . number_format($glSavingsTotal, 2) . PHP_EOL;
$savingsDiff = $savings['total_balance'] - $glSavingsTotal;
echo "  Difference: Shs " . number_format($savingsDiff, 2) . PHP_EOL . PHP_EOL;

// Potential imbalance sources
echo "POTENTIAL SOURCES OF 203M IMBALANCE:" . PHP_EOL . PHP_EOL;

$sources = [];

// 1. Loans not posted
if (abs($loanDifference) > 1) {
    $sources[] = [
        'source' => 'Loans not posted to GL',
        'amount' => $loanDifference,
        'impact' => 'DR (increases imbalance)'
    ];
    echo "1. Loans not posted: Shs " . number_format($loanDifference, 2) . PHP_EOL;
}

// 2. Expenses not posted
if (abs($expenseDifference) > 1) {
    $sources[] = [
        'source' => 'Expenses not posted to GL',
        'amount' => $expenseDifference,
        'impact' => 'DR (increases imbalance)'
    ];
    echo "2. Expenses not posted: Shs " . number_format($expenseDifference, 2) . PHP_EOL;
}

// 3. Savings not posted
if (abs($savingsDiff) > 1) {
    $sources[] = [
        'source' => 'Savings not posted to GL',
        'amount' => $savingsDiff,
        'impact' => 'CR (decreases imbalance)'
    ];
    echo "3. Savings not posted: Shs " . number_format($savingsDiff, 2) . PHP_EOL;
}

echo PHP_EOL;

// Calculate what the imbalance would be if we fix these
$adjustedDifference = $difference - $loanDifference - $expenseDifference + $savingsDiff;
echo "If we fix these issues:" . PHP_EOL;
echo "  Current imbalance: Shs " . number_format($difference, 2) . PHP_EOL;
echo "  Adjusted imbalance: Shs " . number_format($adjustedDifference, 2) . PHP_EOL;
if (abs($adjustedDifference) < 1000) {
    echo "  ✅ This would BALANCE the books!" . PHP_EOL;
} else {
    echo "  ⚠️  Still " . number_format($adjustedDifference, 2) . " off - other issues exist" . PHP_EOL;
}
echo PHP_EOL;

// ═══════════════════════════════════════════════════════════════
// PART 4: SUMMARY & RECOMMENDATIONS
// ═══════════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "SUMMARY & RECOMMENDATIONS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

echo "KEY FINDINGS:" . PHP_EOL . PHP_EOL;

echo "1. LOANS:" . PHP_EOL;
if ($jeStatus['loans_with_je'] > 0) {
    echo "   ✅ Loans ARE posting to GL" . PHP_EOL;
    echo "   - {$jeStatus['loans_with_je']} loans have journal entries" . PHP_EOL;
} else {
    echo "   ❌ Loans NOT posting to GL" . PHP_EOL;
    echo "   - Operational data only (loans table)" . PHP_EOL;
    echo "   - GL doesn't reflect Shs " . number_format($loans['active_principal'], 2) . " in loans" . PHP_EOL;
}
echo PHP_EOL;

echo "2. EXPENSES:" . PHP_EOL;
if ($expenses['with_je'] > 0) {
    echo "   ✅ Some expenses post to GL" . PHP_EOL;
    echo "   - {$expenses['with_je']} out of {$expenses['expense_count']} have journal entries" . PHP_EOL;
} else {
    echo "   ❌ Expenses NOT posting to GL" . PHP_EOL;
    echo "   - Operational data only (expenses table)" . PHP_EOL;
    echo "   - GL doesn't reflect Shs " . number_format($expenses['total_amount'], 2) . " in expenses" . PHP_EOL;
}
echo PHP_EOL;

echo "3. TRIAL BALANCE IMBALANCE:" . PHP_EOL;
echo "   ❌ Shs " . number_format($difference, 2) . " off" . PHP_EOL;
if (count($sources) > 0) {
    echo "   Likely caused by:" . PHP_EOL;
    foreach ($sources as $s) {
        echo "     - {$s['source']}: Shs " . number_format(abs($s['amount']), 2) . PHP_EOL;
    }
} else {
    echo "   Need further investigation" . PHP_EOL;
}
echo PHP_EOL;

echo "WHAT NEEDS TO HAPPEN:" . PHP_EOL . PHP_EOL;

echo "Option A: AUTOMATED GL POSTING (Recommended)" . PHP_EOL;
echo "  - Configure system to auto-post loans/expenses to GL" . PHP_EOL;
echo "  - Every loan disbursement creates journal entry" . PHP_EOL;
echo "  - Every expense creates journal entry" . PHP_EOL;
echo "  - TB stays balanced automatically" . PHP_EOL . PHP_EOL;

echo "Option B: MANUAL RECONCILIATION" . PHP_EOL;
echo "  - Create periodic journal entries" . PHP_EOL;
echo "  - Manually sum loans/expenses" . PHP_EOL;
echo "  - Post to GL monthly/quarterly" . PHP_EOL;
echo "  - More work, risk of errors" . PHP_EOL . PHP_EOL;

echo "Option C: MIGRATION SCRIPT" . PHP_EOL;
echo "  - One-time script to post historical data" . PHP_EOL;
echo "  - Then enable automated posting going forward" . PHP_EOL;
echo "  - Best of both worlds" . PHP_EOL . PHP_EOL;

$mysqli->close();

echo "╔════════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║                  INVESTIGATION COMPLETE                        ║" . PHP_EOL;
echo "║              No changes made to database                       ║" . PHP_EOL;
echo "╚════════════════════════════════════════════════════════════════╝" . PHP_EOL;
