# Loan Fee Implementation: Application Fee vs Processing Fee

## Business Rule
- **Loans WITH Insurance (4%)**: Pay **Application Fee of 20,000 UGX** only (NO processing fee)
- **Loans WITHOUT Insurance**: Pay **Processing Fee** based on percentage (currently 3%)

## Implementation Steps

### Step 1: Database Changes

```sql
-- Add application_fee column to loans table
ALTER TABLE `loans` 
ADD COLUMN `application_fee` DECIMAL(15,2) DEFAULT 0.00 AFTER `processing_fee`,
ADD COLUMN `application_fee_manual` DECIMAL(15,2) NULL DEFAULT NULL AFTER `application_fee`;

-- Add default application fee to settings (or loan_product_settings)
-- Option A: In settings table
ALTER TABLE `settings` 
ADD COLUMN `default_application_fee` DECIMAL(15,2) DEFAULT 20000.00;

-- Option B: In loan_product_settings table (better for multiple loan products)
ALTER TABLE `loan_product_settings`
ADD COLUMN `application_fee_with_insurance` DECIMAL(15,2) DEFAULT 20000.00,
ADD COLUMN `processing_fee_without_insurance_pct` DECIMAL(5,2) DEFAULT 3.00;
```

### Step 2: Model Changes (LoanModel.php)

```php
// Add these constants at the top of LoanModel class
private const DEFAULT_APPLICATION_FEE = 20000.00;  // UGX 20,000

/**
 * Calculate application fee or processing fee based on insurance
 * 
 * Business Rule:
 * - IF insurance_applicable = 1 → Application Fee (flat 20,000)
 * - IF insurance_applicable = 0 → Processing Fee (percentage-based)
 */
private function calculateFee(float $loanAmount, int $insuranceApplicable, ?float $processingFeePct, ?float $manualApplicationFee = null): array
{
    if ($insuranceApplicable === 1) {
        // WITH Insurance → Application Fee only
        $applicationFee = $manualApplicationFee ?? self::DEFAULT_APPLICATION_FEE;
        $processingFee = 0.00;
        $processingFeePct = 0.00;
        $feeType = 'application';
        $feeDescription = 'Application Fee';
    } else {
        // WITHOUT Insurance → Processing Fee only
        $processingFeePct = $processingFeePct ?? 3.00; // Default 3%
        $processingFee = round($loanAmount * ($processingFeePct / 100), 2);
        $applicationFee = 0.00;
        $feeType = 'processing';
        $feeDescription = 'Processing Fee';
    }

    return [
        'application_fee' => $applicationFee,
        'processing_fee' => $processingFee,
        'processing_fee_pct' => $processingFeePct,
        'fee_type' => $feeType,
        'fee_description' => $feeDescription,
        'total_fee' => $applicationFee + $processingFee
    ];
}
```

### Step 3: Frontend Changes (loan add/edit form)

#### In `app/views/loans/form.php` (or similar):

