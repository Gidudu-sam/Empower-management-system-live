# Loan Extension Feature - User Guide

## Overview

The Loan Extension feature allows **System Administrators** and **Treasurers** to extend loan periods for members who request more time to repay. This adds additional months to the loan and calculates additional interest on the outstanding balance.

---

## 🎯 Use Cases

### Example 1: 1 Month Loan Extended to 2 Months
**Scenario:** Member took a 1-month loan, paid some amount, then requested 1 more month.

**Before Extension:**
- Loan Amount: UGX 1,000,000
- Period: 1 month
- Interest Rate: 10%
- Total Payable: UGX 1,100,000
- Amount Paid: UGX 500,000
- Outstanding: UGX 600,000

**Extension:**
- Additional Months: 1 month
- Additional Interest Rate: 10%
- Additional Interest: UGX 60,000 (10% of UGX 600,000)

**After Extension:**
- New Period: 2 months
- New Total Payable: UGX 1,160,000
- New Outstanding: UGX 660,000
- Due Date: Extended by 1 month

### Example 2: 2 Month Loan Extended to 3 Months
**Scenario:** Member took a 2-month loan, then requested 1 more month.

**Before Extension:**
- Loan Amount: UGX 2,000,000
- Period: 2 months  
- Interest Rate: 15%
- Total Payable: UGX 2,300,000
- Amount Paid: UGX 1,000,000
- Outstanding: UGX 1,300,000

**Extension:**
- Additional Months: 1 month
- Additional Interest Rate: 15%
- Additional Interest: UGX 195,000 (15% of UGX 1,300,000)

**After Extension:**
- New Period: 3 months
- New Total Payable: UGX 2,495,000
- New Outstanding: UGX 1,495,000
- Due Date: Extended by 1 month

---

## 🚀 How to Extend a Loan

### Step 1: Navigate to the Loan
1. Log in as **System Admin** or **Treasurer**
2. Go to **Loans** menu
3. Find and click on the loan you want to extend
4. You'll see the loan details page

### Step 2: Click "Extend Loan" Button
- Look for the blue **"Extend Loan"** button (appears only for active/overdue loans)
- Click it to open the extension form

### Step 3: Fill Extension Form
1. **Additional Months** - Select how many months to add (1-12)
2. **Additional Interest Rate** - Enter interest rate to apply on outstanding balance (0-50%)
3. **Extension Reason** - Provide a clear reason (required for audit trail)

### Step 4: Review Calculation Preview
The form automatically calculates and shows:
- New loan period
- Additional interest amount
- New total payable
- New outstanding balance
- New due date

### Step 5: Submit Extension
- Review the preview carefully
- Click **"Extend Loan"** button
- Confirm the action
- System will:
  - Update the loan details
  - Generate new installments for extended period
  - Record extension in history
  - Create audit trail

---

## 📋 What Happens When You Extend a Loan

### Automatic Updates:
✅ Loan period increased by specified months  
✅ Additional interest calculated on outstanding balance  
✅ New installments generated for extended period  
✅ Total payable updated  
✅ Outstanding balance updated  
✅ Due date extended  
✅ Extension recorded in history  
✅ Audit log created  

### What Does NOT Change:
- Original loan amount
- Amount already paid
- Original interest rate (new rate is additional)
- Existing paid installments
- Member information

---

## 🔐 Permissions

**Who can extend loans:**
- ✅ System Administrator
- ✅ Treasurer

**Who cannot extend loans:**
- ❌ Admin
- ❌ Chairman
- ❌ Secretary
- ❌ Loans Officer
- ❌ Viewer
- ❌ Office Admin

---

## ✅ Requirements

A loan can be extended if:
- ✅ Loan status is **Active** or **Overdue**
- ✅ You are logged in as System Admin or Treasurer
- ✅ Extension period is 1-12 months
- ✅ Interest rate is 0-50%
- ✅ Extension reason is provided

