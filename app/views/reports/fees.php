<?php
$base = APP_URL . '/index.php';
$r = $report;
$currentFilter = $filter ?? 'all';

// Define filter labels
$filterLabels = [
    'all' => 'All Fees Overview',
    'registration_paid' => 'Members Who Paid Registration Fee',
    'registration_pending' => 'Members With Pending Registration Fee',
    'registration_not_charged' => 'Members Not Charged Registration Fee',
    'subscription_paid' => 'Members Who Paid Subscription Fee',
    'subscription_pending' => 'Members With Pending Subscription Fee',
    'subscription_not_charged' => 'Members Not Charged Subscription Fee',
    'loan_processing_paid' => 'Loans With Paid Processing Fee',
    'loan_processing_pending' => 'Loans With Pending Processing Fee',
];
$currentFilterLabel = $filterLabels[$currentFilter] ?? 'All Fees Overview';
?>

<div class="d-flex align-items-center justify-content-between mt-4 mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-1 fw-bold text-gray-800">
            <i class="bi bi-currency-dollar me-2 text-primary"></i>Fees Reports
        </h1>
        <p class="text-muted mb-0 small">
            <?php if ($currentFilter !== 'all'): ?>
                Showing: <span class="fw-semibold text-primary"><?= $currentFilterLabel ?></span>
                <a href="<?= $base ?>?page=report-fees" class="ms-2 text-decoration-none small">
                    <i class="bi bi-x-circle"></i> Clear Filter
                </a>
            <?php else: ?>
                Track member fee payments and collections
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap no-print">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i>Print
        </button>
        <a href="<?= $base ?>?page=reports" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>
</div>

<!-- Overall Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card h-100 border-success">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box stat-icon-success">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div>
                        <div class="stat-label text-muted">Total Collected (All Fees)</div>
                        <div class="stat-value text-success">UGX <?= number_format($r['total_collected'], 2) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100 border-warning">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box stat-icon-warning">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <div class="stat-label text-muted">Total Pending (All Fees)</div>
                        <div class="stat-value text-warning">UGX <?= number_format($r['total_pending'], 2) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Registration Fee Section -->
<div class="card mb-4">
    <div class="card-header bg-primary-subtle">
        <h5 class="mb-0 fw-bold">
            <i class="bi bi-person-badge me-2"></i>Registration Fee
        </h5>
        <small class="text-muted">One-time fee charged to new members • UGX <?= number_format($r['registration_fee_amount'], 2) ?></small>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <div class="fw-bold fs-4"><?= number_format($r['registration_total_members']) ?></div>
                    <div class="small text-muted">Total Members</div>
                </div>
            </div>
            <div class="col-md-3">
                <a href="<?= $base ?>?page=report-fees&filter=registration_paid" class="text-decoration-none">
                    <div class="text-center p-3 bg-success-subtle rounded <?= $currentFilter === 'registration_paid' ? 'border border-2 border-success' : '' ?>" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                        <div class="fw-bold fs-4 text-success"><?= number_format($r['registration_paid']) ?></div>
                        <div class="small text-muted">Cleared</div>
                        <div class="small text-success fw-semibold"><?= $r['registration_total_members'] > 0 ? number_format(($r['registration_paid']/$r['registration_total_members'])*100, 1) : 0 ?>%</div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="<?= $base ?>?page=report-fees&filter=registration_pending" class="text-decoration-none">
                    <div class="text-center p-3 bg-warning-subtle rounded <?= $currentFilter === 'registration_pending' ? 'border border-2 border-warning' : '' ?>" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                        <div class="fw-bold fs-4 text-warning"><?= number_format($r['registration_pending']) ?></div>
                        <div class="small text-muted">Pending</div>
                        <div class="small text-warning fw-semibold"><?= $r['registration_total_members'] > 0 ? number_format(($r['registration_pending']/$r['registration_total_members'])*100, 1) : 0 ?>%</div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="<?= $base ?>?page=report-fees&filter=registration_not_charged" class="text-decoration-none">
                    <div class="text-center p-3 bg-danger-subtle rounded <?= $currentFilter === 'registration_not_charged' ? 'border border-2 border-danger' : '' ?>" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                        <div class="fw-bold fs-4 text-danger"><?= number_format($r['registration_not_charged']) ?></div>
                        <div class="small text-muted">Not Charged</div>
                        <div class="small text-danger fw-semibold"><?= $r['registration_total_members'] > 0 ? number_format(($r['registration_not_charged']/$r['registration_total_members'])*100, 1) : 0 ?>%</div>
                    </div>
                </a>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="border rounded p-3">
                    <div class="text-muted small mb-1">Amount Collected</div>
                    <div class="fs-5 fw-bold text-success">UGX <?= number_format($r['registration_total_collected'], 2) ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-3">
                    <div class="text-muted small mb-1">Amount Pending</div>
                    <div class="fs-5 fw-bold text-warning">UGX <?= number_format($r['registration_total_pending'], 2) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Annual Subscription Fee Section -->
