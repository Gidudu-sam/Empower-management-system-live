<?php
$base = APP_URL . '/index.php';
$r = $report;
$summary = $r['summary'] ?? [
    'total_loans' => 0,
    'total_installments' => 0,
    'unique_members' => 0,
    'total_principal_due' => 0,
    'total_interest_due' => 0,
    'total_amount_due' => 0,
    'due_today' => 0,
    'due_tomorrow' => 0,
    'overdue_count' => 0,
];
?>

<div class="d-flex align-items-center justify-content-between mt-4 mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-1 fw-bold text-gray-800">
            <i class="bi bi-calendar-week me-2 text-primary"></i>Loans Due This Week
        </h1>
        <p class="text-muted mb-0 small">Installments due in the next 7 days</p>
    </div>
    <div class="d-flex gap-2 flex-wrap no-print">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i>Print
        </button>
        <button onclick="exportTableToCSV('loansTable', 'loans-due-this-week')" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Export
        </button>
        <a href="<?= $base ?>?page=reports" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card h-100 border-primary">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box stat-icon-primary">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <div class="stat-label text-muted">Total Amount Due</div>
                        <div class="stat-value text-primary" style="font-size: 1.3rem;">UGX <?= number_format($summary['total_amount_due'], 0) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card h-100 border-info">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box stat-icon-info">
                        <i class="bi bi-file-text"></i>
                    </div>
                    <div>
                        <div class="stat-label text-muted">Installments Due</div>
                        <div class="stat-value text-info"><?= number_format($summary['total_installments']) ?></div>
                        <div class="small text-muted"><?= number_format($summary['total_loans']) ?> loans</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card h-100 border-warning">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box stat-icon-warning">
                        <i class="bi bi-clock"></i>
                    </div>
                    <div>
                        <div class="stat-label text-muted">Due Today</div>
                        <div class="stat-value text-warning"><?= number_format($summary['due_today']) ?></div>
                        <div class="small text-muted">Tomorrow: <?= number_format($summary['due_tomorrow']) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card h-100 border-success">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box stat-icon-success">
                        <i class="bi bi-people"></i>
                    </div>
                    <div>
                        <div class="stat-label text-muted">Unique Members</div>
                        <div class="stat-value text-success"><?= number_format($summary['unique_members']) ?></div>
                        <div class="small text-muted">to follow up</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Breakdown by Day -->
<?php if (!empty($r['by_day'])): ?>
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0 fw-semibold"><i class="bi bi-calendar3 me-2"></i>Daily Breakdown</h6>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <?php foreach ($r['by_day'] as $day): ?>
            <div class="col-md-4 col-sm-6">
                <div class="border rounded p-3">
                    <div class="fw-bold text-primary"><?= date('d M Y', strtotime($day['due_date'])) ?></div>
                    <div class="small text-muted"><?= htmlspecialchars($day['day_name']) ?></div>
                    <div class="mt-2">
                        <div class="small text-muted">Installments: <span class="fw-semibold text-dark"><?= number_format($day['installments_count']) ?></span></div>
                        <div class="small text-muted">Amount: <span class="fw-semibold text-success">UGX <?= number_format($day['total_due'], 0) ?></span></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Installments List -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h6 class="mb-0 fw-semibold">Installments Due</h6>
        <span class="badge bg-primary-subtle text-primary"><?= count($r['installments'] ?? []) ?> installments</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="loansTable">
            <thead>
                <tr>
                    <th class="ps-3">#</th>
                    <th>Due Date</th>
                    <th>Urgency</th>
                    <th>Loan Number</th>
                    <th>Member</th>
                    <th>Phone</th>
                    <th class="text-center">Inst. #</th>
                    <th class="text-end">Amount Due</th>
                    <th class="text-end">Paid</th>
                    <th class="text-end">Remaining</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($r['installments'])): ?>
                <tr>
                    <td colspan="11" class="text-center py-4 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                        No installments due this week
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($r['installments'] as $i => $inst): ?>
                    <tr>
                        <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                        <td class="small">
                            <div class="fw-semibold"><?= date('d M Y', strtotime($inst['due_date'])) ?></div>
                            <div class="text-muted small"><?= htmlspecialchars($inst['day_name'] ?? '') ?></div>
                        </td>
                        <td>
                            <?php
                            $urgencyClass = 'bg-secondary-subtle text-secondary';
                            $label = $inst['urgency_label'] ?? '';
                            if (strpos($label, 'Overdue') !== false) {
                                $urgencyClass = 'bg-danger-subtle text-danger';
                            } elseif (strpos($label, 'Today') !== false) {
                                $urgencyClass = 'bg-warning-subtle text-warning';
                            } elseif (strpos($label, 'Tomorrow') !== false) {
                                $urgencyClass = 'bg-info-subtle text-info';
                            }
                            ?>
                            <span class="badge <?= $urgencyClass ?> small"><?= htmlspecialchars($label) ?></span>
                        </td>
                        <td>
                            <a href="<?= $base ?>?page=loan-view&id=<?= $inst['loan_id'] ?>" class="text-decoration-none fw-semibold small">
                                <?= htmlspecialchars($inst['loan_number']) ?>
                            </a>
                        </td>
                        <td>
                            <a href="<?= $base ?>?page=member-view&id=<?= $inst['member_id'] ?>" class="text-decoration-none small">
                                <?= htmlspecialchars($inst['member_name']) ?>
                            </a>
                            <div class="text-muted small"><?= htmlspecialchars($inst['member_number']) ?></div>
                        </td>
                        <td class="small text-muted"><?= htmlspecialchars($inst['phone'] ?? '—') ?></td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark">#<?= $inst['installment_number'] ?></span>
                        </td>
                        <td class="text-end small fw-bold">UGX <?= number_format($inst['total_due'], 0) ?></td>
                        <td class="text-end small text-success">UGX <?= number_format($inst['amount_paid'], 0) ?></td>
                        <td class="text-end small fw-bold text-danger">UGX <?= number_format($inst['remaining'], 0) ?></td>
                        <td class="text-center">
                            <?php
                            $statusClass = 'bg-secondary-subtle text-secondary';
                            $status = ucfirst($inst['status']);
                            if ($inst['status'] === 'pending') {
                                $statusClass = 'bg-warning-subtle text-warning';
                            } elseif ($inst['status'] === 'paid') {
                                $statusClass = 'bg-success-subtle text-success';
                            } elseif ($inst['status'] === 'overdue') {
                                $statusClass = 'bg-danger-subtle text-danger';
                            } elseif ($inst['status'] === 'partial') {
                                $statusClass = 'bg-info-subtle text-info';
                            }
                            ?>
                            <span class="badge <?= $statusClass ?>"><?= $status ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($r['installments'])): ?>
            <tfoot>
                <tr class="table-light fw-bold">
                    <td colspan="7" class="ps-3">TOTAL</td>
                    <td class="text-end text-success">UGX <?= number_format($summary['total_amount_due'], 0) ?></td>
                    <td colspan="3"></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- Export Script -->
<script>
function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        let rowData = [];
        cols.forEach(col => {
            let text = col.innerText.replace(/"/g, '""');
            rowData.push('"' + text + '"');
        });
        if (rowData.length > 0) {
            csv.push(rowData.join(','));
        }
    });
    
    const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename + '_' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
    URL.revokeObjectURL(url);
}
</script>

<style>
@media print {
    .no-print { display: none !important; }
    .card { box-shadow: none; border: 1px solid #dee2e6; page-break-inside: avoid; }
}
</style>
