# Loan Deletion - Permission Update

## Changes Made

### ✅ Updated Delete Permissions

**Who can now delete loans:**
- System Administrator (`system_admin`)
- Treasurer (`treasurer`)

**Previously:** Only `admin` role could delete loans

---

## Files Modified

### 1. `app/controllers/LoanController.php` (Line 437-445)
**Before:**
```php
if (Session::get('user_role') !== 'admin') {
    Session::flash('error', 'Only administrators can delete loans.');
    $this->redirect(APP_URL . '/index.php?page=loans');
    return;
}
```

**After:**
```php
if (!Session::hasRole(['system_admin', 'treasurer'])) {
    Session::flash('error', 'Only System Administrators and Treasurers can delete loans.');
    $this->redirect(APP_URL . '/index.php?page=loans');
    return;
}
```

### 2. `app/views/loans/view.php` (Line 32)
**Before:**
```php
$canDeleteLoan = Session::hasRole(['admin']) && !$isPostedLoan;
```

**After:**
```php
$canDeleteLoan = Session::hasRole(['system_admin', 'treasurer']) && !$isPostedLoan;
```

---

## How to Delete a Loan

### Step 1: Check for Repayments
When you try to delete a loan that has repayments, you'll see this error:
```
Loan LNS-XXXXXX has X repayment(s) recorded and cannot be deleted.
Delete the repayments first, or use Controlled Corrections to reverse the loan.
```

### Step 2: Delete Repayments First
You **MUST** delete all repayments before deleting the loan.

**Option A: Use the Admin Tool** (Recommended)
1. Access: `http://localhost/empower%20management-sys.live/admin_loan_deletion.php`
2. Login with password: `admin123`
3. Enter loan number
4. Click "Delete All Repayments"
5. Then click "DELETE LOAN PERMANENTLY"

**Option B: Manual SQL** (In phpMyAdmin)
```sql
-- Check repayments
SELECT * FROM loan_repayments WHERE loan_id = (SELECT id FROM loans WHERE loan_number = 'LNS-XXXXXX');

-- Delete repayments
DELETE FROM loan_repayments WHERE loan_id = (SELECT id FROM loans WHERE loan_number = 'LNS-XXXXXX');
```

### Step 3: Delete the Loan via UI
1. Log in as **System Admin** or **Treasurer**
2. Navigate to the loan detail page
3. Click the red **Delete** button
4. Confirm in the modal

The system will automatically:
- Reverse the journal entry (if one exists)
- Delete all installments
- Delete the loan record

---

## Safety Rules

✅ **System Admin and Treasurer only** - Other roles cannot delete  
✅ **Cannot delete loans with repayments** - Must delete repayments first  
✅ **POST + CSRF protection** - Cannot delete via URL manipulation  
✅ **Auto journal reversal** - Keeps GL balanced  
✅ **Transaction safety** - All-or-nothing deletion  

---

## Why "Reversed" Loans Still Appear

**Journal Entry Reversal** ≠ **Loan Deletion**

- **Reversing** a journal entry = balances the books (accounting)
- **Deleting** a loan = removes the record (data cleanup)

If you only reversed the journal entry:
- The loan is still in the database
- It's still visible in the loan list
- This is correct for audit trails

If you want to remove it completely:
- Use the **Delete** button (not the reverse button)

---

## Troubleshooting

### "Only System Administrators and Treasurers can delete loans"
- You must be logged in as `system_admin` or `treasurer` role
- Check your role in the system

### "Loan has X repayment(s) recorded and cannot be deleted"
- Delete the repayments first (see Step 2 above)
- Use the admin tool for easy deletion

### Delete button not visible
- Check if loan has a journal entry (`journal_entry_id` set)
- Loans linked to journal entries show the delete button only to system_admin/treasurer
- Make sure you're logged in with the correct role

---

**Updated:** January 2025  
**Changes:** Extended delete permissions from `admin` only to `system_admin` + `treasurer`  
**Matches:** Journal Entry reversal permissions (system_admin + treasurer only)
