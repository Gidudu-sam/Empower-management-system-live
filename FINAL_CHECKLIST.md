# ✅ Final Upload & Test Checklist

## 📋 Pre-Upload Checklist:

- [ ] Database migration completed (SQL ran in phpMyAdmin)
- [ ] Downloaded backup of `app/controllers/LoanController.php`
- [ ] Downloaded backup of `app/views/loans/form.php`
- [ ] FTP/SFTP connection ready OR cPanel access ready

---

## 📤 Upload Checklist:

### File 1: LoanController.php
- [ ] Navigate to: `app/controllers/`
- [ ] Upload `LoanController.php` (replace existing)
- [ ] Verify file size matches (should be ~100KB)
- [ ] Check permissions: 644 or 755

### File 2: form.php
- [ ] Navigate to: `app/views/loans/`
- [ ] Upload `form.php` (replace existing)
- [ ] Verify file size matches (should be ~110KB)
- [ ] Check permissions: 644 or 755

---

## 🧪 Testing Checklist:

### Test 1: Page Loads
- [ ] Go to: `http://your-domain.com/index.php?page=loan-add`
- [ ] Page loads without errors
- [ ] No JavaScript errors in console (F12)
- [ ] Form displays correctly

### Test 2: Default State (Insurance Checked)
- [ ] Insurance checkbox is CHECKED by default
- [ ] Application Fee field is VISIBLE
- [ ] Application Fee shows: **Shs 20,000**
- [ ] Processing Fee section is HIDDEN
- [ ] Live Summary shows: **"Application Fee: Shs 20,000"**

### Test 3: Toggle to No Insurance
- [ ] Uncheck insurance checkbox
- [ ] Application Fee field DISAPPEARS
- [ ] Processing Fee section APPEARS
- [ ] Processing Fee shows default: **3.00%**
- [ ] Live Summary shows: **"Processing Fee: Shs X,XXX"**
- [ ] Calculated amount updates when loan amount changes

### Test 4: Toggle Back to Insurance
- [ ] Check insurance checkbox again
- [ ] Processing Fee section DISAPPEARS
- [ ] Application Fee field APPEARS again
- [ ] Application Fee shows: **Shs 20,000**
- [ ] Live Summary label changes back to: **"Application Fee"**

### Test 5: Create Loan WITH Insurance
- [ ] Fill in all required fields
- [ ] Keep insurance CHECKED
- [ ] Loan amount: 1,000,000
- [ ] Loan period: 12 months
- [ ] Click "Record Loan"
- [ ] Loan saves successfully
- [ ] Navigate to loan view page
- [ ] Verify Application Fee shows 20,000
- [ ] Check notification: "Application fee pending"

### Test 6: Verify in Database
```sql
SELECT loan_number, insurance_applicable, application_fee, 
       processing_fee, processing_fee_pct
FROM loans 
WHERE id = [LAST_INSERTED_ID];
```
- [ ] `insurance_applicable` = 1
- [ ] `application_fee` = 20000.00
- [ ] `processing_fee` = 0.00
- [ ] `processing_fee_pct` = 0.00

### Test 7: Create Loan WITHOUT Insurance
- [ ] Go back to loan add form
- [ ] UNCHECK insurance
- [ ] Processing fee should show 3%
- [ ] Loan amount: 1,000,000
- [ ] Loan period: 12 months
- [ ] Expected processing fee: 30,000 (3% of 1M)
- [ ] Click "Record Loan"
- [ ] Loan saves successfully
- [ ] Check notification: "Processing fee pending (3%)"

### Test 8: Verify in Database
```sql
SELECT loan_number, insurance_applicable, application_fee, 
       processing_fee, processing_fee_pct
FROM loans 
WHERE id = [LAST_INSERTED_ID];
```
- [ ] `insurance_applicable` = 0
- [ ] `application_fee` = 0.00
- [ ] `processing_fee` = 30000.00
- [ ] `processing_fee_pct` = 3.00

### Test 9: Test 0% Processing Fee (Executive Loan)
- [ ] Create new loan
- [ ] UNCHECK insurance
- [ ] Change processing fee % to: **0**
- [ ] Calculated fee shows: **Shs 0.00**
- [ ] Submit loan
- [ ] Verify no fee charged

