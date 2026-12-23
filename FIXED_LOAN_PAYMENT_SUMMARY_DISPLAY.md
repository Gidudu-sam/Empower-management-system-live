# Fixed: Loan Payment Summary Display

## Problem
The withdrawal summary card was showing:
```
Loan Payment: Shs 0.00
```

Even though the requested amount was 520,000.

## Root Cause

The `calc()` function was setting `retained = 0` for loan payment type (which is correct - no share capital conversion), but then displaying that 0 value in the summary.

**Before:**
```javascript
if (isLoanPayment) {
    balance = (currentMember.voluntary_balance || 0) + (currentMember.compulsory_balance || 0);
    retained = 0; // Correct: no share conversion
    after = Math.max(0, balance - requested);
}

// Later - applies to ALL types:
setText('sumRetained', 'Shs ' + fmt(retained)); // Shows 0 for loan payment!
```

## The Fix

Updated `calc()` to handle each withdrawal type separately and display the correct values:

**After:**
```javascript
if (isLoanPayment) {
    balance = (currentMember.voluntary_balance || 0) + (currentMember.compulsory_balance || 0);
    retained = 0;
    after = Math.max(0, balance - requested);
    
    // Show requested amount as the loan payment
    setText('sumRequested', 'Shs ' + fmt(requested));
    setText('sumRetained', 'Shs ' + fmt(requested)); // ✅ Show loan payment amount
} else if (isAnnual) {
    // Show share capital conversion
    setText('sumRequested', 'Shs ' + fmt(requested));
    setText('sumRetained', 'Shs ' + fmt(retained)); // Shows converted shares
} else {
    // Voluntary - no conversion
    setText('sumRequested', 'Shs ' + fmt(requested));
    setText('sumRetained', 'Shs ' + fmt(retained)); // Shows 0
}
```

## Result

### Before Fix:
```
┌─────────────────────────────┐
│ Withdrawal Summary          │
├─────────────────────────────┤
│ Type:          Loan Payment │
│ Member:        KATABIRA     │
│ Requested:     Shs 520,000  │
│ Loan Payment:  Shs 0.00  ❌ │ ← WRONG!
└─────────────────────────────┘
```

### After Fix:
```
┌─────────────────────────────┐
│ Withdrawal Summary          │
├─────────────────────────────┤
│ Type:          Loan Payment │
│ Member:        KATABIRA     │
│ Requested:     Shs 520,000  │
│ Loan Payment:  Shs 520,000✅│ ← CORRECT!
└─────────────────────────────┘
```

## What Each Type Shows

### Annual Compulsory:
- **Requested:** Amount being withdrawn as cash
- **Share Capital:** Amount converting to shares (balance - requested)

### Voluntary:
- **Requested:** Amount being withdrawn
- **Share Capital:** N/A (shows 0)

### Loan Payment:
- **Requested:** Amount being withdrawn from savings
- **Loan Payment:** Same amount (going to pay the loan)

## File Modified
- `app/views/withdrawals/form.php` - Updated `calc()` function

## Status
✅ Fixed - Summary now shows correct loan payment amount
