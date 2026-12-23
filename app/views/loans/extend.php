<?php
$base = APP_URL . '/index.php';
$currentPeriodMonths = (int)$loan['loan_period_months'];
$currentOutstanding = (float)$loan['outstanding'];

ob_start(); 
?>
<a href="<?= $base ?>?page=loan-view&id=<?= $loan['id'] ?>" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Back to Loan
</a>
<?php
$cta = ob_get_clean();
$icon = 'bi-calendar-plus text-warning';
$title = 'Extend Loan — ' . htmlspecialchars($loan['loan_number']);

// Calculate days until due
$daysUntilDue = floor((strtotime($loan['due_date']) - time()) / 86400);
$dueBadge = $daysUntilDue > 0 
    ? '<span class="badge bg-warning text-dark ms-2">Due in ' . $daysUntilDue . ' days</span>'
    : '<span class="badge bg-danger ms-2">Overdue</span>';

$subtitle = htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) 
    . ' • ' . htmlspecialchars($member['member_number']) 
    . ' • Installments: ' . $installmentStats['paid_installments'] . ' of ' . $installmentStats['total_installments'] . ' paid'
    . $dueBadge;
?>

<style>
.extension-layout { display: grid; grid-template-columns: 1fr 400px; gap: 24px; margin-top: 24px; }
.card-modern { background: #fff; border: 1px solid #dee2e6; border-radius: 0.375rem; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); }
.metrics-strip { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1px; background: #dee2e6; border-radius: 0.375rem; overflow: hidden; }
.metric-box { background: #fff; padding: 1.25rem; }
.metric-label { font-size: 0.875rem; color: #6c757d; text-transform: uppercase; font-weight: 600; margin-bottom: 0.5rem; }
.metric-value { font-size: 1.5rem; font-weight: 700; color: #212529; }
.metric-sub { font-size: 0.875rem; color: #6c757d; margin-top: 0.25rem; }
.summary-bar { background: #f8f9fa; padding: 0.75rem 1.25rem; font-size: 0.875rem; color: #495057; border-top: 1px solid #dee2e6; }
.duration-pills { display: flex; gap: 0.5rem; margin-bottom: 1rem; }
.duration-pill { padding: 0.5rem 1rem; border: 1px solid #dee2e6; border-radius: 0.375rem; background: #fff; cursor: pointer; font-size: 0.875rem; font-weight: 500; transition: all 0.15s; }
.duration-pill:hover { border-color: #adb5bd; background: #f8f9fa; }
.duration-pill.active { background: #ff9800; color: #fff; border-color: #ff9800; }
.preview-card { position: sticky; top: 24px; }
.preview-header { background: #ff9800; color: #fff; padding: 1rem 1.25rem; border-radius: 0.375rem 0.375rem 0 0; display: flex; justify-content: space-between; align-items: center; font-weight: 600; }
.preview-badge { background: rgba(255,255,255,0.25); color: #fff; padding: 0.25rem 0.75rem; border-radius: 0.375rem; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
.comparison-table { width: 100%; border-collapse: collapse; }
.comparison-table td { padding: 0.75rem 1.25rem; border-bottom: 1px solid #dee2e6; font-size: 0.875rem; }
.comparison-table td:first-child { color: #6c757d; width: 40%; font-weight: 500; }
.comparison-table td:nth-child(2) { color: #adb5bd; text-align: right; }
.comparison-table td:nth-child(3) { color: #212529; font-weight: 600; text-align: right; }
.breakdown-box { background: #f8f9fa; padding: 1rem 1.25rem; border-top: 1px solid #dee2e6; }
.breakdown-row { display: flex; justify-content: space-between; padding: 0.5rem 0; font-size: 0.875rem; }
.breakdown-row.total { font-weight: 700; color: #212529; border-top: 2px solid #dee2e6; padding-top: 0.75rem; margin-top: 0.5rem; }
.installment-row { display: flex; justify-content: space-between; padding: 0.75rem 1.25rem; border-bottom: 1px solid #dee2e6; font-size: 0.875rem; }
.installment-row.extended { background: #fff3cd; }
.ledger-notice { background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 0.375rem; padding: 0.75rem 1rem; font-size: 0.875rem; color: #0c5460; margin-top: 1rem; }
@media (max-width: 1200px) { .extension-layout { grid-template-columns: 1fr; } .preview-card { position: relative; top: 0; } }
</style>

<?php require VIEW_PATH . '/layouts/page-title.php'; ?>

<?php if (!empty($success)): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (!empty($error)): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="extension-layout">
    <!-- Left Column -->
    <div>
        <!-- Current Loan Position Card -->
        <div class="card-modern mb-3">
            <div style="padding: 20px 20px 16px;">
                <h6 class="fw-bold mb-3">Current Loan Position</h6>
            </div>
            
            <div class="metrics-strip">
                <div class="metric-box">
                    <div class="metric-label">Principal Loan</div>
                    <div class="metric-value">UGX <?= number_format($loan['loan_amount'], 0) ?></div>
                    <div class="metric-sub"><?= $loan['interest_rate'] ?>% interest (UGX <?= number_format($loan['interest_amount'], 0) ?>)</div>
                </div>
                <div class="metric-box">
                    <div class="metric-label">Amount Paid</div>
                    <div class="metric-value">UGX <?= number_format($loan['amount_paid'], 0) ?></div>
                    <div class="metric-sub">
                        <?php 
                        $recoveryPercent = $loan['total_payable'] > 0 ? round(($loan['amount_paid'] / $loan['total_payable']) * 100) : 0;
                        echo $recoveryPercent; 
                        ?>% recovered
                    </div>
                </div>
                <div class="metric-box">
                    <div class="metric-label">Outstanding Balance</div>
                    <div class="metric-value text-danger">UGX <?= number_format($currentOutstanding, 0) ?></div>
                    <div class="metric-sub">Due <?= date('d M Y', strtotime($loan['due_date'])) ?></div>
                </div>
            </div>
            
            <div class="summary-bar">
                Term: <strong><?= $loan['loan_period'] ?></strong> • 
                Total Payable: <strong>UGX <?= number_format($loan['total_payable'], 0) ?></strong> • 
                Pending Installments: <strong><?= $installmentStats['pending_installments'] ?></strong>
            </div>
        </div>

        <!-- Extension Terms Card -->
        <div class="card-modern">
            <div style="padding: 20px;">
                <h6 class="fw-bold mb-3">Extension Terms</h6>
                
                <form method="POST" action="<?= $base ?>?page=loan-extension-submit" id="extensionForm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                    <input type="hidden" id="current_outstanding" value="<?= $currentOutstanding ?>">
                    <input type="hidden" id="current_period" value="<?= $currentPeriodMonths ?>">
                    <input type="hidden" id="current_total" value="<?= $loan['total_payable'] ?>">
                    <input type="hidden" id="current_interest" value="<?= $loan['interest_amount'] ?>">
                    <input type="hidden" id="loan_amount" value="<?= $loan['loan_amount'] ?>">
                    
                    <label class="form-label fw-semibold">Additional Duration <span class="text-danger">*</span></label>
                    <div class="duration-pills">
                        <button type="button" class="duration-pill active" data-months="1">+1 mo</button>
                        <button type="button" class="duration-pill" data-months="2">+2 mos</button>
                        <button type="button" class="duration-pill" data-months="3">+3 mos</button>
                        <button type="button" class="duration-pill" data-months="6">+6 mos</button>
                    </div>
                    
                    <select name="additional_months" id="additional_months" class="form-select mb-3" required>
                        <option value="1">1 month</option>
                        <option value="2">2 months</option>
                        <option value="3">3 months</option>
                        <option value="4">4 months</option>
                        <option value="5">5 months</option>
                        <option value="6">6 months</option>
                        <option value="7">7 months</option>
                        <option value="8">8 months</option>
                        <option value="9">9 months</option>
                        <option value="10">10 months</option>
                        <option value="11">11 months</option>
                        <option value="12">12 months</option>
                    </select>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Extension Interest Rate <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="additional_interest_rate" id="additional_interest_rate" 
                                       class="form-control" step="0.01" min="0" max="50" 
                                       placeholder="10.0" required value="10">
                                <span class="input-group-text">%</span>
                            </div>
                            <small class="text-muted">Allowed range: 0% – 50%</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Calculation Basis</label>
                            <select class="form-select" disabled>
                                <option>Outstanding Balance (UGX <?= number_format($currentOutstanding, 0) ?>)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Extension Reason (Audit Log) <span class="text-danger">*</span></label>
                        <textarea name="reason" id="reason" class="form-control" rows="3" required 
                                  maxlength="500" placeholder="Member requested for some more time"></textarea>
                        <div class="d-flex justify-content-between mt-1">
                            <small class="text-muted">Recorded permanently in the loan audit trail and member statement.</small>
                            <small class="text-muted"><span id="charCount">0</span> / 500</small>
                        </div>
                    </div>
                    
                    <div class="ledger-notice">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Ledger impact:</strong> Submitting updates the loan maturity date, posts the additional interest receivable to the accounting ledger, and regenerates pending installments.
                    </div>
                    
                    <div class="d-flex gap-2 mt-4">
                        <a href="<?= $base ?>?page=loan-view&id=<?= $loan['id'] ?>" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-warning text-white" id="submitBtn" disabled>
                            <i class="bi bi-calculator me-2"></i>Review & Extend Loan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column - Preview -->
    <div>
        <div class="card-modern preview-card" id="previewCard">
            <div class="preview-header">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-calculator-fill"></i>
                    <span>Extension Impact Preview</span>
                </div>
                <span class="preview-badge">Draft</span>
            </div>
            
            <div style="padding: 0.5rem 0;">
                <small class="text-muted px-3 d-block">Live recalculation before committing</small>
            </div>
            
            <table class="comparison-table">
                <tr>
                    <td>Loan Period</td>
                    <td><?= $currentPeriodMonths ?> mo</td>
                    <td id="preview_period_new">—</td>
                </tr>
                <tr>
                    <td>Maturity Date</td>
                    <td><?= date('d M Y', strtotime($loan['due_date'])) ?></td>
                    <td id="preview_due_new">—</td>
                </tr>
                <tr>
                    <td>Installments</td>
                    <td><?= $installmentStats['total_installments'] ?></td>
                    <td id="preview_installments_new">—</td>
                </tr>
                <tr>
                    <td>Total Payable</td>
                    <td><?= number_format($loan['total_payable'], 0) ?></td>
                    <td id="preview_total_new">—</td>
                </tr>
            </table>
            
            <div class="breakdown-box">
                <div style="font-size: 0.75rem; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 12px;">Interest Breakdown</div>
                <div class="breakdown-row">
                    <span style="color: #64748B;">Current Outstanding</span>
                    <span style="font-weight: 600;">UGX <?= number_format($currentOutstanding, 0) ?></span>
                </div>
                <div class="breakdown-row">
                    <span style="color: #64748B;">Extension Fee (<span id="preview_rate">—</span>)</span>
                    <span style="font-weight: 600; color: #DC2626;">+ UGX <span id="preview_fee">—</span></span>
                </div>
                <div class="breakdown-row total">
                    <span>New Outstanding Balance</span>
                    <span id="preview_outstanding_new">—</span>
                </div>
            </div>
            
            <div style="padding: 16px 0 0;">
                <div style="font-size: 0.75rem; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.05em; padding: 0 20px 12px;">Projected Pending Installments</div>
                <div id="preview_installments_list">
                    <!-- Populated by JS -->
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Get all DOM elements and constants
const additionalMonthsInput = document.getElementById('additional_months');
const additionalInterestInput = document.getElementById('additional_interest_rate');
const submitBtn = document.getElementById('submitBtn');
const reasonInput = document.getElementById('reason');
const charCount = document.getElementById('charCount');

const currentOutstanding = parseFloat(document.getElementById('current_outstanding').value);
const currentPeriod = parseInt(document.getElementById('current_period').value);
const currentTotal = parseFloat(document.getElementById('current_total').value);
const loanAmount = parseFloat(document.getElementById('loan_amount').value);
const currentDueDate = new Date('<?= $loan['due_date'] ?>');

// Duration pill selection
document.querySelectorAll('.duration-pill').forEach(pill => {
    pill.addEventListener('click', function() {
        document.querySelectorAll('.duration-pill').forEach(p => p.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('additional_months').value = this.dataset.months;
        updatePreview();
    });
});

// Character counter
reasonInput.addEventListener('input', function() {
    charCount.textContent = this.value.length;
});

function updatePreview() {
    const additionalMonths = parseInt(additionalMonthsInput.value);
    const additionalInterestRate = parseFloat(additionalInterestInput.value);
    
    if (!additionalMonths || !additionalInterestRate || additionalInterestRate < 0) {
        submitBtn.disabled = true;
        // Show placeholder values instead of hiding
        document.getElementById('preview_period_new').textContent = '—';
        document.getElementById('preview_due_new').textContent = '—';
        document.getElementById('preview_installments_new').textContent = '—';
        document.getElementById('preview_total_new').textContent = '—';
        document.getElementById('preview_rate').textContent = '—';
        document.getElementById('preview_fee').textContent = '—';
        document.getElementById('preview_outstanding_new').textContent = '—';
        document.getElementById('preview_installments_list').innerHTML = '<div class="text-center text-muted py-3"><small>Enter values to see preview</small></div>';
        return;
    }
    
    // Calculate additional interest: Flat rate per period based on original principal
    const interestPerMonth = (loanAmount * additionalInterestRate) / 100;
    const additionalInterest = interestPerMonth * additionalMonths;
    const newTotal = currentTotal + additionalInterest;
    const newPeriod = currentPeriod + additionalMonths;
    
    // Calculate new due date
    const newDueDate = new Date(currentDueDate);
    newDueDate.setMonth(newDueDate.getMonth() + additionalMonths);
    
    // Update comparison table
    document.getElementById('preview_period_new').textContent = newPeriod + ' mos';
    document.getElementById('preview_due_new').textContent = newDueDate.toLocaleDateString('en-GB', {day: '2-digit', month: 'short', year: 'numeric'});
    document.getElementById('preview_installments_new').textContent = newPeriod;
    document.getElementById('preview_total_new').textContent = 'UGX ' + newTotal.toLocaleString('en-US', {maximumFractionDigits: 0});
    
    // Update breakdown
    document.getElementById('preview_rate').textContent = additionalInterestRate + '% × ' + loanAmount.toLocaleString('en-US', {maximumFractionDigits: 0});
    document.getElementById('preview_fee').textContent = additionalInterest.toLocaleString('en-US', {maximumFractionDigits: 0});
    document.getElementById('preview_outstanding_new').textContent = 'UGX ' + newTotal.toLocaleString('en-US', {maximumFractionDigits: 0});
    
    // Generate installment preview
    let installmentsHTML = '';
    const originalInstallment = currentTotal;
    const originalDue = new Date('<?= $loan['due_date'] ?>');
    
    // Original installment(s)
    installmentsHTML += `
        <div class="installment-row">
            <div>
                <strong>#1</strong> ${originalDue.toLocaleDateString('en-GB', {day: '2-digit', month: 'short', year: 'numeric'})}
            </div>
            <div style="font-weight: 600; font-variant-numeric: tabular-nums;">UGX ${originalInstallment.toLocaleString('en-US', {maximumFractionDigits: 0})}</div>
        </div>
    `;
    
    // Extended installments
    for (let i = 1; i <= additionalMonths; i++) {
        const installmentDue = new Date(originalDue);
        installmentDue.setMonth(installmentDue.getMonth() + i);
        installmentsHTML += `
            <div class="installment-row extended">
                <div>
                    <strong>#${i + 1}</strong> ${installmentDue.toLocaleDateString('en-GB', {day: '2-digit', month: 'short', year: 'numeric'})} <span style="color: #92400E; font-size: 0.75rem; font-weight: 600;">[EXTENDED]</span>
                </div>
                <div style="font-weight: 600; font-variant-numeric: tabular-nums;">UGX ${interestPerMonth.toLocaleString('en-US', {maximumFractionDigits: 0})}</div>
            </div>
        `;
    }
    
    document.getElementById('preview_installments_list').innerHTML = installmentsHTML;
    
    submitBtn.disabled = false;
}

additionalMonthsInput.addEventListener('change', updatePreview);
additionalInterestInput.addEventListener('input', updatePreview);

// Form validation
document.getElementById('extensionForm').addEventListener('submit', function(e) {
    const additionalMonths = parseInt(additionalMonthsInput.value);
    const additionalInterestRate = parseFloat(additionalInterestInput.value);
    
    if (!additionalMonths || additionalMonths <= 0 || additionalMonths > 12) {
        e.preventDefault();
        alert('Please select 1-12 months for extension');
        return false;
    }
    
    if (additionalInterestRate < 0 || additionalInterestRate > 50) {
        e.preventDefault();
        alert('Interest rate must be between 0% and 50%');
        return false;
    }
    
    const confirmed = confirm(
        'Are you sure you want to extend this loan?\n\n' +
        'Extension: ' + additionalMonths + ' month(s)\n' +
        'Additional Interest: ' + additionalInterestRate + '%\n' +
        'New Total: ' + document.getElementById('preview_total_new').textContent + '\n\n' +
        'This action will be recorded in the audit trail.'
    );
    
    if (!confirmed) {
        e.preventDefault();
        return false;
    }
});

// Initialize with 1 month selected
document.addEventListener('DOMContentLoaded', function() {
    // Set default values
    document.getElementById('additional_months').value = '1';
    document.getElementById('additional_interest_rate').value = '10';
    updatePreview();
});
</script>
