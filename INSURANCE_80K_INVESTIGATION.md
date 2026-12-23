# Insurance Fund 80,000 Investigation Guide

## Overview
You reported a discrepancy where the Insurance Fund Balance shows **Shs 860,000** but the pending distribution loans only total **Shs 780,000**, creating an **80,000 difference**.

## Investigation Tool Created

A comprehensive web-based investigation tool has been created to help you trace where the 80,000 comes from.

### How to Access

1. **Navigate to the Insurance Distribution page** in your live environment
2. When the yellow warning box appears showing the difference, click the **"Investigate"** button
3. Or directly access: `https://your-domain.com/investigate_insurance_web.php`

### What the Tool Shows

The investigation tool provides 8 detailed sections:

#### 1. **Summary Cards**
Quick overview showing:
- GL Fund Balance (from journal entries)
- Pending Distribution (undistributed loans)
- Already Distributed (processed loans)
- The Difference

#### 2. **GL Account Breakdown**
Shows the Insurance Fund account (2070):
- Total Credits (money coming IN to the fund)
- Total Debits (money going OUT of the fund)
- Net Balance

#### 3. **Loan Insurance Summary**
Complete picture of all loans:
- Total loans with insurance
- Total insurance collected
- Split between distributed and undistributed

#### 4. **Reconciliation Analysis**
Mathematical reconciliation:
```
GL Balance:               Shs 860,000
Expected Balance:         (Total collected - Distributed)
Discrepancy:              The difference to investigate
```

#### 5. **Transaction Type Breakdown**
Groups all Insurance Fund transactions by:
- Source Module (e.g., 'loan', 'insurance', 'manual')
- Transaction Type (e.g., 'disbursement', 'distribution')
- Shows totals for each type

#### 6. **All Transactions Detail**
Complete transaction history showing:
- Entry numbers
- Dates
- Descriptions
- Debits and Credits
- Source modules

#### 7. **Recent Loans with Insurance**
Last 20 loans showing:
- Loan details
- Insurance amounts
- Distribution status

## Common Causes of Discrepancies

The 80,000 difference typically comes from:

### 1. **Already Distributed Loans**
If some loans were distributed earlier, their insurance was:
- **Debited from Insurance Fund (2070)** - reduces the balance
- **Credited to Premium Payable (2075)** and Commission Income (4170)

**Expected Result**: GL balance should be LESS than total collected
**Check**: Look for entries with `source_reference_type = 'distribution'`

### 2. **Opening Balance Adjustments**
When the system was first set up:
- Manual journal entry to record existing insurance fund balance
- Shows as a credit to Insurance Fund

**Expected Result**: GL balance would be MORE than loan totals
**Check**: Look for early entries with `source_module = NULL` or manual entries

### 3. **Manual Corrections**
Admin or accountant might have:
- Corrected an error
- Adjusted for external factors
- Reversed an incorrect entry

**Expected Result**: Can increase or decrease balance
**Check**: Look for entries not linked to loans

### 4. **Data Migration**
If data was imported from an old system:
- Bulk entries might not match individual loan records
- Rounding differences

**Expected Result**: Usually small differences
**Check**: Look at oldest entries

### 5. **Missing Loan Records**
Rare, but possible:
- Loan was disbursed with insurance
- Loan record was deleted or not properly saved
- Journal entry exists but loan doesn't

**Expected Result**: GL balance > loan totals
**Check**: Compare transaction count vs loan count

## Investigation Steps

### Step 1: Run the Investigation Tool
Access `investigate_insurance_web.php` and review all sections

### Step 2: Check Transaction Types
Look at the "Transaction Type Breakdown" section:
- **Credits to Insurance Fund**: Should match disbursements (4% of loan amounts)
- **Debits from Insurance Fund**: Should match distributions
- Calculate: Credits - Debits = Current Balance

### Step 3: Review All Transactions
In the "All Transactions Detail" section:
- Look for any entry that seems unusual
- Check for manual entries (no source_module)
- Look at entry descriptions for clues