<div class="card mb-4">
    <div class="card-header bg-info-subtle">
        <h5 class="mb-0 fw-bold">
            <i class="bi bi-calendar-check me-2"></i>Annual Subscription Fee
        </h5>
        <small class="text-muted">Annual fee for financial year <?= $r['subscription_financial_year'] ?> • UGX <?= number_format($r['subscription_fee_amount'], 2) ?></small>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <div class="fw-bold fs-4"><?= number_format($r['subscription_total_members']) ?></div>
                    <div class="small text-muted">Active Members</div>
                </div>
            </div>
            <div class="col-md-3">
                <a href="<?= $base ?>?page=report-fees&filter=subscription_paid" class="text-decoration-none">
                    <div class="text-center p-3 bg-success-subtle rounded <?= $currentFilter === 'subscription_paid' ? 'border border-2 border-success' : '' ?>" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                        <div class="fw-bold fs-4 text-success"><?= number_format($r['subscription_paid']) ?></div>
                        <div class="small text-muted">Cleared</div>
                        <div class="small text-success fw-semibold"><?= $r['subscription_total_members'] > 0 ? number_format(($r['subscription_paid']/$r['subscription_total_members'])*100, 1) : 0 ?>%</div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="<?= $base ?>?page=report-fees&filter=subscription_pending" class="text-decoration-none">
                    <div class="text-center p-3 bg-warning-subtle rounded <?= $currentFilter === 'subscription_pending' ? 'border border-2 border-warning' : '' ?>" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                        <div class="fw-bold fs-4 text-warning"><?= number_format($r['subscription_pending']) ?></div>
                        <div class="small text-muted">Pending</div>
                        <div class="small text-warning fw-semibold"><?= $r['subscription_total_members'] > 0 ? number_format(($r['subscription_pending']/$r['subscription_total_members'])*100, 1) : 0 ?>%</div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="<?= $base ?>?page=report-fees&filter=subscription_not_charged" class="text-decoration-none">
                    <div class="text-center p-3 bg-danger-subtle rounded <?= $currentFilter === 'subscription_not_charged' ? 'border border-2 border-danger' : '' ?>" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                        <div class="fw-bold fs-4 text-danger"><?= number_format($r['subscription_not_charged']) ?></div>
                        <div class="small text-muted">Not Charged</div>
                        <div class="small text-danger fw-semibold"><?= $r['subscription_total_members'] > 0 ? number_format(($r['subscription_not_charged']/$r['subscription_total_members'])*100, 1) : 0 ?>%</div>
                    </div>
                </a>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="border rounded p-3">
                    <div class="text-muted small mb-1">Amount Collected</div>
                    <div class="fs-5 fw-bold text-success">UGX <?= number_format($r['subscription_total_collected'], 2) ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-3">
                    <div class="text-muted small mb-1">Amount Pending</div>
                    <div class="fs-5 fw-bold text-warning">UGX <?= number_format($r['subscription_total_pending'], 2) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loan Processing Fee Section -->