### Test 10: Test Custom Processing Fee
- [ ] Create new loan
- [ ] UNCHECK insurance
- [ ] Change processing fee % to: **5**
- [ ] Loan amount: 1,000,000
- [ ] Calculated fee shows: **Shs 50,000**
- [ ] Submit loan
- [ ] Verify fee charged correctly

### Test 11: Edit Existing Loan
- [ ] Edit a loan that HAS insurance
- [ ] Should show Application Fee (20,000)
- [ ] Processing Fee section hidden
- [ ] Edit a loan that DOESN'T have insurance
- [ ] Should show Processing Fee percentage
- [ ] Application Fee section hidden

---

## 🔍 Visual Verification:

### What Success Looks Like:

#### ✅ WITH Insurance:
```
☑ Insurance Applicable (4%)

┌───────────────────────────┐
│ Application Fee            │
│ Shs 20,000                │ ← Green text
│ ✓ Fixed fee for insured   │
└───────────────────────────┘

Live Summary:
  Application Fee: Shs 20,000
```

#### ✅ WITHOUT Insurance:
```
☐ Insurance Applicable (4%)

┌───────────────────────────┐
│ Processing Fee %           │
│ [ 3.00 ] %                │
│ Calculated Fee: Shs 30,000│
└───────────────────────────┘

Live Summary:
  Processing Fee: Shs 30,000
```

---

## ⚠️ Common Issues & Solutions:

### Issue 1: "Call to undefined function toggleFeeType()"
**Cause:** JavaScript not loaded properly  
**Fix:** Clear browser cache, hard refresh (Ctrl+Shift+F5)

### Issue 2: Both fee fields showing at once
**Cause:** JavaScript initialization failed  
**Fix:** Check browser console for errors, verify form.php uploaded correctly

### Issue 3: Fee not saving to database
**Cause:** LoanController.php not updated  
**Fix:** Re-upload LoanController.php, check line numbers match

### Issue 4: "Column 'application_fee' doesn't exist"
**Cause:** SQL migration not run  
**Fix:** Run `add_application_fee.sql` in phpMyAdmin

### Issue 5: Notification not sent
**Cause:** NotificationModel issue  
**Fix:** Check notification logs, verify user roles exist

---

## 📊 Database Health Check:

Run these queries to verify everything is correct:

### 1. Check column exists:
```sql
SHOW COLUMNS FROM loans LIKE 'application%';
```
**Expected:** 2 rows (application_fee, application_fee_manual)

### 2. Check data integrity:
```sql
SELECT 
    COUNT(*) as total_loans,
    SUM(CASE WHEN insurance_applicable = 1 AND application_fee > 0 THEN 1 ELSE 0 END) as correct_app_fee,
    SUM(CASE WHEN insurance_applicable = 0 AND processing_fee > 0 THEN 1 ELSE 0 END) as correct_proc_fee,
    SUM(CASE WHEN insurance_applicable = 1 AND application_fee = 0 THEN 1 ELSE 0 END) as missing_app_fee,
    SUM(CASE WHEN insurance_applicable = 0 AND application_fee > 0 THEN 1 ELSE 0 END) as wrong_app_fee
FROM loans;
```
**Expected:** `missing_app_fee` and `wrong_app_fee` should be 0

### 3. Verify migration worked:
```sql
SELECT loan_number, insurance_applicable, application_fee, processing_fee, created_at
FROM loans
ORDER BY id DESC
LIMIT 5;
```

---

## 🎯 Success Criteria:

✅ **Upload Complete** when:
- Both files uploaded successfully
- No file permission errors
- File sizes match

✅ **Frontend Complete** when:
- Form loads without errors
- Toggle works smoothly
- Only one fee field visible at a time
- Calculations update in real-time

✅ **Backend Complete** when:
- Loans save successfully
- Correct fee type stored in database
- Notifications sent appropriately
- No database errors

✅ **Testing Complete** when:
- All 11 tests pass
- Database queries show correct data
- No JavaScript errors in console

---

## 📞 Support:

If you encounter issues:
1. Check this checklist first
2. Review error messages in browser console (F12)
3. Check PHP error logs on server
4. Restore from backup if needed
5. Re-upload files

---

## ✨ You're Done When:

- [ ] All upload steps complete
- [ ] All tests pass
- [ ] Database verification passes
- [ ] No errors in console
- [ ] Loans saving with correct fees

---

**🎉 Congratulations! The Application Fee vs Processing Fee feature is live!**
