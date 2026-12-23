# 🚀 Quick Test Guide - Application Fee vs Processing Fee

## How to Test:

### Step 1: Open Loan Add Form
```
Navigate to: Loans → Record Loan
URL: http://your-domain/index.php?page=loan-add
```

### Step 2: What You Should See

#### **Default (Insurance Checked):**
```
✓ Insurance Applicable (4%)

┌───────────────────────────┐
│ Application Fee           │
│ Shs 20,000               │ ← Shows this (readonly, green text)
└───────────────────────────┘

Processing Fee section: HIDDEN ✓
```

#### **When You Uncheck Insurance:**
```
☐ Insurance Applicable (4%)

┌───────────────────────────┐
│ Processing Fee %          │
│ [  3.00  ] %             │ ← Shows this (editable)
│                           │
│ Calculated Fee:           │
│ Shs X,XXX                │ ← Updates as you type
└───────────────────────────┘

Application Fee section: HIDDEN ✓
```

### Step 3: Check Live Summary Panel (Right Side)

**With Insurance:**
```
Live Loan Summary
─────────────────
Loan Amount:      Shs XXX,XXX
Interest Amount:  Shs XX,XXX
Application Fee:  Shs 20,000    ← Says "Application Fee"
─────────────────
Total Payable:    Shs XXX,XXX
```

**Without Insurance:**
```
Live Loan Summary
─────────────────
Loan Amount:      Shs XXX,XXX
Interest Amount:  Shs XX,XXX
Processing Fee:   Shs X,XXX     ← Says "Processing Fee"
─────────────────
Total Payable:    Shs XXX,XXX
```

---

## 🧪 Test Scenarios:

### Test 1: Default Behavior
1. Open loan form
2. **Expected:** Insurance is checked
3. **Expected:** Application Fee (20,000) is visible
4. **Expected:** Processing Fee is hidden

### Test 2: Toggle Insurance Off
1. Uncheck insurance checkbox
2. **Expected:** Application Fee disappears
3. **Expected:** Processing Fee field appears with 3%
4. **Expected:** Summary label changes to "Processing Fee"

### Test 3: Toggle Insurance Back On
1. Check insurance checkbox again
2. **Expected:** Processing Fee disappears
3. **Expected:** Application Fee (20,000) appears
4. **Expected:** Summary label changes back to "Application Fee"

### Test 4: Calculate Processing Fee
1. Uncheck insurance
2. Enter loan amount: **1,000,000**
3. Processing fee at 3%: **Expected: Shs 30,000**
4. Change percentage to 0%: **Expected: Shs 0**
5. Change percentage to 5%: **Expected: Shs 50,000**

### Test 5: Total Payable Updates
1. Enter loan amount: **1,000,000**
2. Loan period: **12 months**
3. **With Insurance (Application Fee):**
   - Total = 1,000,000 + Interest + 20,000
4. **Without Insurance (Processing Fee 3%):**
   - Total = 1,000,000 + Interest + 30,000

---

## 🐛 Common Issues & Fixes:

### Issue 1: Both fields showing at once
**Fix:** Clear browser cache and refresh

### Issue 2: Toggle not working
**Check:** Browser console for JavaScript errors (F12)

### Issue 3: Values not calculating
**Check:** Make sure loan amount and period are filled

### Issue 4: Summary not updating
**Refresh page** and try again

---

## 📸 What Success Looks Like:

### ✅ Correct Behavior:
- Only ONE fee field visible at a time
- Toggle works smoothly
- Calculations update in real-time
- Summary label changes dynamically
- No JavaScript errors in console

### ❌ Incorrect Behavior:
- Both fee fields visible
- Toggle doesn't hide/show fields
- Calculations don't update
- Summary always says "Processing Fee"

---

## 🎯 Quick Check Command:

Open browser console (F12) and run:
```javascript
// Check if toggle function exists
typeof toggleFeeType
// Should return: "function"

// Check current fee type
document.getElementById('insurance_applicable').checked
// true = Application Fee, false = Processing Fee
```

---

## Next: Backend Testing

Once frontend works, we need to:
1. ✅ Test form submission
2. ✅ Check database values
3. ✅ Verify loan saves correctly
4. ✅ Edit existing loan and check values

---

**Ready to test? Open your browser and navigate to the loan form!** 🚀