<div class="card mb-4">
    <div class="card-header bg-warning-subtle">
        <h5 class="mb-0 fw-bold">
            <i class="bi bi-file-earmark-text me-2"></i>Loan Processing Fee
        </h5>
        <small class="text-muted">Charged per loan disbursement • <?= htmlspecialchars($r['loan_processing_fee_config']) ?></small>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <div class="fw-bold fs-4"><?= number_format($r['loan_processing_total_loans']) ?></div>
                    <div class="small text-muted">Total Loans Disbursed</div>
                </div>
            </div>
            <div class="col-md-3">
                <a href="<?= $base ?>?page=report-fees&filter=loan_processing_paid" class="text-decoration-none">
                    <div class="text-center p-3 bg-success-subtle rounded <?= $currentFilter === 'loan_processing_paid' ? 'border border-2 border-success' : '' ?>" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                        <div class="fw-bold fs-4 text-success"><?= number_format($r['loan_processing_paid']) ?></div>
                        <div class="small text-muted">Fees Paid</div>
                        <div class="small text-success fw-semibold"><?= $r['loan_processing_total_loans'] > 0 ? number_format(($r['loan_processing_paid']/$r['loan_processing_total_loans'])*100, 1) : 0 ?>%</div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="<?= $base ?>?page=report-fees&filter=loan_processing_pending" class="text-decoration-none">
                    <div class="text-center p-3 bg-warning-subtle rounded <?= $currentFilter === 'loan_processing_pending' ? 'border border-2 border-warning' : '' ?>" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                        <div class="fw-bold fs-4 text-warning"><?= number_format($r['loan_processing_pending']) ?></div>
                        <div class="small text-muted">Fees Pending</div>
                        <div class="small text-warning fw-semibold"><?= $r['loan_processing_total_loans'] > 0 ? number_format(($r['loan_processing_pending']/$r['loan_processing_total_loans'])*100, 1) : 0 ?>%</div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <div class="text-center p-3 bg-danger-subtle rounded">
                    <div class="fw-bold fs-4 text-danger"><?= number_format($r['loan_processing_not_charged']) ?></div>
                    <div class="small text-muted">Not Charged</div>
                    <div class="small text-danger fw-semibold"><?= $r['loan_processing_total_loans'] > 0 ? number_format(($r['loan_processing_not_charged']/$r['loan_processing_total_loans'])*100, 1) : 0 ?>%</div>
                </div>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="border rounded p-3">
                    <div class="text-muted small mb-1">Amount Collected</div>
                    <div class="fs-5 fw-bold text-success">UGX <?= number_format($r['loan_processing_total_collected'], 2) ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-3">
                    <div class="text-muted small mb-1">Amount Pending</div>
                    <div class="fs-5 fw-bold text-warning">UGX <?= number_format($r['loan_processing_total_pending'], 2) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Member List (when filtered) -->
<?php if ($currentFilter !== 'all' && !empty($r['members'])): ?>
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h6 class="mb-0 fw-semibold"><?= $currentFilterLabel ?></h6>
        <span class="badge bg-primary-subtle text-primary"><?= count($r['members']) ?> members</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="feeTable">
            <thead>
                <tr>
                    <th class="ps-3">#</th>
                    <th>Member No.</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <?php if (strpos($currentFilter, 'loan_processing') !== false): ?>
                    <th>Loan Number</th>
                    <?php endif; ?>
                    <th class="text-end">Fee Amount</th>
                    <th class="text-center">Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($r['members'] as $i => $m): ?>
                <tr>
                    <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                    <td class="fw-semibold small"><?= htmlspecialchars($m['member_number']) ?></td>
                    <td>
                        <a href="<?= $base ?>?page=member-view&id=<?= $m['id'] ?>" class="text-decoration-none fw-semibold small">
                            <?= htmlspecialchars($m['first_name'] . ' ' . $m['last_name']) ?>
                        </a>
                    </td>
                    <td class="small text-muted"><?= htmlspecialchars($m['phone'] ?? '—') ?></td>
                    <?php if (strpos($currentFilter, 'loan_processing') !== false): ?>
                    <td class="small"><?= htmlspecialchars($m['loan_number'] ?? '—') ?></td>
                    <?php endif; ?>
                    <td class="text-end fw-bold small">
                        <?= $m['fee_amount'] ? 'UGX ' . number_format($m['fee_amount'], 2) : '—' ?>
                    </td>
                    <td class="text-center small">
                        <?php 
                        $date = $m['paid_date'] ?? $m['charged_date'] ?? null;
                        echo $date ? date('d M Y', strtotime($date)) : '—';
                        ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php elseif ($currentFilter !== 'all' && empty($r['members'])): ?>
<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-inbox fs-1 text-muted"></i>
        <p class="text-muted mt-3 mb-0">No members found in this category</p>
    </div>
</div>
<?php endif; ?>

<style>
@media print {
    .no-print { display: none !important; }
    .card { box-shadow: none; border: 1px solid #dee2e6; page-break-inside: avoid; }
}
</style>