A loan CANNOT be extended if:
- ❌ Status is Draft, Pending Approval, Approved, Completed, or Rejected
- ❌ You don't have System Admin or Treasurer role

---

## 📊 Calculation Formula

```
Additional Interest = (Outstanding Balance × Additional Interest Rate) ÷ 100

New Total Payable = Current Total Payable + Additional Interest

New Outstanding = Current Outstanding + Additional Interest

New Period = Current Period + Additional Months

New Due Date = Current Due Date + Additional Months

New Monthly Installment = New Total Payable ÷ New Period (in months)
```

---

## 📁 Database Changes

### New Columns in `loans` Table:
- `extension_count` - Number of times loan has been extended
- `last_extension_date` - Date of most recent extension
- `last_extension_months` - Months added in last extension
- `last_extension_reason` - Reason for last extension

### New Table: `loan_extensions`
Tracks complete history of all loan extensions:
- Loan ID
- Extended by (user)
- Extension details (months, rate, amounts)
- Before/after values
- Reason
- Timestamp

---

## 🔍 Viewing Extension History

**To see if a loan has been extended:**
1. Go to loan details page
2. Check loan information - will show if extended
3. Run SQL query:
```sql
SELECT * FROM loan_extensions WHERE loan_id = X ORDER BY extended_at DESC;
```

**To see all extended loans:**
```sql
SELECT 
    loan_number,
    extension_count,
    last_extension_date,
    last_extension_months,
    last_extension_reason
FROM loans 
WHERE extension_count > 0
ORDER BY last_extension_date DESC;
```

---

## ⚠️ Important Notes

1. **Interest is on Outstanding Balance** - Not on original loan amount
2. **Multiple Extensions Allowed** - Can extend multiple times if needed
3. **Audit Trail Maintained** - Every extension is logged
4. **Cannot Be Undone** - Extension is permanent (would need manual reversal)
5. **New Installments Generated** - Additional payment schedule created
6. **Member Communication** - Inform member of new terms after extension

---

## 🛠️ Installation Steps

### Step 1: Run Database Migration
Copy and paste this into phpMyAdmin SQL tab:

```sql
-- Located in: database/migrations/add_loan_extension_columns.sql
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
    INDEX `idx_extended_by` (`extended_by`),
    INDEX `idx_extended_at` (`extended_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### Step 2: Verify Installation
Check if the button appears:
1. Log in as System Admin or Treasurer
2. View any active loan
3. You should see **"Extend Loan"** button

---

## 📱 Quick Reference

| Action | Button/Link | Location |
|--------|-------------|----------|
| Extend Loan | Blue "Extend Loan" button | Loan details page |
| View Extension History | SQL query | phpMyAdmin |
| Check Extension Count | Loan details | Shows in loan info |

---

## 🆘 Troubleshooting

### "Only System Administrators and Treasurers can extend loans"
- Log in with correct role
- Check your user role in database

### "Extend Loan" button doesn't appear
- Check loan status (must be Active or Overdue)
- Check your role (must be System Admin or Treasurer)
- Clear browser cache

### Extension calculation seems wrong
- Check outstanding balance (interest is on outstanding, not original amount)
- Verify interest rate entered correctly
- Review the preview before submitting

### Error submitting extension
- Check all fields are filled
- Verify months is 1-12
- Verify interest rate is 0-50%
- Provide extension reason

---

## 📞 Examples in Action

### Quick Extension Example:
```
Loan: LNS-000050
Current: 1 month, UGX 1,000,000, 10% interest, Total UGX 1,100,000
Paid: UGX 500,000
Outstanding: UGX 600,000

Extension: +1 month, 10% additional interest
Result: 2 months total, UGX 60,000 more interest, New total UGX 1,160,000
```

---

**Created:** January 2025  
**Last Updated:** January 2025  
**Purpose:** Guide for extending loan periods in Empower SACCO system  
**Permissions:** System Admin & Treasurer only
