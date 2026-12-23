<?php
/**
 * Insurance Distribution Page
 * Allows manual distribution of insurance from fund to premium payable and commission income
 */

$base = APP_URL . '/index.php';
$icon = 'bi-shield-check text-info';
$title = 'Insurance Distribution';
$subtitle = 'Old Mutual Life Assurance - Monthly Distribution';
$cta = '<a href="' . $base . '?page=insurance-remittance" class="btn btn-outline-primary btn-sm"><i class="bi bi-send me-1"></i>Remittance</a>'
     . '<a href="' . $base . '?page=dashboard" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>';

require VIEW_PATH . '/layouts/page-title.php';
?>

<style>
.insurance-stat { text-align:center; padding:1rem; }
.insurance-stat .stat-value { font-size:1.4rem; font-weight:700; color:var(--brand-navy); }
.insurance-stat .stat-label { font-size:0.7rem; color:#6b7280; text-transform:uppercase; letter-spacing:0.05em; margin-top:0.3rem; }
</style>

<?php if (Session::has('success')): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars(Session::flash('success')) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (Session::has('error')): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars(Session::flash('error')) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Summary Stats -->
<div class="card mb-4">
    <div class="card-body p-0">
        <div class="row g-0 text-center">
            <div class="col border-end py-3">
                <div class="insurance-stat">
                    <div class="stat-value">Shs <?= number_format($summary['total_insurance'], 0) ?></div>
                    <div class="stat-label">Total Pending Amount (4%)</div>
                </div>
            </div>
            <div class="col border-end py-3">
                <div class="insurance-stat">
                    <div class="stat-value" style="color:var(--brand-orange)"><?= $summary['loan_count'] ?></div>
                    <div class="stat-label">Pending Distribution</div>
                </div>
            </div>
            <div class="col border-end py-3">
                <div class="insurance-stat">
                    <div class="stat-value text-danger">Shs <?= number_format($summary['total_premium'], 0) ?></div>
                    <div class="stat-label">Premium (0.65%)</div>
                </div>
            </div>
            <div class="col py-3">
                <div class="insurance-stat">
                    <div class="stat-value text-success">Shs <?= number_format($summary['total_commission'], 0) ?></div>
                    <div class="stat-label">Commission (3.35%)</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- GL Fund Balance Info -->
<?php if ($fundBalance != $summary['total_insurance']): ?>
<div class="alert alert-warning d-flex align-items-start gap-2 mb-4">
    <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1"></i>
    <div class="flex-grow-1 small">
        <strong>Note:</strong> The GL Insurance Fund Balance is <strong>Shs <?= number_format($fundBalance, 0) ?></strong>, 
        while pending distribution totals <strong>Shs <?= number_format($summary['total_insurance'], 0) ?></strong>. 
        The difference (Shs <?= number_format(abs($fundBalance - $summary['total_insurance']), 0) ?>) may be from already distributed loans or manual GL adjustments.
    </div>
    <a href="<?= APP_URL ?>/investigate_insurance_web.php" class="btn btn-sm btn-warning" target="_blank">
        <i class="bi bi-search"></i> Investigate
    </a>
</div>
<?php endif; ?>

<!-- Info Box -->
<div class="alert alert-info d-flex align-items-start gap-2 mb-4">
    <i class="bi bi-info-circle-fill flex-shrink-0 mt-1"></i>
    <div class="small">
        <strong>Distribution Process:</strong> Select loans below and click "Distribute Insurance" to split the insurance fund into Premium Payable (0.65% to Old Mutual) and Commission Income (3.35% to SACCO). This creates a journal entry and marks loans as distributed.
    </div>
</div>

<!-- Undistributed Loans -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center py-2">
        <h6 class="mb-0 fw-semibold small"><i class="bi bi-list-check me-2"></i>Undistributed Insurance</h6>
        <span class="badge bg-warning text-dark"><?= count($undistributed) ?> loans</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($undistributed)): ?>
            <div class="p-4 text-center text-muted">
                <i class="bi bi-check-circle display-4 d-block mb-2 text-success"></i>
                <p class="mb-0">No pending insurance distribution. All loans have been distributed.</p>
            </div>
        <?php else: ?>
            <form method="POST" action="<?= $base ?>?page=insurance-distribute" id="distributionForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr style="font-size:0.75rem;">
                                <th class="text-center" style="width:40px;">
                                    <input type="checkbox" id="selectAll" class="form-check-input">
                                </th>
                                <th>Loan Number</th>
                                <th>Member</th>
                                <th class="text-end">Principal</th>
                                <th class="text-end">Insurance (4%)</th>
                                <th class="text-end">Premium (0.65%)</th>
                                <th class="text-end">Commission (3.35%)</th>
                                <th>Disbursed</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody style="font-size:0.8rem;">
                            <?php foreach ($undistributed as $loan): ?>
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" name="loan_ids[]" value="<?= $loan['id'] ?>" class="form-check-input loan-checkbox">
                                </td>
                                <td>
                                    <a href="<?= $base ?>?page=loan-view&id=<?= $loan['id'] ?>" class="text-decoration-none fw-semibold">
                                        <?= htmlspecialchars($loan['loan_number']) ?>
                                    </a>
                                </td>
                                <td>
                                    <a href="<?= $base ?>?page=member-view&id=<?= $loan['member_id'] ?>" class="text-decoration-none">
                                        <?= htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']) ?>
                                    </a>
                                    <div class="text-muted small"><?= htmlspecialchars($loan['member_number']) ?></div>
                                </td>
                                <td class="text-end">Shs <?= number_format($loan['loan_amount'], 0) ?></td>
                                <td class="text-end fw-semibold">Shs <?= number_format($loan['insurance_amount'], 0) ?></td>
                                <td class="text-end text-danger">Shs <?= number_format($loan['insurance_premium_amount'], 0) ?></td>
                                <td class="text-end text-success">Shs <?= number_format($loan['insurance_commission_amount'], 0) ?></td>
                                <td><?= date('d M Y', strtotime($loan['disbursement_date'])) ?></td>
                                <td>
                                    <span class="badge bg-<?= $loan['status'] === 'active' ? 'success' : 'secondary' ?> small">
                                        <?= ucfirst($loan['status']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light fw-bold" style="font-size:0.8rem;">
                            <tr>
                                <td colspan="3" class="text-end">TOTALS:</td>
                                <td class="text-end">Shs <?= number_format(array_sum(array_column($undistributed, 'loan_amount')), 0) ?></td>
                                <td class="text-end">Shs <?= number_format($summary['total_insurance'], 0) ?></td>
                                <td class="text-end text-danger">Shs <?= number_format($summary['total_premium'], 0) ?></td>
                                <td class="text-end text-success">Shs <?= number_format($summary['total_commission'], 0) ?></td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <div class="card-footer bg-light d-flex justify-content-between align-items-center py-2">
                    <div class="small text-muted">
                        <span id="selectedCount">0</span> loan(s) selected
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold" id="distributeBtn" disabled>
                        <i class="bi bi-arrow-right-circle me-1"></i>Distribute Insurance
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.loan-checkbox');
    const selectedCount = document.getElementById('selectedCount');
    const distributeBtn = document.getElementById('distributeBtn');
    const form = document.getElementById('distributionForm');

    function updateSelection() {
        const checked = document.querySelectorAll('.loan-checkbox:checked').length;
        selectedCount.textContent = checked;
        distributeBtn.disabled = checked === 0;
    }

    selectAll?.addEventListener('change', function() {
        checkboxes.forEach(cb => cb.checked = this.checked);
        updateSelection();
    });

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateSelection);
    });

    form?.addEventListener('submit', function(e) {
        const checked = document.querySelectorAll('.loan-checkbox:checked').length;
        if (checked === 0) {
            e.preventDefault();
            alert('Please select at least one loan to distribute.');
            return false;
        }
        
        if (!confirm(`Distribute insurance for ${checked} loan(s)?\n\nThis will:\n- Credit Premium Payable (Old Mutual)\n- Credit Commission Income (SACCO)\n- Create a journal entry\n\nContinue?`)) {
            e.preventDefault();
            return false;
        }
    });
});
</script>
