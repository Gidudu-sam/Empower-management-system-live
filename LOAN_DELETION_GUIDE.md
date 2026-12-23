# Loan Deletion Guide

## Understanding the Issue

Your system has **TWO different operations** related to loans:

### 1. **Reversing a Journal Entry** (Accounting Only)
When you "reverse" a loan through the accounting system:
- It creates an offsetting journal entry to balance the books
- **DOES NOT delete the loan record**
- The loan still appears in the system as historical evidence
- This is the proper accounting approach for maintaining audit trails

### 2. **Deleting a Loan** (Complete Removal)
When you **delete** a loan:
- Physically removes the loan record from the database
- Automatically reverses the journal entry first (if one exists)
- Also deletes all installment schedules
- **Admin-only permission required**

## Why Your Loan Won't Delete

Based on the code in `LoanModel::delete()`, a loan **CANNOT be deleted** if it has any repayments recorded. 

The system gives this error:
```
"Loan {loan_number} has {X} repayment(s) recorded and cannot be deleted.
Delete the repayments first, or use Controlled Corrections to reverse the loan."
```

## How to Delete a Loan (Step-by-Step)

### Step 1: Check if Loan Has Repayments

Go to phpMyAdmin and run:
```sql
SELECT COUNT(*) as repayment_count
FROM loan_repayments 
WHERE loan_id = (SELECT id FROM loans WHERE loan_number = 'LNS-XXXXXX');
```

Replace `LNS-XXXXXX` with your actual loan number.

### Step 2: Delete Repayments First (If Any)

⚠️ **WARNING**: This removes payment history. Make sure this is intentional!

```sql
-- First, check what repayments exist
SELECT * FROM loan_repayments 
WHERE loan_id = (SELECT id FROM loans WHERE loan_number = 'LNS-XXXXXX');

-- If you're sure, delete them
DELETE FROM loan_repayments 
WHERE loan_id = (SELECT id FROM loans WHERE loan_number = 'LNS-XXXXXX');
```

### Step 3: Use the Delete Button in UI

1. Log in as **Admin** (only Admin can delete loans)
2. Navigate to the loan detail page
3. Click the **Delete** button (red button with trash icon)
4. Confirm the deletion in the modal

The system will:
- Automatically reverse the journal entry (if one exists)
- Delete all loan installments
- Delete the loan record

## Alternative: SQL Deletion (If UI Doesn't Work)

If the UI delete button doesn't work, you can manually delete via SQL:

```sql
-- Step 1: Delete repayments
DELETE FROM loan_repayments 
WHERE loan_id = (SELECT id FROM loans WHERE loan_number = 'LNS-XXXXXX');

-- Step 2: Delete installments
DELETE FROM loan_installments 
WHERE loan_id = (SELECT id FROM loans WHERE loan_number = 'LNS-XXXXXX');

-- Step 3: Get the journal entry ID (if you want to reverse it manually)
SELECT journal_entry_id FROM loans WHERE loan_number = 'LNS-XXXXXX';

-- Step 4: Delete the loan
DELETE FROM loans WHERE loan_number = 'LNS-XXXXXX';

-- Step 5: (Optional) Reverse the journal entry if one existed
-- Use the Journal Entry Reversal feature in the UI for proper audit trail
```

## Safety Rules Built Into the System

The system protects you from accidental data loss:

1. **Repayment Protection**: Cannot delete a loan with repayments (must delete repayments first)
2. **Admin-Only**: Only Admin role can delete loans
3. **POST + CSRF**: Requires secure form submission (can't delete via URL link)
4. **Auto Journal Reversal**: Automatically reverses GL entries to keep books balanced
5. **Transaction Safety**: All-or-nothing deletion (if anything fails, nothing is deleted)

## Why "Reversed" Loans Still Appear

If you reversed a journal entry through the accounting system:
- That only balances the GL accounts
- It doesn't hide or delete the loan record
- This is correct accounting practice
- To remove the loan from view, you need to actually **delete** it (see steps above)

## Best Practice Recommendations

### Option A: Keep Reversed Loans Visible (Recommended for Audit)
- Don't delete the loan
- Leave it visible with "reversed" status
- Maintains complete audit trail
- Matches proper accounting standards

### Option B: Delete Completely (For Data Cleanup)
- Follow the deletion steps above
- Use when loan was entered in error
- Not recommended if any payments were made
- Loses historical record

## Quick Reference SQL

```sql
-- Check if loan can be deleted
SELECT 
    l.loan_number,
    l.loan_amount,
    l.status,
    l.journal_entry_id,
    COUNT(lr.id) as repayment_count,
    COUNT(li.id) as installment_count
FROM loans l
LEFT JOIN loan_repayments lr ON lr.loan_id = l.id
LEFT JOIN loan_installments li ON li.loan_id = l.id
WHERE l.loan_number = 'LNS-XXXXXX'
GROUP BY l.id;

-- If repayment_count = 0, you can delete via UI
-- If repayment_count > 0, delete repayments first
```

---

**Created**: January 2025  
**Last Updated**: January 2025  
**Purpose**: Guide for deleting loans from Empower Investment Club SACCO system
