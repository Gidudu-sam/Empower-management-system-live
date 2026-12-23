<?php
/**
 * Insurance Remittance Page
 * Allows payment of premium to Old Mutual Life Assurance
 */

$base = APP_URL . '/index.php';
$icon = 'bi-send text-success';
$title = 'Old Mutual Remittance';
$subtitle = 'Premium Payment & Export';
$cta = '<a href="' . $base . '?page=insurance-distribution" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left-circle me-1"></i>Distribution</a>'
     . '<a href="' . $base . '?page=dashboard" class="btn btn-outline-secondary btn-sm"><i class="bi bi-house me-1"></i>Dashboard</a>';

require VIEW_PATH . '/layouts/page-title.php';
?>

<style>
.remittance-stat { text-align:center; padding:1rem; }
.remittance-stat .stat-value { font-size:1.4rem; font-weight:700; color:var(--brand-navy); }
.remittance-stat .stat-label { font-size:0.7rem; color:#6b7280; text-transform:uppercase; letter-spacing:0.05em; margin-top:0.3rem; }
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
                <div class="remittance-stat">
                    <div class="stat-value text-danger">Shs <?= number_format($summary['total_premium'] ?? 0, 0) ?></div>
                    <div class="stat-label">Total Payable</div>
                </div>
            </div>
            <div class="col border-end py-3">
                <div class="remittance-stat">
                    <div class="stat-value" style="color:var(--brand-orange)"><?= $summary['loan_count'] ?? 0 ?></div>
                    <div class="stat-label">Pending Remittance</div>
                </div>
            </div>
            <div class="col py-3">
                <div class="remittance-stat">
                    <div class="stat-value text-info">
                        <i class="bi bi-building" style="font-size:1.2rem;"></i>
                    </div>
                    <div class="stat-label">Old Mutual</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Info Box -->
<div class="alert alert-info d-flex align-items-start gap-2 mb-4">
    <i class="bi bi-info-circle-fill flex-shrink-0 mt-1"></i>
    <div class="small">
        <strong>Remittance Process:</strong> Select distributed loans below, choose payment method, and click "Remit to Old Mutual" to record the payment. You can also export a CSV file for Old Mutual's records.
    </div>
</div>

<!-- Unremitted Loans -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center py-2">
        <h6 class="mb-0 fw-semibold small"><i class="bi bi-list-check me-2"></i>Distributed - Pending Remittance</h6>
        <div class="d-flex gap-2">
            <?php if (!empty($unremitted)): ?>
            <button type="button" class="btn btn-sm btn-outline-info" onclick="exportSelected()" id="exportBtn" disabled>
                <i class="bi bi-download me-1"></i>Export CSV
            </button>
            <?php endif; ?>
            <span class="badge bg-warning text-dark"><?= count($unremitted) ?> loans</span>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($unremitted)): ?>
            <div class="p-4 text-center text-muted">
                <i class="bi bi-check-circle display-4 d-block mb-2 text-success"></i>
                <p class="mb-0">No pending remittance. All distributed insurance has been remitted to Old Mutual.</p>
            </div>
        <?php else: ?>
            <form method="POST" action="<?= $base ?>?page=insurance-remit" id="remittanceForm">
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
                                <th>Disbursed</th>
                                <th>Distributed</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody style="font-size:0.8rem;">
                            <?php foreach ($unremitted as $loan): ?>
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
                                <td class="text-end">Shs <?= number_format($loan['insurance_amount'], 0) ?></td>
                                <td class="text-end fw-semibold text-danger">Shs <?= number_format($loan['insurance_premium_amount'], 0) ?></td>
                                <td><?= date('d M Y', strtotime($loan['disbursement_date'])) ?></td>
                                <td>
                                    <span class="badge bg-success small"><?= date('d M Y', strtotime($loan['insurance_distributed_date'])) ?></span>
                                </td>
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
                                <td class="text-end">Shs <?= number_format(array_sum(array_column($unremitted, 'loan_amount')), 0) ?></td>
                                <td class="text-end">Shs <?= number_format(array_sum(array_column($unremitted, 'insurance_amount')), 0) ?></td>
                                <td class="text-end text-danger">Shs <?= number_format($summary['total_premium'] ?? 0, 0) ?></td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <!-- Payment Details Form -->
                <div class="border-top p-3 bg-light">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-select form-select-sm" required>
                                <option value="">Select method...</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Cheque">Cheque</option>
                                <option value="Cash">Cash</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Payment Reference</label>
                            <input type="text" name="payment_reference" class="form-control form-control-sm" placeholder="e.g., TXN123456 or Cheque #">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-success btn-sm fw-semibold flex-grow-1" id="remitBtn" disabled>
                                    <i class="bi bi-send me-1"></i>Remit to Old Mutual
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2">
                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            <span id="selectedCount">0</span> loan(s) selected | 
                            Amount: Shs <span id="selectedAmount">0</span>
                        </small>
                    </div>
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
    const selectedAmount = document.getElementById('selectedAmount');
    const remitBtn = document.getElementById('remitBtn');
    const exportBtn = document.getElementById('exportBtn');
    const form = document.getElementById('remittanceForm');

    const premiums = {
        <?php foreach ($unremitted as $loan): ?>
        <?= $loan['id'] ?>: <?= $loan['insurance_premium_amount'] ?>,
        <?php endforeach; ?>
    };

    function updateSelection() {
        const checked = Array.from(document.querySelectorAll('.loan-checkbox:checked'));
        const count = checked.length;
        const total = checked.reduce((sum, cb) => sum + premiums[cb.value], 0);
        
        selectedCount.textContent = count;
        selectedAmount.textContent = total.toLocaleString('en-US', {minimumFractionDigits: 0, maximumFractionDigits: 0});
        
        if (remitBtn) remitBtn.disabled = count === 0;
        if (exportBtn) exportBtn.disabled = count === 0;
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
        const method = document.querySelector('[name="payment_method"]').value;
        const total = Array.from(document.querySelectorAll('.loan-checkbox:checked'))
            .reduce((sum, cb) => sum + premiums[cb.value], 0);
        
        if (checked === 0) {
            e.preventDefault();
            alert('Please select at least one loan to remit.');
            return false;
        }
        
        if (!method) {
            e.preventDefault();
            alert('Please select a payment method.');
            return false;
        }
        
        if (!confirm(`Remit UGX ${total.toLocaleString()} to Old Mutual for ${checked} loan(s)?\n\nPayment Method: ${method}\n\nThis will:\n- Clear Premium Payable liability\n- Debit Cash/Bank account\n- Mark loans as remitted\n\nContinue?`)) {
            e.preventDefault();
            return false;
        }
    });
});

function exportSelected() {
    const checked = Array.from(document.querySelectorAll('.loan-checkbox:checked'));
    if (checked.length === 0) {
        alert('Please select at least one loan to export.');
        return;
    }
    
    const loanIds = checked.map(cb => cb.value).join(',');
    window.location.href = '<?= $base ?>?page=insurance-export-csv&loan_ids=' + loanIds;
}
</script>
