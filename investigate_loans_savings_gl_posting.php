<?php
/**
 * Investigation: Are Loans and Savings Posting to GL Properly?
 * 
 * NO CHANGES MADE - INVESTIGATION ONLY
 */

$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) die('Connection failed: ' . $mysqli->connect_error);

echo "╔════════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║      LOANS & SAVINGS GL POSTING INVESTIGATION                  ║" . PHP_EOL;
echo "╚════════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ═══════════════════════════════════════════════════════════════
// PART 1: LOANS INVESTIGATION
// ═══════════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "PART 1: LOANS - Are They Posting to GL?" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

// Check total loans
$result = $mysqli->query("
    SELECT 
        COUNT(*) as total_loans,
        SUM(loan_amount) as total_loan_amount,
        SUM(outstanding) as total_outstanding,
        SUM(amount_paid) as total_paid,
        SUM(CASE WHEN journal_entry_id IS NOT NULL THEN 1 ELSE 0 END) as loans_with_je,
        SUM(CASE WHEN journal_entry_id IS NULL THEN 1 ELSE 0 END) as loans_without_je,
        SUM(CASE WHEN journal_entry_id IS NOT NULL THEN loan_amount ELSE 0 END) as posted_amount,
        SUM(CASE WHEN journal_entry_id IS NULL THEN loan_amount ELSE 0 END) as unposted_amount
    FROM loans
    WHERE status IN ('active', 'completed', 'overdue', 'defaulted')
");

$loans = $result->fetch_assoc();

echo "LOANS OVERVIEW:" . PHP_EOL;
echo "  Total loans (active/completed/overdue): " . $loans['total_loans'] . PHP_EOL;
echo "  Total loan amount disbursed: Shs " . number_format($loans['total_loan_amount'], 2) . PHP_EOL;
echo "  Total outstanding: Shs " . number_format($loans['total_outstanding'], 2) . PHP_EOL;
echo "  Total paid: Shs " . number_format($loans['total_paid'], 2) . PHP_EOL . PHP_EOL;

echo "GL POSTING STATUS:" . PHP_EOL;
echo "  Loans WITH journal_entry_id: " . $loans['loans_with_je'] . " (" . number_format($loans['posted_amount'], 2) . ")" . PHP_EOL;
echo "  Loans WITHOUT journal_entry_id: " . $loans['loans_without_je'] . " (" . number_format($loans['unposted_amount'], 2) . ")" . PHP_EOL;

$postingPercentage = $loans['total_loans'] > 0 ? ($loans['loans_with_je'] / $loans['total_loans']) * 100 : 0;
echo "  Posting rate: " . number_format($postingPercentage, 1) . "%" . PHP_EOL . PHP_EOL;

if ($loans['loans_with_je'] > 0) {
    echo "✅ GOOD: Some loans ARE posting to GL" . PHP_EOL;
} else {
    echo "❌ PROBLEM: NO loans are posting to GL" . PHP_EOL;
}

if ($loans['loans_without_je'] > 0) {
    echo "⚠️  WARNING: " . $loans['loans_without_je'] . " loans NOT posted (Shs " . number_format($loans['unposted_amount'], 2) . ")" . PHP_EOL;
}
echo PHP_EOL;

// Check GL account for loans receivable
echo "WHAT'S IN THE GL FOR LOANS:" . PHP_EOL;
$result = $mysqli->query("
    SELECT 
        a.id,
        a.code,
        a.name,
        a.type,
        COALESCE(SUM(jl.debit), 0) as total_debits,
        COALESCE(SUM(jl.credit), 0) as total_credits,
        COALESCE(SUM(jl.debit - jl.credit), 0) as net_balance
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    WHERE (a.name LIKE '%loan%' OR a.code LIKE '11%') 
      AND a.type = 'asset'
    GROUP BY a.id
    ORDER BY net_balance DESC
");

$glLoansTotal = 0;
$loanAccounts = [];
while ($row = $result->fetch_assoc()) {
    $loanAccounts[] = $row;
    echo "  {$row['code']} - {$row['name']}" . PHP_EOL;
    echo "    Debits:  Shs " . number_format($row['total_debits'], 2) . PHP_EOL;
    echo "    Credits: Shs " . number_format($row['total_credits'], 2) . PHP_EOL;
    echo "    Balance: Shs " . number_format($row['net_balance'], 2) . PHP_EOL;
    $glLoansTotal += $row['net_balance'];
}
echo "  ----------------------------------------------" . PHP_EOL;
echo "  TOTAL LOANS IN GL: Shs " . number_format($glLoansTotal, 2) . PHP_EOL . PHP_EOL;

// Reconciliation
echo "RECONCILIATION (Loans Table vs GL):" . PHP_EOL;
echo "  Loans Table (outstanding): Shs " . number_format($loans['total_outstanding'], 2) . PHP_EOL;
echo "  GL (Loans Receivable):     Shs " . number_format($glLoansTotal, 2) . PHP_EOL;
$loanDifference = $loans['total_outstanding'] - $glLoansTotal;
echo "  Difference:                Shs " . number_format($loanDifference, 2) . PHP_EOL;

if (abs($loanDifference) < 1000) {
    echo "  ✅ MATCHED - Loans are posting correctly!" . PHP_EOL;
} else {
    echo "  ❌ MISMATCH - Loans are NOT fully posted to GL" . PHP_EOL;
    echo "     This difference contributes to TB imbalance" . PHP_EOL;
}
echo PHP_EOL;

// Check loan repayments
echo "LOAN REPAYMENTS:" . PHP_EOL;
$result = $mysqli->query("
    SELECT 
        COUNT(*) as repayment_count,
        SUM(principal_paid) as total_principal_paid,
        SUM(interest_paid) as total_interest_paid,
        SUM(penalty_paid) as total_penalty_paid,
        SUM(CASE WHEN journal_entry_id IS NOT NULL THEN 1 ELSE 0 END) as with_je,
        SUM(CASE WHEN journal_entry_id IS NULL THEN 1 ELSE 0 END) as without_je
    FROM loan_repayments
");

$repayments = $result->fetch_assoc();
echo "  Total repayments: " . $repayments['repayment_count'] . PHP_EOL;
echo "  Principal paid: Shs " . number_format($repayments['total_principal_paid'], 2) . PHP_EOL;
echo "  Interest paid: Shs " . number_format($repayments['total_interest_paid'], 2) . PHP_EOL;
echo "  Penalty paid: Shs " . number_format($repayments['total_penalty_paid'], 2) . PHP_EOL;
echo "  Repayments WITH journal entry: " . $repayments['with_je'] . PHP_EOL;
echo "  Repayments WITHOUT journal entry: " . $repayments['without_je'] . PHP_EOL;

$repaymentPostingRate = $repayments['repayment_count'] > 0 ? ($repayments['with_je'] / $repayments['repayment_count']) * 100 : 0;
echo "  Posting rate: " . number_format($repaymentPostingRate, 1) . "%" . PHP_EOL . PHP_EOL;

// Sample of posted loans
if ($loans['loans_with_je'] > 0) {
    echo "SAMPLE OF LOANS THAT POSTED TO GL (first 5):" . PHP_EOL;
    $result = $mysqli->query("
        SELECT 
            l.id,
            l.loan_number,
            l.loan_amount,
            l.outstanding,
            l.journal_entry_id,
            je.entry_number,
            je.entry_date
        FROM loans l
        JOIN journal_entries je ON je.id = l.journal_entry_id
        WHERE l.journal_entry_id IS NOT NULL
        ORDER BY l.disbursement_date DESC
        LIMIT 5
    ");
    
    while ($row = $result->fetch_assoc()) {
        echo "  {$row['loan_number']}: Shs " . number_format($row['loan_amount'], 2);
        echo " → JE: {$row['entry_number']} ({$row['entry_date']})" . PHP_EOL;
    }
    echo PHP_EOL;
}

// Sample of UNposted loans
if ($loans['loans_without_je'] > 0) {
    echo "SAMPLE OF LOANS THAT DID NOT POST TO GL (first 5):" . PHP_EOL;
    $result = $mysqli->query("
        SELECT 
            l.id,
            l.loan_number,
            l.loan_amount,
            l.outstanding,
            l.disbursement_date,
            l.status
        FROM loans l
        WHERE l.journal_entry_id IS NULL
          AND l.status IN ('active', 'completed', 'overdue')
        ORDER BY l.disbursement_date DESC
        LIMIT 5
    ");
    
    while ($row = $result->fetch_assoc()) {
        echo "  {$row['loan_number']}: Shs " . number_format($row['loan_amount'], 2);
        echo " (Status: {$row['status']}, Disbursed: {$row['disbursement_date']}) ❌" . PHP_EOL;
    }
    echo PHP_EOL;
}

// ═══════════════════════════════════════════════════════════════
// PART 2: SAVINGS INVESTIGATION
// ═══════════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "PART 2: SAVINGS - Are They Posting to GL?" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

// Check savings accounts
$result = $mysqli->query("
    SELECT 
        COUNT(*) as account_count,
        SUM(balance) as total_balance,
        SUM(CASE WHEN balance > 0 THEN balance ELSE 0 END) as positive_balances,
        SUM(CASE WHEN balance < 0 THEN balance ELSE 0 END) as negative_balances
    FROM savings_accounts
    WHERE status = 'active'
");

$savings = $result->fetch_assoc();

echo "SAVINGS ACCOUNTS OVERVIEW:" . PHP_EOL;
echo "  Active accounts: " . $savings['account_count'] . PHP_EOL;
echo "  Total balance: Shs " . number_format($savings['total_balance'], 2) . PHP_EOL;
echo "  Positive balances: Shs " . number_format($savings['positive_balances'], 2) . PHP_EOL;
if ($savings['negative_balances'] < 0) {
    echo "  Negative balances: Shs " . number_format($savings['negative_balances'], 2) . " ⚠️" . PHP_EOL;
}
echo PHP_EOL;

// Check savings transactions
$result = $mysqli->query("
    SELECT 
        COUNT(*) as transaction_count,
        SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE 0 END) as total_deposits,
        SUM(CASE WHEN transaction_type = 'withdrawal' THEN amount ELSE 0 END) as total_withdrawals,
        SUM(CASE WHEN journal_entry_id IS NOT NULL THEN 1 ELSE 0 END) as with_je,
        SUM(CASE WHEN journal_entry_id IS NULL THEN 1 ELSE 0 END) as without_je
    FROM savings_transactions
");

$savingsTxns = $result->fetch_assoc();

echo "SAVINGS TRANSACTIONS:" . PHP_EOL;
echo "  Total transactions: " . $savingsTxns['transaction_count'] . PHP_EOL;
echo "  Total deposits: Shs " . number_format($savingsTxns['total_deposits'], 2) . PHP_EOL;
echo "  Total withdrawals: Shs " . number_format($savingsTxns['total_withdrawals'], 2) . PHP_EOL;
echo "  WITH journal_entry_id: " . $savingsTxns['with_je'] . PHP_EOL;
echo "  WITHOUT journal_entry_id: " . $savingsTxns['without_je'] . PHP_EOL;

$savingsPostingRate = $savingsTxns['transaction_count'] > 0 ? ($savingsTxns['with_je'] / $savingsTxns['transaction_count']) * 100 : 0;
echo "  Posting rate: " . number_format($savingsPostingRate, 1) . "%" . PHP_EOL . PHP_EOL;

if ($savingsTxns['with_je'] > 0) {
    echo "✅ GOOD: Some savings transactions ARE posting to GL" . PHP_EOL;
} else {
    echo "❌ PROBLEM: NO savings transactions are posting to GL" . PHP_EOL;
}

if ($savingsTxns['without_je'] > 0) {
    echo "⚠️  WARNING: " . $savingsTxns['without_je'] . " transactions NOT posted" . PHP_EOL;
}
echo PHP_EOL;

// Check GL accounts for savings
echo "WHAT'S IN THE GL FOR SAVINGS:" . PHP_EOL;
$result = $mysqli->query("
    SELECT 
        a.id,
        a.code,
        a.name,
        a.type,
        COALESCE(SUM(jl.debit), 0) as total_debits,
        COALESCE(SUM(jl.credit), 0) as total_credits,
        COALESCE(SUM(jl.credit - jl.debit), 0) as net_balance
    FROM accounts a
    LEFT JOIN journal_lines jl ON jl.account_id = a.id
    WHERE (a.name LIKE '%saving%' OR a.code LIKE '20%')
      AND a.type = 'liability'
    GROUP BY a.id
    ORDER BY net_balance DESC
");

$glSavingsTotal = 0;
$savingsAccounts = [];
while ($row = $result->fetch_assoc()) {
    $savingsAccounts[] = $row;
    if ($row['net_balance'] != 0) {
        echo "  {$row['code']} - {$row['name']}" . PHP_EOL;
        echo "    Debits:  Shs " . number_format($row['total_debits'], 2) . PHP_EOL;
        echo "    Credits: Shs " . number_format($row['total_credits'], 2) . PHP_EOL;
        echo "    Balance: Shs " . number_format($row['net_balance'], 2) . PHP_EOL;
        $glSavingsTotal += $row['net_balance'];
    }
}
echo "  ----------------------------------------------" . PHP_EOL;
echo "  TOTAL SAVINGS IN GL: Shs " . number_format($glSavingsTotal, 2) . PHP_EOL . PHP_EOL;

// Reconciliation
echo "RECONCILIATION (Savings Table vs GL):" . PHP_EOL;
echo "  Savings Accounts (balances): Shs " . number_format($savings['total_balance'], 2) . PHP_EOL;
echo "  GL (Savings Liability):      Shs " . number_format($glSavingsTotal, 2) . PHP_EOL;
$savingsDifference = $savings['total_balance'] - $glSavingsTotal;
echo "  Difference:                  Shs " . number_format($savingsDifference, 2) . PHP_EOL;

if (abs($savingsDifference) < 1000) {
    echo "  ✅ MATCHED - Savings are posting correctly!" . PHP_EOL;
} else {
    echo "  ❌ MISMATCH - Savings are NOT fully posted to GL" . PHP_EOL;
    echo "     This difference contributes to TB imbalance" . PHP_EOL;
}
echo PHP_EOL;

// ═══════════════════════════════════════════════════════════════
// PART 3: IMPACT ON TRIAL BALANCE
// ═══════════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "PART 3: IMPACT ON TRIAL BALANCE IMBALANCE" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

// Current TB imbalance
$result = $mysqli->query("
    SELECT 
        SUM(debit) as total_debits,
        SUM(credit) as total_credits
    FROM journal_lines jl
    JOIN journal_entries je ON je.id = jl.journal_entry_id
    WHERE je.data_classification = 'live'
");
$tb = $result->fetch_assoc();
$tbDifference = $tb['total_debits'] - $tb['total_credits'];

echo "CURRENT TRIAL BALANCE:" . PHP_EOL;
echo "  Total Debits:  Shs " . number_format($tb['total_debits'], 2) . PHP_EOL;
echo "  Total Credits: Shs " . number_format($tb['total_credits'], 2) . PHP_EOL;
echo "  Difference:    Shs " . number_format($tbDifference, 2) . PHP_EOL . PHP_EOL;

echo "MISSING FROM GL:" . PHP_EOL;
echo "  1. Loans (DR):   Shs " . number_format($loanDifference, 2) . PHP_EOL;
echo "  2. Savings (CR): Shs " . number_format($savingsDifference, 2) . PHP_EOL . PHP_EOL;

// Calculate adjusted balance
$adjustedImbalance = $tbDifference - $loanDifference + $savingsDifference;

echo "IF WE POST MISSING LOANS & SAVINGS:" . PHP_EOL;
echo "  Current imbalance:  Shs " . number_format($tbDifference, 2) . PHP_EOL;
echo "  Add loans (DR):     Shs " . number_format($loanDifference, 2) . PHP_EOL;
echo "  Add savings (CR):   Shs " . number_format(-$savingsDifference, 2) . PHP_EOL;
echo "  Adjusted imbalance: Shs " . number_format($adjustedImbalance, 2) . PHP_EOL . PHP_EOL;

if (abs($adjustedImbalance) < 10000) {
    echo "✅ GREAT NEWS: Posting loans & savings would BALANCE the TB!" . PHP_EOL;
} elseif (abs($adjustedImbalance) < abs($tbDifference) * 0.5) {
    echo "✅ GOOD: This would reduce the imbalance by " . number_format((1 - abs($adjustedImbalance)/abs($tbDifference)) * 100, 1) . "%" . PHP_EOL;
} else {
    echo "⚠️  Posting loans & savings helps, but other issues remain" . PHP_EOL;
}
echo PHP_EOL;

// ═══════════════════════════════════════════════════════════════
// SUMMARY & RECOMMENDATIONS
// ═══════════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL;
echo "SUMMARY & RECOMMENDATIONS" . PHP_EOL;
echo "═══════════════════════════════════════════════════════════════" . PHP_EOL . PHP_EOL;

echo "WHAT WE FOUND:" . PHP_EOL . PHP_EOL;

echo "1. LOANS:" . PHP_EOL;
if ($postingPercentage > 90) {
    echo "   ✅ GOOD: " . number_format($postingPercentage, 1) . "% of loans posting to GL" . PHP_EOL;
} elseif ($postingPercentage > 50) {
    echo "   ⚠️  PARTIAL: Only " . number_format($postingPercentage, 1) . "% of loans posting to GL" . PHP_EOL;
} elseif ($postingPercentage > 0) {
    echo "   ❌ BAD: Only " . number_format($postingPercentage, 1) . "% of loans posting to GL" . PHP_EOL;
} else {
    echo "   ❌ CRITICAL: NO loans posting to GL" . PHP_EOL;
}
echo "   - " . $loans['loans_with_je'] . " loans posted (Shs " . number_format($loans['posted_amount'], 2) . ")" . PHP_EOL;
echo "   - " . $loans['loans_without_je'] . " loans NOT posted (Shs " . number_format($loans['unposted_amount'], 2) . ")" . PHP_EOL;
echo "   - GL shows: Shs " . number_format($glLoansTotal, 2) . PHP_EOL;
echo "   - Should show: Shs " . number_format($loans['total_outstanding'], 2) . PHP_EOL . PHP_EOL;

echo "2. LOAN REPAYMENTS:" . PHP_EOL;
if ($repaymentPostingRate > 90) {
    echo "   ✅ GOOD: " . number_format($repaymentPostingRate, 1) . "% of repayments posting" . PHP_EOL;
} elseif ($repaymentPostingRate > 0) {
    echo "   ⚠️  PARTIAL: Only " . number_format($repaymentPostingRate, 1) . "% posting" . PHP_EOL;
} else {
    echo "   ❌ CRITICAL: NO repayments posting to GL" . PHP_EOL;
}
echo PHP_EOL;

echo "3. SAVINGS:" . PHP_EOL;
if ($savingsPostingRate > 90) {
    echo "   ✅ GOOD: " . number_format($savingsPostingRate, 1) . "% of savings transactions posting" . PHP_EOL;
} elseif ($savingsPostingRate > 0) {
    echo "   ⚠️  PARTIAL: Only " . number_format($savingsPostingRate, 1) . "% posting" . PHP_EOL;
} else {
    echo "   ❌ CRITICAL: NO savings transactions posting to GL" . PHP_EOL;
}
echo "   - GL shows: Shs " . number_format($glSavingsTotal, 2) . PHP_EOL;
echo "   - Should show: Shs " . number_format($savings['total_balance'], 2) . PHP_EOL . PHP_EOL;

echo "WHAT NEEDS TO HAPPEN:" . PHP_EOL . PHP_EOL;

if ($loans['loans_without_je'] > 0) {
    echo "✓ Post " . $loans['loans_without_je'] . " unposted loans to GL (Shs " . number_format($loans['unposted_amount'], 2) . ")" . PHP_EOL;
}

if ($repayments['without_je'] > 0) {
    echo "✓ Post " . $repayments['without_je'] . " unposted repayments to GL" . PHP_EOL;
}

if ($savingsTxns['without_je'] > 0) {
    echo "✓ Post " . $savingsTxns['without_je'] . " unposted savings transactions to GL" . PHP_EOL;
}

echo "✓ Verify automatic posting is working for new transactions" . PHP_EOL;

$mysqli->close();

echo PHP_EOL;
echo "╔════════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║                  INVESTIGATION COMPLETE                        ║" . PHP_EOL;
echo "║              No changes made to database                       ║" . PHP_EOL;
echo "╚════════════════════════════════════════════════════════════════╝" . PHP_EOL;
