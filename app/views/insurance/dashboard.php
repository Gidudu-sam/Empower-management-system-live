<?php
/**
 * Insurance Management Dashboard
 * Overview of all insurance activities
 */

$base = APP_URL . '/index.php';
$icon = 'bi-shield-check text-info';
$title = 'Insurance Management';
$subtitle = 'Old Mutual Life Assurance - Overview';
$cta = '<a href="' . $base . '?page=insurance-distribution" class="btn btn-primary btn-sm"><i class="bi bi-arrow-right-circle me-1"></i>Distribution</a>'
     . '<a href="' . $base . '?page=insurance-remittance" class="btn btn-success btn-sm"><i class="bi bi-send me-1"></i>Remittance</a>'
     . '<a href="' . $base . '?page=dashboard" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>';

require VIEW_PATH . '/layouts/page-title.php';
?>

<style>
.dashboard-stat { text-align:center; padding:1.5rem; }
.dashboard-stat .stat-value { font-size:1.6rem; font-weight:700; line-height:1.2; }
.dashboard-stat .stat-label { font-size:0.7rem; color:#6b7280; text-transform:uppercase; letter-spacing:0.05em; margin-top:0.5rem; }
.activity-item { border-left: 3px solid #e5e7eb; padding-left: 1rem; margin-bottom: 1rem; }
.activity-item.distributed { border-color: #10b981; }
.activity-item.remitted { border-color: #3b82f6; }
</style>

<!-- Main Stats -->
<div class="card mb-4">
    <div class="card-body p-0">
        <div class="row g-0 text-center">
            <div class="col-md-3 border-end py-3">
                <div class="dashboard-stat">
                    <div class="stat-value" style="color:var(--brand-navy)">
                        Shs <?= number_format($fundBalance, 0) ?>
                    </div>
                    <div class="stat-label">Insurance Fund Balance</div>
                </div>
            </div>
            <div class="col-md-3 border-end py-3">
                <div class="dashboard-stat">
                    <div class="stat-value text-warning">
                        Shs <?= number_format($summary['pending_distribution'] ?? 0, 0) ?>
                    </div>
                    <div class="stat-label">Pending Distribution</div>
                </div>
            </div>
            <div class="col-md-3 border-end py-3">
                <div class="dashboard-stat">
                    <div class="stat-value text-danger">
                        Shs <?= number_format($summary['pending_remittance'] ?? 0, 0) ?>
                    </div>
                    <div class="stat-label">Pending Remittance</div>
                </div>
            </div>
            <div class="col-md-3 py-3">
                <div class="dashboard-stat">
                    <div class="stat-value text-success">
                        Shs <?= number_format($summary['total_commission_earned'] ?? 0, 0) ?>
                    </div>
                    <div class="stat-label">Commission Earned</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Overall Statistics -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header py-2">
                <h6 class="mb-0 fw-semibold small"><i class="bi bi-bar-chart me-2"></i>Overall Statistics</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-muted">TOTAL INSURED LOANS</span>
                                <i class="bi bi-bank2 text-primary"></i>
                            </div>
                            <div class="h4 mb-0 fw-bold"><?= number_format($summary['total_insured_loans'] ?? 0) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-muted">TOTAL INSURANCE COLLECTED</span>
                                <i class="bi bi-cash-stack text-success"></i>
                            </div>
                            <div class="h4 mb-0 fw-bold">Shs <?= number_format($summary['total_insurance_collected'] ?? 0, 0) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-muted">TOTAL DISTRIBUTED</span>
                                <i class="bi bi-arrow-right-circle text-info"></i>
                            </div>
                            <div class="h4 mb-0 fw-bold">Shs <?= number_format($summary['total_distributed'] ?? 0, 0) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-muted">TOTAL REMITTED</span>
                                <i class="bi bi-send text-danger"></i>
                            </div>
                            <div class="h4 mb-0 fw-bold">Shs <?= number_format($summary['total_remitted'] ?? 0, 0) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header py-2">
                <h6 class="mb-0 fw-semibold small"><i class="bi bi-lightning me-2"></i>Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= $base ?>?page=insurance-distribution" class="btn btn-outline-primary btn-sm text-start">
                        <i class="bi bi-arrow-right-circle me-2"></i>
                        <strong>Distribute Insurance</strong>
                        <div class="small text-muted">Split fund into premium & commission</div>
                    </a>
                    <a href="<?= $base ?>?page=insurance-remittance" class="btn btn-outline-success btn-sm text-start">
                        <i class="bi bi-send me-2"></i>
                        <strong>Remit to Old Mutual</strong>
                        <div class="small text-muted">Pay premium to insurance provider</div>
                    </a>
                    <a href="<?= $base ?>?page=insurance-distribution-history" class="btn btn-outline-info btn-sm text-start">
                        <i class="bi bi-clock-history me-2"></i>
                        <strong>Distribution History</strong>
                        <div class="small text-muted">View past distributions</div>
                    </a>
                    <a href="<?= $base ?>?page=insurance-remittance-history" class="btn btn-outline-secondary btn-sm text-start">
                        <i class="bi bi-file-text me-2"></i>
                        <strong>Remittance History</strong>
                        <div class="small text-muted">View payment records</div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="card">
    <div class="card-header py-2">
        <h6 class="mb-0 fw-semibold small"><i class="bi bi-activity me-2"></i>Recent Activity</h6>
    </div>
    <div class="card-body">
        <?php if (empty($recentActivity)): ?>
            <div class="text-center text-muted py-4">
                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                <p class="mb-0">No insurance activity yet. Disburse loans to start collecting insurance.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0 align-middle" style="font-size:0.85rem;">
                    <thead class="table-light">
                        <tr style="font-size:0.75rem;">
                            <th>Loan Number</th>
                            <th>Member</th>
                            <th class="text-end">Insurance Amount</th>
                            <th>Disbursed</th>
                            <th class="text-center">Distributed</th>
                            <th class="text-center">Remitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentActivity as $item): ?>
                        <tr>
                            <td>
                                <a href="<?= $base ?>?page=loan-view&id=<?= $item['id'] ?? 0 ?>" class="text-decoration-none fw-semibold">
                                    <?= htmlspecialchars($item['loan_number']) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($item['first_name'] . ' ' . $item['last_name']) ?></td>
                            <td class="text-end">Shs <?= number_format($item['insurance_amount'], 0) ?></td>
                            <td><?= date('d M Y', strtotime($item['disbursement_date'])) ?></td>
                            <td class="text-center">
                                <?php if ($item['insurance_distributed']): ?>
                                    <span class="badge bg-success small" title="<?= date('d M Y', strtotime($item['insurance_distributed_date'])) ?>">
                                        <i class="bi bi-check-circle"></i> Yes
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark small">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($item['insurance_remitted']): ?>
                                    <span class="badge bg-primary small" title="<?= date('d M Y', strtotime($item['insurance_remitted_date'])) ?>">
                                        <i class="bi bi-check-circle"></i> Yes
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary small">No</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