### Step 4: Match Loans to Journal Entries
Compare:
- Total insurance from ALL loans (distributed + undistributed)
- Total credits to Insurance Fund account
- These should match (or be very close)

### Step 5: Calculate Expected Balance
```
Expected Balance = Total Collected - Total Distributed
Actual Balance = GL Account Balance
Difference = Actual - Expected
```

If the difference = 80,000, trace where this amount appears

## Detailed Analysis Questions

Use the investigation tool to answer these:

1. **How many transactions are in the Insurance Fund account?**
   - If zero: Insurance was never properly recorded in GL
   - If matches loan count: Good, entries are being created
   
2. **What is the breakdown by transaction type?**
   - 'disbursement' credits should equal total insurance collected
   - 'distribution' debits should equal total distributed
   
3. **Are there any manual entries?**
   - Look for entries where `source_module` is NULL or not 'loan'
   - These are your likely culprits
   
4. **Does (Total Credits - Total Debits) = GL Balance?**
   - Should always be true
   - If not, database integrity issue
   
5. **Does Total Insurance Collected = Total Credits?**
   - Should match if all disbursements created journal entries
   - If not, some loans didn't create entries

## Example Investigation

Here's what you might find:

```
GL Balance: 860,000

Transaction Breakdown:
- Loan disbursements:  780,000 CR (matches 7 pending loans)
- Opening balance:      80,000 CR (manual entry from system setup)
- Distributions:             0 DR (nothing distributed yet)
-------------------------
Net Balance:           860,000

Conclusion: The 80,000 is an opening balance entry
```

OR:

```
GL Balance: 860,000

Transaction Breakdown:
- Loan disbursements:  940,000 CR (10 total loans)
- Distributions:        80,000 DR (3 loans already distributed)
-------------------------
Net Balance:           860,000

Undistributed loans:   780,000 (7 pending)
Distributed loans:      80,000 (3 processed)

Conclusion: The 80,000 represents already-distributed insurance
```

## SQL Queries for Manual Investigation

If you need to dig deeper, run these queries directly:

### 1. Find the 80,000 amount
```sql
SELECT * FROM journal_lines
WHERE account_id = 22
  AND (debit = 80000 OR credit = 80000);
```

### 2. Check for opening balance
```sql
SELECT je.*, jl.*
FROM journal_entries je
JOIN journal_lines jl ON jl.journal_entry_id = je.id
WHERE jl.account_id = 22
  AND je.source_module IS NULL
ORDER BY je.entry_date ASC;
```

### 3. Sum all credits and debits
```sql
SELECT 
    SUM(credit) as total_credits,
    SUM(debit) as total_debits,
    SUM(credit) - SUM(debit) as balance
FROM journal_lines
WHERE account_id = 22;
```

### 4. Find distributed loans
```sql
SELECT 
    loan_number,
    insurance_amount,
    insurance_distributed_date
FROM loans
WHERE insurance_distributed = 1;
```

## Resolution

Once you identify the source:

### If it's legitimate (opening balance, distributed loans):
✅ No action needed - the system is working correctly
✅ The warning box explains the difference to users
✅ Document it for future reference

### If it's an error:
1. Create a reversing journal entry
2. Correct the loan records
3. Re-run the investigation to verify

### If you can't find it:
1. Contact support with the investigation tool screenshots
2. Provide the transaction list from the tool
3. Consider an audit of the GL account

## Files Created

1. **investigate_insurance_web.php** - Web-based investigation tool (browser access)
2. **investigate_insurance_fund.php** - CLI version (command line)
3. **verify_insurance_totals.php** - Quick verification script
4. This documentation file

## Next Steps

1. ✅ Access the investigation tool in your live environment
2. ✅ Review all 8 sections of the report
3. ✅ Identify where the 80,000 appears in the transaction list
4. ✅ Determine if it's legitimate or an error
5. ✅ Document your findings
6. ✅ Take corrective action if needed

---

**Need Help?**
If the investigation tool doesn't load or shows no data, check:
- Database connection is working
- You're logged in as Admin or Treasurer
- You're accessing the correct environment (production, not local dev)
