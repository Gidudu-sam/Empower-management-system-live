# Backend Upload Files - Complete List

## 📤 Files to Upload to Server:

### **1. Frontend (View) - REQUIRED ✅**
```
app/views/loans/form.php
```
**What it does:**
- Shows Application Fee field when insurance is checked
- Shows Processing Fee field when insurance is unchecked
- Toggles dynamically with JavaScript
- Updates Live Summary panel

---

### **2. Backend (Controller) - REQUIRED ✅**
```
app/controllers/LoanController.php
```
**What it does:**
- Collects `application_fee` from form submission
- Collects `insurance_applicable` checkbox value
- Charges Application Fee (20,000) when insurance is checked
- Charges Processing Fee (%) when insurance is unchecked
- Sends appropriate notification for each fee type

---

### **3. Database - ALREADY DONE ✅**
You already ran these SQL commands in phpMyAdmin:
- Added `application_fee` column
- Added `application_fee_manual` column  
- Added `default_application_fee` to settings
- Migrated existing loan data

**No need to upload anything for database!**

---

## 📂 Upload Locations:

```
Your Website Root/
│
├── app/
│   ├── controllers/
│   │   └── LoanController.php    ← Upload this
│   │
│   └── views/
│       └── loans/
│           └── form.php            ← Upload this
```

---

## 🔄 Complete Upload Sequence:

### Step 1: Backup Current Files
Before uploading, download backups:
1. Download current `LoanController.php` → Save as `LoanController.php.backup`
2. Download current `form.php` → Save as `form.php.backup`

### Step 2: Upload Files
1. Upload `app/controllers/LoanController.php`
2. Upload `app/views/loans/form.php`

### Step 3: Verify Permissions
Ensure files have correct permissions:
- `LoanController.php`: 644
- `form.php`: 644

### Step 4: Clear Cache
1. Clear browser cache (Ctrl+Shift+Delete)
2. Clear server cache if applicable (OpCache, etc.)

---

## ✅ What Each File Does:

### **LoanController.php Changes:**

#### 1. **collectInput() Function** (Line ~1165)
```php
// Added these lines:
'application_fee' => isset($_POST['application_fee']) ? max(0, (float)$_POST['application_fee']) : 0,
'insurance_applicable' => isset($_POST['insurance_applicable']) ? 1 : 0,
```
**Purpose:** Captures application fee and insurance checkbox from form

#### 2. **handleSave() Function** (Line ~932)
```php
// Replaced processing fee logic with:
if ($insuranceApplicable) {
    // Charge Application Fee (20,000)
} else {
    // Charge Processing Fee (%)
}
```
**Purpose:** Charges correct fee type based on insurance status

---

### **form.php Changes:**

#### 1. **Removed Duplicate Insurance Checkbox**
- Was: Two identical insurance checkboxes
- Now: One insurance checkbox with `onchange="toggleFeeType()"`

#### 2. **Added Application Fee Section**
```html
<div id="application_fee_section">
    Application Fee: Shs 20,000 (readonly)
</div>
```
- Visible when insurance is CHECKED
- Shows flat 20,000 fee

#### 3. **Updated Processing Fee Section**
```html
<div id="processing_fee_section" style="display: none;">
    Processing Fee %: [input field]
    Calculated Fee: Shs X,XXX
</div>
```
- Visible when insurance is UNCHECKED
- Shows percentage input and live calculation

#### 4. **Added JavaScript Toggle Function**
```javascript
function toggleFeeType() {
    // Shows/hides appropriate fee field
    // Clears opposite field
    // Recalculates totals
}
```

#### 5. **Updated Calculation Logic**
```javascript
// In recalc() function:
if (insurance checked) {
    procFee = 20000 (application fee)
} else {
    procFee = principal × (% / 100)
}
```

#### 6. **Updated Live Summary**
- Label changes: "Application Fee" or "Processing Fee"
- Amount updates based on insurance status

---

## 🧪 Testing After Upload:

### Test 1: Create New Loan WITH Insurance
1. Go to: Loans → Record Loan
2. Insurance should be checked by default
3. Should see "Application Fee: Shs 20,000"
4. Should NOT see processing fee percentage
5. Submit loan
6. Check database: `application_fee` should be 20000, `processing_fee` should be 0

### Test 2: Create New Loan WITHOUT Insurance
1. Go to: Loans → Record Loan
2. Uncheck insurance
3. Should see "Processing Fee %" input (default 3%)
4. Should NOT see application fee
5. Submit loan
6. Check database: `application_fee` should be 0, `processing_fee` should be calculated

### Test 3: Toggle Between Types
1. Check insurance → See application fee
2. Uncheck insurance → See processing fee
3. Check again → Back to application fee
4. Totals update correctly

### Test 4: Fee Notification
1. Create loan with insurance → Should get "Application fee pending" notification
2. Create loan without insurance → Should get "Processing fee pending" notification

---

## 🐛 Troubleshooting:

### Issue: Form doesn't show fee toggle
**Solution:** Clear browser cache, check JavaScript console for errors

### Issue: Loan saves but fees are wrong
**Solution:** Check `LoanController.php` uploaded correctly, verify line numbers match

### Issue: Database error on save
**Solution:** Confirm SQL migration ran successfully, check `application_fee` column exists

### Issue: Notifications not working
**Solution:** Check `NotificationModel` exists, verify user roles

---

## 📊 Database Verification Queries:

### Check if migration worked:
```sql
SELECT loan_number, insurance_applicable, application_fee, processing_fee 
FROM loans 
ORDER BY id DESC 
LIMIT 10;
```

### Verify insured loans have application fee:
```sql
SELECT COUNT(*) as total, 
       SUM(CASE WHEN insurance_applicable = 1 THEN 1 ELSE 0 END) as with_insurance,
       SUM(application_fee) as total_app_fees,
       SUM(processing_fee) as total_proc_fees
FROM loans;
```

---

## ✨ Summary:

| File | Status | Upload? |
|------|--------|---------|
| **Database (SQL)** | ✅ Done | No (already ran) |
| **form.php** | ✅ Ready | **YES** |
| **LoanController.php** | ✅ Ready | **YES** |

**Total files to upload: 2**

---

## 🚀 Ready to Upload!

Upload both files and test immediately. If any issues, restore from backups.

**Remember:** Always backup before uploading! 💾
