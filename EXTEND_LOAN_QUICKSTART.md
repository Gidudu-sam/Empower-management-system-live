# Loan Extension - Quick Start Guide

## 🚀 Installation (5 Minutes)

### Step 1: Run This SQL (2 minutes)
Open phpMyAdmin, select your database, go to SQL tab, paste this:

```sql
ALTER TABLE `loans` 
ADD COLUMN `extension_count` INT DEFAULT 0,
ADD COLUMN `last_extension_date` DATETIME NULL,
ADD COLUMN `last_extension_months` INT NULL,
ADD COLUMN `last_extension_reason` TEXT NULL;

CREATE TABLE IF NOT EXISTS `loan_extensions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `loan_id` INT NOT NULL,
    `extended_by` INT NOT NULL,
    `extension_months` INT NOT NULL,
    `additional_interest_rate` DECIMAL(5,2) NOT NULL,
    `additional_interest_amount` DECIMAL(15,2) NOT NULL,
    `old_period_months` INT NOT NULL,
    `new_period_months` INT NOT NULL,
    `old_total_payable` DECIMAL(15,2) NOT NULL,
    `new_total_payable` DECIMAL(15,2) NOT NULL,
    `reason` TEXT NOT NULL,
    `extended_at` DATETIME NOT NULL,
    INDEX `idx_loan_id` (`loan_id`),
    INDEX `idx_extended_by` (`extended_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Click **GO**. Done! ✅

### Step 2: Test (3 minutes)
1. Log in as **System Admin** or **Treasurer**
2. Go to **Loans** → Open any active loan
3. You'll see **"Extend Loan"** button (blue)
4. Click it → Form opens ✅

---

## 🎯 How to Extend a Loan (1 Minute)

### Your Two Cases:

**Case 1: 1 Month → 2 Months**
1. Open the 1-month loan
2. Click "Extend Loan"
3. Select: `1` additional month
4. Enter: `10%` interest rate (or your rate)
5. Reason: "Member requested extension"
6. Click "Extend Loan" → Done! ✅

**Case 2: 2 Months → 3 Months**
1. Open the 2-month loan
2. Click "Extend Loan"
3. Select: `1` additional month
4. Enter: `10%` interest rate
5. Reason: "Member needs more time"
6. Click "Extend Loan" → Done! ✅

---

## 📊 What It Does

**Before:**
- Loan: 1 month, UGX 1,000,000
- Outstanding: UGX 600,000

**You extend by 1 month at 10%:**

**After:**
- Loan: 2 months
- Additional Interest: UGX 60,000
- New Outstanding: UGX 660,000
- Due Date: +1 month

**That's it!** 🎉

---

## ✅ Quick Checks

**Is it working?**
- [ ] "Extend Loan" button visible? (System Admin/Treasurer only)
- [ ] Form opens when you click?
- [ ] Live preview shows calculations?
- [ ] Can submit successfully?

**If NO to any:**
- Run the SQL again
- Clear browser cache
- Check you're System Admin or Treasurer
- Check loan status is Active or Overdue

---

## 📱 Where to Find It

**Main path:**
```
Loans → Select Loan → Click "Extend Loan" button
```

**Direct URL:**
```
index.php?page=loan-extension-form&loan_id=X
```

---

## 🔑 Key Points

✅ Only System Admin & Treasurer can extend  
✅ Only Active/Overdue loans can be extended  
✅ Interest calculated on outstanding balance  
✅ 1-12 months extension allowed  
✅ Reason required (audit trail)  
✅ Cannot be undone (permanent)  
✅ Multiple extensions allowed  

---

## 🆘 Troubleshooting

| Problem | Solution |
|---------|----------|
| Button not showing | Check role (System Admin/Treasurer) |
| Form shows error | Check loan status (must be Active/Overdue) |
| SQL error | Copy SQL exactly, don't modify |
| Extension fails | Fill all fields, check ranges |

---

## 📞 Examples

### Example 1: Short Loan Extension
```
Before: 1 month, UGX 1M loan, UGX 600K outstanding
Extend: +1 month at 10%
After: 2 months, UGX 60K more interest
```

### Example 2: Longer Loan Extension
```
Before: 2 months, UGX 2M loan, UGX 1.3M outstanding
Extend: +1 month at 15%
After: 3 months, UGX 195K more interest
```

---

## 🎉 You're Done!

1. ✅ Run SQL
2. ✅ Click "Extend Loan"
3. ✅ Fill form
4. ✅ Submit

**That's all there is to it!**

Need more details? Check `LOAN_EXTENSION_GUIDE.md`

---

**Created:** January 2025  
**Time to Install:** 5 minutes  
**Time to Extend:** 1 minute per loan  
**Status:** Ready to use!