```html
<!-- Insurance Toggle -->
<div class="form-group">
    <label>
        <input type="checkbox" 
               id="insurance_applicable" 
               name="insurance_applicable"
               value="1"
               <?= ($loan['insurance_applicable'] ?? 1) ? 'checked' : '' ?>
               onchange="toggleFeeType()">
        Insurance Applicable (4%)
    </label>
    <small class="form-text text-muted">
        Check if this loan includes Old Mutual insurance. Unchecked for older loans without insurance.
    </small>
</div>

<!-- Application Fee (shown when insurance is checked) -->
<div class="form-group" id="application_fee_section">
    <label for="application_fee">Application Fee</label>
    <div class="input-group">
        <div class="input-group-prepend">
            <span class="input-group-text">UGX</span>
        </div>
        <input type="number" 
               class="form-control" 
               id="application_fee"
               name="application_fee"
               value="<?= $loan['application_fee'] ?? 20000 ?>"
               step="1000"
               min="0"
               readonly>
    </div>
    <small class="form-text text-muted">
        Fixed application fee for loans with insurance: UGX 20,000
    </small>
</div>

<!-- Processing Fee (shown when insurance is NOT checked) -->
<div class="form-group" id="processing_fee_section" style="display: none;">
    <label for="processing_fee_pct">Processing Fee %</label>
    <div class="input-group">
        <input type="number" 
               class="form-control" 
               id="processing_fee_pct"
               name="processing_fee_pct"
               value="<?= $loan['processing_fee_pct'] ?? 3.00 ?>"
               step="0.01"
               min="0"
               max="100">
        <div class="input-group-append">
            <span class="input-group-text">%</span>
        </div>
    </div>
    <small class="form-text text-muted">
        Set to 0 for executive loans (no fee). Default is 3%.
    </small>
    
    <div class="mt-2">
        <strong>Calculated Processing Fee:</strong>
        <span id="processing_fee_display">UGX 0.00</span>
    </div>
</div>

<!-- JavaScript to toggle between fee types -->
<script>
function toggleFeeType() {
    const insuranceChecked = document.getElementById('insurance_applicable').checked;
    const appFeeSection = document.getElementById('application_fee_section');
    const procFeeSection = document.getElementById('processing_fee_section');
    
    if (insuranceChecked) {
        // Show Application Fee, hide Processing Fee
        appFeeSection.style.display = 'block';
        procFeeSection.style.display = 'none';
        
        // Set application fee to 20,000
        document.getElementById('application_fee').value = 20000;
        
        // Clear processing fee
        document.getElementById('processing_fee_pct').value = 0;
    } else {
        // Show Processing Fee, hide Application Fee
        appFeeSection.style.display = 'none';
        procFeeSection.style.display = 'block';
        
        // Clear application fee
        document.getElementById('application_fee').value = 0;
        
        // Set processing fee to default 3%
        if (!document.getElementById('processing_fee_pct').value) {
            document.getElementById('processing_fee_pct').value = 3.00;
        }
    }
    
    // Recalculate totals
    calculateLoanSummary();
}

// Call on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleFeeType();
});

// Update processing fee calculation when loan amount changes
function calculateLoanSummary() {
    const loanAmount = parseFloat(document.getElementById('loan_amount').value) || 0;
    const processingFeePct = parseFloat(document.getElementById('processing_fee_pct').value) || 0;
    const insuranceChecked = document.getElementById('insurance_applicable').checked;
    
    if (!insuranceChecked) {
        const processingFee = (loanAmount * processingFeePct / 100).toFixed(2);
        document.getElementById('processing_fee_display').textContent = 
            'UGX ' + parseFloat(processingFee).toLocaleString();
    }
    
    // Update total payable calculation
    updateTotalPayable();
}
</script>
```

### Step 4: Controller Changes (LoanController.php)

```php
// In handleSave() or collectInput() method

private function collectInput(array $post): array
{
    // ... existing code ...
    
    $insuranceApplicable = isset($post['insurance_applicable']) ? 1 : 0;
    $loanAmount = (float)($post['loan_amount'] ?? 0);
    
    // Calculate fees based on insurance
    $feeCalculation = $this->calculateFee(
        $loanAmount,
        $insuranceApplicable,
        isset($post['processing_fee_pct']) ? (float)$post['processing_fee_pct'] : null,
        isset($post['application_fee_manual']) ? (float)$post['application_fee_manual'] : null
    );
    
    $data['application_fee'] = $feeCalculation['application_fee'];
    $data['processing_fee'] = $feeCalculation['processing_fee'];
    $data['processing_fee_pct'] = $feeCalculation['processing_fee_pct'];
    $data['insurance_applicable'] = $insuranceApplicable;
    
    // ... rest of the code ...
    
    return $data;
}
```

### Step 5: Display Changes (Loan view/statement)

Update loan display to show the correct fee type:

```php
<?php if ($loan['insurance_applicable']): ?>
    <tr>
        <td>Application Fee:</td>
        <td>UGX <?= number_format($loan['application_fee'], 0) ?></td>
    </tr>
<?php else: ?>
    <tr>
        <td>Processing Fee:</td>
        <td><?= number_format($loan['processing_fee_pct'], 2) ?>% 
            (UGX <?= number_format($loan['processing_fee'], 0) ?>)</td>
    </tr>
<?php endif; ?>
```

## Summary of Changes

| Component | Change |
|-----------|--------|
| **Database** | Add `application_fee` and `application_fee_manual` columns |
| **Model** | Add `calculateFee()` method with business logic |
| **Frontend** | Dynamic toggle between Application Fee and Processing Fee |
| **Controller** | Update input collection to handle both fee types |
| **Display** | Show appropriate fee type based on insurance flag |

## Testing Checklist

- [ ] Loan with insurance shows application fee of 20,000 UGX
- [ ] Loan without insurance shows processing fee percentage
- [ ] Toggle works correctly when creating new loan
- [ ] Existing loans display correct fee type
- [ ] Executive loans (no insurance) can set processing fee to 0%
- [ ] Fee calculations reflect in total payable
- [ ] Reports show correct fee type and amount

## Migration for Existing Loans

```sql
-- Set application fee for existing loans with insurance
UPDATE loans 
SET application_fee = 20000.00,
    processing_fee = 0.00,
    processing_fee_pct = 0.00
WHERE insurance_applicable = 1;

-- Keep processing fee for loans without insurance
UPDATE loans 
SET application_fee = 0.00
WHERE insurance_applicable = 0 OR insurance_applicable IS NULL;
```

