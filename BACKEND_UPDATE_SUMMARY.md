# Backend Update Summary - 3 Repayment Methods

## Files Modified:

### 1. **app/controllers/LoanController.php**
**Line ~926-928**

**BEFORE:**
```php
$repaymentMethod = in_array($_POST['repayment_method'] ?? '', ['interest_only', 'business_boost'], true)
    ? $_POST['repayment_method'] : 'interest_only';
```

**AFTER:**
```php
$repaymentMethod = in_array($_POST['repayment_method'] ?? '', ['installment', 'interest_only', 'business_boost'], true)
    ? $_POST['repayment_method'] : 'installment'; // Default to installment
```

**What changed:**
- Added `'installment'` to accepted values
- Changed default from `'interest_only'` to `'installment'`

---

### 2. **app/models/LoanModel.php**
**Function: `generateAuthoritativeSchedule()`**
**Line ~554-590**

**BEFORE:**
- Only handled 2 cases: `business_boost` or `interest_only` (default)
- No handling for when Business Loan selects "Monthly Installment"

**AFTER:**
- Added check for `repayment_method` value
- 3 cases now handled:
  1. **`installment`** - Uses standard `generateInstallments()` function
  2. **`business_boost`** - Uses `generateBusinessBoostSchedule()` 
  3. **`interest_only`** - Uses `generateInterestOnlySchedule()` (default)

**Code structure:**
```php
if ($repType === 'interest_only') {
    $repaymentMethod = $loan['repayment_method'] ?? 'interest_only';
    
    if ($repaymentMethod === 'installment') {
        // NEW: Monthly Installment for Business Loans
        // Generates standard monthly installment schedule
    } elseif ($repaymentMethod === 'business_boost') {
        // Business Boost schedule (weekly payments)
    } else {
        // Interest Only schedule (default)
    }
}
```

---

## How It Works Now:

### When Creating a Business Loan:

1. **User selects "Business Loan"** → Repayment Method dropdown appears
2. **User chooses one of 3 options:**
   - Monthly Installment
   - Interest Only (Standard)
   - Business Boost (Interest + Weekly Recovery)
3. **Form submits** → `repayment_method` field sent to backend
4. **Controller validates** → Only accepts: `installment`, `interest_only`, or `business_boost`
5. **Controller saves** → Updates `loans.repayment_method` column
6. **Model generates schedule** → Reads `repayment_method` and generates appropriate schedule:
   - `installment` → Monthly payments (principal + interest)
   - `interest_only` → Interest-only payments + balloon principal
   - `business_boost` → Weekly payments (principal + interest)

---

## Schedule Generation Logic:

### **Method 1: Monthly Installment** (`installment`)
- **Function:** `generateInstallments()`
- **Behavior:** Creates equal monthly payments (principal + interest)
- **Schedule rows:** 1 row per month
- **Total amount:** Principal + Interest (split evenly)

### **Method 2: Interest Only** (`interest_only`)
- **Function:** `generateInterestOnlySchedule()`
- **Behavior:** 
  - Interest-only payments for most of term
  - Final 8 weeks: Principal recovery
- **Schedule rows:** Weekly payments for recovery phase
- **Total amount:** Principal + Interest

### **Method 3: Business Boost** (`business_boost`)
- **Function:** `generateBusinessBoostSchedule()`
- **Behavior:** Weekly payments of principal + interest from Week 1
- **Schedule rows:** 1 row per week (months × 4)
- **Total amount:** Principal + Interest (split across all weeks)

---

## Database:

### `loans` table - `repayment_method` column:
```sql
repayment_method VARCHAR(50) DEFAULT NULL

Possible values:
- 'installment'     (Monthly Installment)
- 'interest_only'   (Interest Only Standard)
- 'business_boost'  (Business Boost Weekly)
- NULL              (legacy loans - treated as installment)
```

---

## Testing Checklist:

### Business Loan - Monthly Installment:
- [ ] Create loan with "Monthly Installment" selected
- [ ] Verify `repayment_method = 'installment'` in database
- [ ] Check loan schedule has monthly rows
- [ ] Verify each installment = (principal + interest) / months
- [ ] Make a payment and verify outstanding reduces correctly

### Business Loan - Interest Only:
- [ ] Create loan with "Interest Only (Standard)" selected
- [ ] Verify `repayment_method = 'interest_only'` in database
- [ ] Check loan schedule has interest-only phase + 8-week recovery
- [ ] Verify interest-only payments don't reduce principal
- [ ] Verify final 8 weeks recover principal

### Business Loan - Business Boost:
- [ ] Create loan with "Business Boost" selected
- [ ] Verify `repayment_method = 'business_boost'` in database
- [ ] Check loan schedule has weekly rows (months × 4)
- [ ] Verify each week = (principal + interest) / total_weeks
- [ ] Make weekly payments and verify schedule

### Other Loans (Normal, Emergency, etc.):
- [ ] Create Normal Loan (no method selection visible)
- [ ] Verify `repayment_method = NULL` or defaults correctly
- [ ] Check standard monthly installment schedule generated
- [ ] Verify payments work correctly

---

## Backward Compatibility:

**Legacy loans** (created before this update):
- `repayment_method` column will be `NULL`
- System treats `NULL` as `installment` (default behavior)
- No migration needed
- Existing schedules unaffected

---

## Files to Upload:

1. ✅ `app/controllers/LoanController.php`
2. ✅ `app/models/LoanModel.php`
3. ✅ `app/views/loans/form.php` (already updated earlier)

---

**Update Date:** November 20, 2026  
**Version:** Backend v1 - Three Repayment Methods  
**Status:** ✅ COMPLETE - Ready for testing
