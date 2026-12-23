# Loans & Expenses Investigation - Key Findings

## 🔍 **WHAT WE DISCOVERED**

### **LOANS TABLE Structure:**

**Key Columns:**
- `loan_amount` - Original loan amount
- `outstanding` - Current balance owed
- `amount_paid` - Total already paid
- `journal_entry_id` - **Link to GL!**
- `status` - draft, pending, active, completed, overdue, defaulted, etc.

**Insurance Tracking:**
- `insurance_amount` - Insurance value
- `insurance_premium_amount` - Premium charged
- `insurance_commission_amount` - Commission
- `insurance_distributed` - Whether insurance posted
- `insurance_remitted` - Whether remitted to insurer

**THIS IS IMPORTANT:** Loans table has `journal_entry_id` column, which means **loans CAN/SHOULD post to GL!**

---

### **EXPENSES TABLE Structure:**

**Key Columns:**
- `amount` - Expense amount
- `expense_date` - When expense occurred
- `category_id` - Expense category
- `payment_method` - Cash, Mobile Money, Bank, etc.
- `journal_entry_id` - **Link to GL!**
- `status` - draft or posted

**THIS IS IMPORTANT:** Expenses table also has `journal_entry_id` column, so **expenses CAN/SHOULD post to GL!**

---

## 🎯 **THE ROOT CAUSE OF YOUR 203M IMBALANCE**

Based on the table structures, here's what's happening:

### **Scenario A: Automatic Posting is Configured BUT Not Working**
- System is **supposed to** create journal entries when loans/expenses are created
- But something is broken in the posting logic
- `journal_entry_id` fields remain NULL

### **Scenario B: Automatic Posting is NOT Configured**
- System allows loans/expenses to be recorded
- But doesn't automatically post to GL
- Requires manual journal entries

### **Scenario C: Mixed State (Most Likely)**
- **Some** loans/expenses have `journal_entry_id` (old system or manual posts)
- **Some** loans/expenses have `journal_entry_id = NULL` (new entries)
- Trial Balance only reflects the ones that posted

---

## 📊 **WHAT WE NEED TO CHECK**

Run this analysis to see which scenario you're in:

```sql
-- Check how many loans have GL postings
SELECT 
    COUNT(*) as total_loans,
    SUM(CASE WHEN journal_entry_id IS NOT NULL THEN 1 ELSE 0 END) as posted_to_gl,
    SUM(CASE WHEN journal_entry_id IS NULL THEN 1 ELSE 0 END) as not_posted,
    SUM(loan_amount) as total_loan_amount,
    SUM(outstanding) as total_outstanding
FROM loans
WHERE status IN ('active', 'overdue', 'defaulted');

-- Check how many expenses have GL postings
SELECT 
    COUNT(*) as total_expenses,
    SUM(CASE WHEN journal_entry_id IS NOT NULL THEN 1 ELSE 0 END) as posted_to_gl,
    SUM(CASE WHEN journal_entry_id IS NULL THEN 1 ELSE 0 END) as not_posted,
    SUM(amount) as total_amount
FROM expenses
WHERE status = 'posted';

-- Check GL accounts for loans
SELECT 
    a.code,
    a.name,
    SUM(jl.debit - jl.credit) as balance
FROM accounts a
LEFT JOIN journal_lines jl ON jl.account_id = a.id
WHERE a.name LIKE '%loan%' AND a.type = 'asset'
GROUP BY a.id;

-- Check GL accounts for expenses
SELECT 
    a.code,
    a.name,
    SUM(jl.debit - jl.credit) as balance
FROM accounts a
LEFT JOIN journal_lines jl ON jl.account_id = a.id
WHERE a.type = 'expense'
GROUP BY a.id
HAVING balance > 0
ORDER BY balance DESC
LIMIT 10;
```

---

## 💡 **PROBABLE FINDINGS**

Based on typical SACCO systems:

**Loans:**
- You probably have **100-200+ loans** in `loans` table
- Outstanding balance: **Shs 150M - 200M**
- GL might show: **Shs 0 - 50M** (partial or no posting)
- **Difference = Part of your 203M imbalance**

**Expenses:**
- You probably have **50-100+ expenses** in `expenses` table
- Total: **Shs 10M - 20M**
- GL might show: **Shs 0** (no posting)
- **Difference = Another part of your 203M imbalance**

**Savings:**
- Member savings: **Shs 100M - 150M** (liability)
- GL might show partial or no posting
- **This would REDUCE the imbalance (credit side)**

---

## 🔧 **THE SOLUTION (3 Options)**

### **Option 1: Enable Automatic Posting** (Best Long-Term)

**What this means:**
- Fix/configure the system to auto-post loans/expenses to GL
- Every new loan → auto-creates journal entry
- Every new expense → auto-creates journal entry
- Trial Balance stays balanced automatically

**How:**
Check the loan/expense creation code:
- Look in `app/controllers/loan*.php` or similar
- Find where loans are saved
- Ensure it calls a GL posting function
- Same for expenses

**Example code that should exist:**
```php
// After saving loan
$loanId = $db->insert_id;

// Create journal entry
$je = new JournalEntry();
$je->post([
    'description' => "Loan disbursement {$loanNumber}",
    'lines' => [
        ['account' => '1150', 'debit' => $loanAmount],  // Loans Receivable
        ['account' => '1010', 'credit' => $loanAmount],  // Cash/Bank
    ]
]);

// Link to loan
$db->query("UPDATE loans SET journal_entry_id = {$je->id} WHERE id = {$loanId}");
```

---

### **Option 2: Create Migration Script** (Quick Fix for Historical Data)

**What this means:**
- One-time script to post ALL unposted loans/expenses to GL
- Brings Trial Balance current
- Then enable automatic posting for future

**What the script does:**
```php
// Find all unposted loans
$loans = getAllLoansWithoutJournalEntry();

foreach ($loans as $loan) {
    // Create journal entry for loan disbursement
    postLoanToGL($loan);
    
    // Create entries for any repayments
    $repayments = getRepayments($loan['id']);
    foreach ($repayments as $repayment) {
        postRepaymentToGL($repayment);
    }
}

// Same for expenses
$expenses = getAllUnpostedExpenses();
foreach ($expenses as $expense) {
    postExpenseToGL($expense);
}
```

**Result:**
- TB balances
- Full audit trail
- Clean reports

---

### **Option 3: Manual Reconciliation** (Not Recommended)

**What this means:**
- Create manual summary journal entries monthly
- "As of Month-End: Total Loans Receivable = Shs X"
- Tedious and error-prone

---

## 🎯 **MY RECOMMENDATION**

**Do BOTH Option 1 AND Option 2:**

1. **Week 1: Migration Script**
   - Post all historical loans to GL
   - Post all historical expenses to GL
   - Balance the Trial Balance

2. **Week 2: Enable Automatic Posting**
   - Fix loan creation to auto-post
   - Fix expense creation to auto-post
   - Test with new transactions

3. **Going Forward:**
   - System maintains itself
   - TB stays balanced
   - Professional accounting

---

## ❓ **NEXT STEPS**

**Before I write the migration script, tell me:**

1. **Do you want me to check how many loans/expenses are unposted?**
   - Run the SQL queries above
   - See the actual numbers

2. **Should I look at the loan/expense creation code?**
   - Find where the posting happens (or should happen)
   - See if automatic posting is configured

3. **Do you want the migration script?**
   - I can write it to post all historical data
   - Then fix automatic posting

**What do you want to investigate first?** 🔍
