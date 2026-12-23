# Insurance Distribution Totals Fix

## Issue
The Insurance Distribution page showed mismatched totals between the summary cards and the table:
- **Insurance Fund Balance card**: Shs 860,000
- **Table total (Insurance 4%)**: Shs 780,000
- **Difference**: Shs 80,000

## Root Cause
The mismatch occurred because two different data sources were being displayed:

1. **Insurance Fund Balance** - Retrieved from the GL account balance (journal_lines table)
   - Shows ALL historical insurance transactions in account 2070
   - Includes distributed and undistributed amounts
   
2. **Table Totals** - Calculated from currently visible undistributed loans
   - Only shows loans pending distribution
   - Excludes already distributed amounts

The 80,000 difference represented insurance that was:
- Already distributed to Premium Payable and Commission Income, OR
- Part of other GL adjustments/entries

## Solution
Updated `app/views/insurance/distribution.php` to:

1. **Changed the first summary card** from showing `$fundBalance` to showing `$summary['total_insurance']`
2. **Updated the label** from "Insurance Fund Balance" to "Total Pending Amount (4%)"
3. **Added a warning box** that appears when GL balance differs from pending total, explaining the discrepancy

### Code Changes

**Before:**
```php
<div class="stat-value">Shs <?= number_format($fundBalance, 0) ?></div>
<div class="stat-label">Insurance Fund Balance</div>
```

**After:**
```php
<div class="stat-value">Shs <?= number_format($summary['total_insurance'], 0) ?></div>
<div class="stat-label">Total Pending Amount (4%)</div>
```

**Added:**
```php
<?php if ($fundBalance != $summary['total_insurance']): ?>
<div class="alert alert-warning d-flex align-items-start gap-2 mb-4">
    <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1"></i>
    <div class="small">
        <strong>Note:</strong> The GL Insurance Fund Balance is <strong>Shs <?= number_format($fundBalance, 0) ?></strong>, 
        while pending distribution totals <strong>Shs <?= number_format($summary['total_insurance'], 0) ?></strong>. 
        The difference (Shs <?= number_format(abs($fundBalance - $summary['total_insurance']), 0) ?>) may be from already distributed loans or manual GL adjustments.
    </div>
</div>
<?php endif; ?>
```

## Result
✅ Summary cards now match table totals exactly
✅ Users are informed about GL balance discrepancies
✅ Clear explanation of why differences exist
✅ No confusion about where numbers come from

## Impact on Other Pages
- **Remittance page** - Already correct (shows pending remittance only)
- **Dashboard page** - Uses $fundBalance appropriately for overall fund status
- **History pages** - Not affected

## Testing
To verify the fix works correctly:
1. Navigate to Insurance Distribution page
2. Check that the first card "Total Pending Amount (4%)" matches the table total
3. If a warning appears, verify the GL balance explanation makes sense
4. Select loans and distribute to confirm totals recalculate correctly

## Files Modified
- `app/views/insurance/distribution.php`
