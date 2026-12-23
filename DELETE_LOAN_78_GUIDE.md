# How to Delete Loan 78 (LNS-000078)

**Loan Details:**
- **Loan Number:** LNS-000078
- **Member:** SSESANGA PAUL (EMP0072)
- **Phone:** 0759912984
- **Amount:** UGX 2,000,000
- **Outstanding:** UGX 750,000
- **Amount Paid:** UGX 1,550,000
- **Status:** Active

---

## 🎯 RECOMMENDED: Use the UI (Easiest Method)

### Step 1: Log in as System Admin or Treasurer
Only these roles can delete loans.

### Step 2: Navigate to the Loan
- Go to **Loans** menu
- Find **LNS-000078** or use direct link:
  ```
  http://localhost/empower%20management-sys.live/index.php?page=loan-view&id=78
  ```

### Step 3: Try to Delete
- Click the red **Delete** button
- If you get an error about repayments, continue to Step 4

### Step 4: Use Admin Tool to Remove Blockers
- Go to: http://localhost/empower%20management-sys.live/admin_loan_deletion.php
- Login: `admin123`
- Enter: `LNS-000078`
- Click **Delete All Repayments**
- Then click **DELETE LOAN PERMANENTLY**

✅ **Done!** The loan and all related records are deleted, and journal entry is auto-reversed.

---

## 🔧 ALTERNATIVE: Use SQL (Advanced)

### Method A: Quick SQL Delete (3 Commands)

Run these in phpMyAdmin SQL tab **one at a time**:

```sql
-- 1. Delete repayments
DELETE FROM loan_repayments WHERE loan_id = 78;

-- 2. Delete installments
DELETE FROM loan_installments WHERE loan_id = 78;

-- 3. Delete the loan
DELETE FROM loans WHERE id = 78;
```

**⚠️ Note:** This does NOT reverse the journal entry automatically!

### Method B: Use the Detailed SQL Script

1. Open `delete_loan_78.sql` in a text editor
2. Copy sections one at a time into phpMyAdmin
3. Follow the step-by-step instructions in the script
4. Uncomment the DELETE commands when ready

---

## ✅ Verification After Deletion

Run this in phpMyAdmin to confirm:

```sql
-- Should return 0 for all three
SELECT 
    (SELECT COUNT(*) FROM loans WHERE id = 78) as loan_exists,
    (SELECT COUNT(*) FROM loan_repayments WHERE loan_id = 78) as repayments_exist,
    (SELECT COUNT(*) FROM loan_installments WHERE loan_id = 78) as installments_exist;
```

**Expected Result:** All three columns should be **0** (zero)

---

## 🔍 Check Current Status

Before deleting, check what exists:

```sql
SELECT 
    (SELECT COUNT(*) FROM loan_repayments WHERE loan_id = 78) as total_repayments,
    (SELECT COUNT(*) FROM loan_installments WHERE loan_id = 78) as total_installments,
    (SELECT journal_entry_id FROM loans WHERE id = 78) as journal_entry_id,
    (SELECT is_reversed FROM journal_entries WHERE id = (SELECT journal_entry_id FROM loans WHERE id = 78)) as journal_reversed;
```

This shows:
- How many repayments need to be deleted
- How many installments will be deleted
- If there's a journal entry
- If the journal is already reversed

---

## 📋 What Gets Deleted

When you delete Loan 78:

✅ **Deleted:**
- Loan record (loans table)
- All repayments (~UGX 1,550,000 paid)
- All installments (payment schedule)

⚠️ **NOT Deleted (if using SQL):**
- Journal entry (needs manual reversal)

✅ **Deleted (if using UI):**
- Journal entry automatically reversed

---

## ⚠️ Important Notes

1. **This is permanent** - Cannot be undone
2. **Member data is safe** - Only the loan is deleted, not the member
3. **Outstanding balance will be lost** - UGX 750,000 owed by member
4. **Payment history will be lost** - UGX 1,550,000 already paid
5. **Use UI method** - It's safer and auto-reverses journal

---

## 🚨 Troubleshooting

### "Only System Administrators and Treasurers can delete loans"
- Log in with correct role
- Check your user role in database

### "Loan has X repayment(s) recorded and cannot be deleted"
- Use the admin tool or SQL to delete repayments first
- Then try delete button again

### "Delete button doesn't appear"
- Make sure you're logged in as System Admin or Treasurer
- Clear browser cache
- Check if loan has journal_entry_id set

### Journal Entry Left Behind
- Go to: **Journal Entries** menu
- Find entry with description containing "LNS-000078"
- Click **Reverse** button
- Enter reason: "Loan deleted"

---

## 📞 Quick Links

- **Check Loan:** http://localhost/empower%20management-sys.live/index.php?page=loan-view&id=78
- **Admin Tool:** http://localhost/empower%20management-sys.live/admin_loan_deletion.php
- **Check Script:** http://localhost/empower%20management-sys.live/check_loan_78.php

---

## 🎓 Summary

**Easiest way:**
1. Admin tool → Delete repayments → Delete loan

**Proper way (UI):**
1. Delete repayments via SQL or admin tool
2. Use delete button in loan view (auto-reverses journal)

**Advanced way (SQL):**
1. Run delete_loan_78.sql step by step
2. Manually reverse journal entry via UI

**Recommended:** Use the admin tool - it's visual, safe, and foolproof!

---

**Created:** January 2025  
**Purpose:** Guide for deleting Loan 78 (LNS-000078) from Empower SACCO system
