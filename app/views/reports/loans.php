<?php
$base = APP_URL . '/index.php';
$r = $report;

// Helper function to get health color
function getHealthColor($score) {
    if ($score >= 80) return ['bg-success', 'text-success', 'Healthy'];
    if ($score >= 60) return ['bg-warning', 'text-warning', 'Caution'];
    if ($score >= 40) return ['bg-warning', 'text-warning', 'Warning'];
    return ['bg-danger', 'text-danger', 'Critical'];
}

// Helper function to get PAR color
function getPARColor($par) {
    if ($par <= 3) return ['bg-success-subtle', 'text-success', 'border-success'];
    if ($par <= 5) return ['bg-warning-subtle', 'text-warning', 'border-warning'];
    if ($par <= 10) return ['bg-warning-subtle', 'text-warning', 'border-warning'];
    return ['bg-danger-subtle', 'text-danger', 'border-danger'];
}

[$healthBg, $healthText, $healthLabel] = getHealthColor($r['health_score'] ?? 0);
[$par30Bg, $par30Text, $par30Border] = getPARColor($r['par30'] ?? 0);

// Calculate NPL ratio (loans overdue 90+ days)
$r['npl_ratio'] = ($r['outstanding_balance'] ?? 0) > 0 
    ? (($r['par90'] ?? 0) / 100) * 100 
    : 0;

// Calculate collection rate
$r['collection_rate'] = ($r['expected_this_month'] ?? 0) > 0 
    ? (($r['actual_this_month'] ?? 0) / ($r['expected_this_month'] ?? 0)) * 100 
    : 0;

// Calculate collection gap
$r['collection_gap'] = max(0, ($r['expected_this_month'] ?? 0) - ($r['actual_this_month'] ?? 0));
?>

<div class="d-flex align-items-center justify-content-between mt-4 mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-1 fw-bold text-gray-800">
            <i class="bi bi-bank2 me-2 text-warning"></i>Loan Portfolio Dashboard
        </h1>
        <p class="text-muted mb-0 small">Real-time portfolio health & risk analytics</p>
    </div>
    <div class="d-flex gap-2 flex-wrap no-print">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i>Print
        </button>
        <button onclick="exportTable('loanTable','loan_report')" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Excel
        </button>
        <a href="<?= $base ?>?page=reports" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>
</div>

<!-- Filter -->
<div class="card mb-4 no-print">
    <div class="card-header"><h6 class="mb-0 fw-semibold"><i class="bi bi-funnel me-2"></i>Filter by Date Range</h6></div>
    <div class="card-body p-4">
        <form method="GET" action="<?= $base ?>" class="row g-3 align-items-end">
            <input type="hidden" name="page" value="report-loans">
            <div class="col-md-3">
                <label class="form-label fw-semibold">From Date</label>
                <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($dateFrom) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">To Date</label>
                <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($dateTo) ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary"><i class="bi bi-arrow-clockwise me-1"></i>Generate</button>
            </div>
            <div class="col-auto">
                <a href="<?= $base ?>?page=report-loans" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- LEVEL 1: Critical Health Indicators -->
<div class="row g-3 mb-4">
    <!-- Portfolio Health Score -->
    <div class="col-6 col-xl-3 col-md-6">
        <div class="stat-card" style="border-left: 4px solid <?= strpos($healthBg, 'success') ? '#28a745' : (strpos($healthBg, 'warning') ? '#ffc107' : '#dc3545') ?>">
            <div class="stat-label">Portfolio Health Score</div>
            <div class="stat-value" style="font-size: 2.5rem"><?= number_format($r['health_score'] ?? 0) ?><span style="font-size: 1rem; color: #6c757d">/100</span></div>
            <div class="stat-sub">
                <span class="badge <?= $healthBg ?> <?= $healthText ?>"><?= $healthLabel ?></span>
                <small class="text-muted ms-2">PAR + NPL + Recovery</small>
            </div>
        </div>
    </div>

    <!-- PAR 30 -->
    <div class="col-6 col-xl-3 col-md-6">
        <div class="stat-card" style="border-left: 4px solid <?= strpos($par30Border, 'success') ? '#28a745' : (strpos($par30Border, 'warning') ? '#ffc107' : '#dc3545') ?>">
            <div class="stat-label">PAR 30 (Portfolio at Risk)</div>
            <div class="stat-value <?= $par30Text ?>"><?= number_format($r['par30'] ?? 0, 2) ?>%</div>
            <div class="stat-sub">
                <span class="badge <?= $par30Bg ?> <?= $par30Text ?>">
                    <?= ($r['par30'] ?? 0) <= 3 ? 'Excellent' : (($r['par30'] ?? 0) <= 5 ? 'Acceptable' : 'Warning') ?>
                </span>
                <small class="text-muted ms-2">Target: < 5%</small>
            </div>
        </div>
    </div>

    <!-- NPL Ratio -->
    <div class="col-6 col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-label">NPL Ratio (90+ Days)</div>
            <div class="stat-value"><?= number_format($r['npl_ratio'] ?? 0, 2) ?>%</div>
            <div class="stat-sub">
                <?php if (($r['npl_ratio'] ?? 0) <= 2): ?>
                    <span class="badge bg-success-subtle text-success">Excellent</span>
                <?php elseif (($r['npl_ratio'] ?? 0) <= 5): ?>
                    <span class="badge bg-warning-subtle text-warning">Acceptable</span>
                <?php else: ?>
                    <span class="badge bg-danger-subtle text-danger">Critical</span>
                <?php endif; ?>
                <small class="text-muted ms-2">Target: < 2%</small>
            </div>
        </div>
    </div>

    <!-- Recovery Rate -->
    <div class="col-6 col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-label">Recovery Rate</div>
            <div class="stat-value text-primary"><?= number_format($r['recovery_rate'] ?? 0, 1) ?>%</div>
            <div class="stat-sub">
                <div class="progress" style="height: 8px; margin-top: 8px">
                    <div class="progress-bar bg-primary" style="width: <?= min($r['recovery_rate'] ?? 0, 100) ?>%"></div>
                </div>
                <small class="text-muted">Shs <?= number_format($r['total_repayments'] ?? 0, 0) ?> recovered</small>
            </div>
        </div>
    </div>
</div>

<!-- NEW: Defaulters Analysis Card -->
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Defaulters Analysis (30+ Days Overdue)
                </h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="text-center p-3 bg-light rounded">
                            <div class="fw-bold fs-4 text-danger"><?= number_format($r['defaulter_count'] ?? 0) ?></div>
                            <div class="small text-muted">Defaulters</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-center p-3 bg-light rounded">
                            <div class="fw-bold fs-5 text-danger">Shs <?= number_format($r['total_defaulted_amount'] ?? 0, 0) ?></div>
                            <div class="small text-muted">Total in Default</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-center p-3 bg-light rounded">
                            <div class="fw-bold fs-5 text-warning">Shs <?= number_format($r['defaulted_principal'] ?? 0, 0) ?></div>
                            <div class="small text-muted">Principal at Risk</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-center p-3 bg-light rounded">
                            <div class="fw-bold fs-5" style="color: #F47920">Shs <?= number_format($r['defaulted_interest'] ?? 0, 0) ?></div>
                            <div class="small text-muted">Interest at Risk</div>
                        </div>
                    </div>
                </div>

                <?php if (($r['defaulter_count'] ?? 0) > 0): ?>
                <!-- Defaulters Table with Member Details -->
                <div class="mt-4">
                    <h6 class="fw-semibold mb-3">
                        <i class="bi bi-people-fill me-2"></i>Defaulter Contact List
                        <span class="badge bg-danger ms-2"><?= count($r['defaulters_list'] ?? []) ?> members</span>
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">#</th>
                                    <th>Member</th>
                                    <th>Contact</th>
                                    <th class="text-end">Total Overdue</th>
                                    <th class="text-end">Principal</th>
                                    <th class="text-end">Interest</th>
                                    <th class="text-center">Loans</th>
                                    <th class="text-center">Max Days</th>
                                    <th class="text-center no-print">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (($r['defaulters_list'] ?? []) as $i => $defaulter): ?>
                                <tr>
                                    <td class="ps-3 small text-muted"><?= $i + 1 ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($defaulter['first_name'] . ' ' . $defaulter['last_name']) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($defaulter['member_number']) ?></div>
                                    </td>
                                    <td>
                                        <?php if (!empty($defaulter['phone'])): ?>
                                            <div>
                                                <i class="bi bi-telephone-fill text-primary me-1"></i>
                                                <a href="tel:<?= htmlspecialchars($defaulter['phone']) ?>" class="text-decoration-none">
                                                    <?= htmlspecialchars($defaulter['phone']) ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($defaulter['email'])): ?>
                                            <div class="small">
                                                <i class="bi bi-envelope-fill text-secondary me-1"></i>
                                                <a href="mailto:<?= htmlspecialchars($defaulter['email']) ?>" class="text-decoration-none small">
                                                    <?= htmlspecialchars($defaulter['email']) ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge bg-danger">Shs <?= number_format($defaulter['total_overdue'] ?? 0, 0) ?></span>
                                    </td>
                                    <td class="text-end text-warning">
                                        Shs <?= number_format($defaulter['principal_overdue'] ?? 0, 0) ?>
                                    </td>
                                    <td class="text-end" style="color: #F47920">
                                        Shs <?= number_format($defaulter['interest_overdue'] ?? 0, 0) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?= $defaulter['overdue_loans'] ?? 0 ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-warning text-dark"><?= $defaulter['max_days_overdue'] ?? 0 ?> days</span>
                                    </td>
                                    <td class="text-center no-print">
                                        <?php if (!empty($defaulter['phone'])): ?>
                                            <?php 
                                            $phone = preg_replace('/[^0-9+]/', '', $defaulter['phone']);
                                            if ($phone && substr($phone, 0, 1) !== '+') {
                                                $phone = '+256' . ltrim($phone, '0');
                                            }
                                            $whatsappMsg = urlencode("Hello {$defaulter['first_name']}, this is a reminder about your overdue loan of Shs " . number_format($defaulter['total_overdue'] ?? 0, 0) . ". Please contact us to arrange payment. Thank you.");
                                            ?>
                                            <a href="https://wa.me/<?= $phone ?>?text=<?= $whatsappMsg ?>" 
                                               target="_blank" 
                                               class="btn btn-sm btn-success" 
                                               title="Send WhatsApp reminder">
                                                <i class="bi bi-whatsapp"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="alert alert-warning mt-3 mb-0 d-flex align-items-center">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    <div>
                        <strong>Action Required:</strong> <?= $r['defaulter_count'] ?> member(s) with loans overdue by more than 30 days. 
                        Click WhatsApp buttons to send payment reminders directly.
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- LEVEL 2: Money Flow Overview -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3 col-md-6">
        <div class="stat-card stat-card-warning">
            <div class="stat-label">Total Loaned</div>
            <div class="stat-value" style="font-size: 1.2rem">Shs <?= number_format($r['total_amount_loaned'] ?? 0, 0) ?></div>
            <div class="stat-sub"><?= number_format($r['total_issued'] ?? 0) ?> loans issued</div>
        </div>
    </div>

    <div class="col-6 col-xl-3 col-md-6">
        <div class="stat-card stat-card-danger">
            <div class="stat-label">Outstanding Balance</div>
            <div class="stat-value" style="font-size: 1.2rem">Shs <?= number_format($r['outstanding_balance'] ?? 0, 0) ?></div>
            <div class="stat-sub">
                <?php 
                $outstanding_pct = ($r['total_amount_loaned'] ?? 0) > 0 ? (($r['outstanding_balance'] ?? 0) / ($r['total_amount_loaned'] ?? 0)) * 100 : 0;
                ?>
                <?= number_format($outstanding_pct, 1) ?>% of total
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3 col-md-6">
        <div class="stat-card stat-card-success">
            <div class="stat-label">Collected This Month</div>
            <div class="stat-value" style="font-size: 1.2rem">Shs <?= number_format($r['actual_this_month'] ?? 0, 0) ?></div>
            <div class="stat-sub">
                <?= number_format($r['collection_rate'] ?? 0, 1) ?>% collection rate
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3 col-md-6">
        <div class="stat-card <?= ($r['collection_gap'] ?? 0) > 0 ? 'stat-card-warning' : 'stat-card-success' ?>">
            <div class="stat-label">Expected This Month</div>
            <div class="stat-value" style="font-size: 1.2rem">Shs <?= number_format($r['expected_this_month'] ?? 0, 0) ?></div>
            <div class="stat-sub">
                <?php if (($r['collection_gap'] ?? 0) > 0): ?>
                    <span class="text-danger">Gap: Shs <?= number_format($r['collection_gap'] ?? 0, 0) ?></span>
                <?php else: ?>
                    <span class="text-success">On track!</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tab Navigation -->
<ul class="nav nav-tabs mb-3 no-print" id="loanReportTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button">
            <i class="bi bi-grid-3x3-gap me-1"></i>Overview
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="overdue-tab" data-bs-toggle="tab" data-bs-target="#overdue" type="button">
            <i class="bi bi-exclamation-triangle me-1"></i>Overdue Loans
            <?php if (!empty($r['overdue_loans'])): ?>
                <span class="badge bg-danger ms-1"><?= count($r['overdue_loans']) ?></span>
            <?php endif; ?>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="performers-tab" data-bs-toggle="tab" data-bs-target="#performers" type="button">
            <i class="bi bi-people me-1"></i>Top/Bottom Performers
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="cohort-tab" data-bs-toggle="tab" data-bs-target="#cohort" type="button">
            <i class="bi bi-bar-chart me-1"></i>Cohort Analysis
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="details-tab" data-bs-toggle="tab" data-bs-target="#details" type="button">
            <i class="bi bi-table me-1"></i>All Loans
        </button>
    </li>
</ul>

<!-- Tab Content -->
<div class="tab-content" id="loanReportTabContent">
    
    <!-- OVERVIEW TAB -->
    <div class="tab-pane fade show active" id="overview" role="tabpanel">
        
        <!-- Principal vs Interest + Delinquency Aging -->
        <div class="row g-3 mb-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0 fw-semibold">Principal vs Interest Breakdown</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="principalInterestChart" height="250"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0 fw-semibold">Delinquency Aging</h6>
                    </div>
                    <div class="card-body">
                        <?php $aging = $r['delinquency_aging'] ?? []; ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small">Current</span>
                                <span class="badge bg-success"><?= number_format($aging['current_count'] ?? 0) ?></span>
                            </div>
                            <div class="progress" style="height: 24px">
                                <div class="progress-bar bg-success" style="width: 100%">
                                    <?php $totalInst = ($aging['current_count'] ?? 0) + ($aging['dpd_1_29_count'] ?? 0) + ($aging['dpd_30_59_count'] ?? 0) + ($aging['dpd_60_89_count'] ?? 0) + ($aging['dpd_90_plus_count'] ?? 0); ?>
                                    <?= $totalInst > 0 ? number_format((($aging['current_count'] ?? 0) / $totalInst) * 100, 1) : 0 ?>%
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small">1-29 Days</span>
                                <span class="badge bg-info"><?= number_format($aging['dpd_1_29_count'] ?? 0) ?></span>
                            </div>
                            <div class="progress" style="height: 24px">
                                <div class="progress-bar bg-info" style="width: <?= $totalInst > 0 ? (($aging['dpd_1_29_count'] ?? 0) / $totalInst) * 100 : 0 ?>%">
                                    <?= $totalInst > 0 ? number_format((($aging['dpd_1_29_count'] ?? 0) / $totalInst) * 100, 1) : 0 ?>%
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small">30-59 Days (PAR 30)</span>
                                <span class="badge bg-warning"><?= number_format($aging['dpd_30_59_count'] ?? 0) ?></span>
                            </div>
                            <div class="progress" style="height: 24px">
                                <div class="progress-bar bg-warning" style="width: <?= $totalInst > 0 ? (($aging['dpd_30_59_count'] ?? 0) / $totalInst) * 100 : 0 ?>%">
                                    <?= $totalInst > 0 ? number_format((($aging['dpd_30_59_count'] ?? 0) / $totalInst) * 100, 1) : 0 ?>%
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small">60-89 Days (PAR 60)</span>
                                <span class="badge bg-warning"><?= number_format($aging['dpd_60_89_count'] ?? 0) ?></span>
                            </div>
                            <div class="progress" style="height: 24px">
                                <div class="progress-bar" style="width: <?= $totalInst > 0 ? (($aging['dpd_60_89_count'] ?? 0) / $totalInst) * 100 : 0 ?>%; background-color: #fd7e14">
                                    <?= $totalInst > 0 ? number_format((($aging['dpd_60_89_count'] ?? 0) / $totalInst) * 100, 1) : 0 ?>%
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small">90+ Days (NPL)</span>
                                <span class="badge bg-danger"><?= number_format($aging['dpd_90_plus_count'] ?? 0) ?></span>
                            </div>
                            <div class="progress" style="height: 24px">
                                <div class="progress-bar bg-danger" style="width: <?= $totalInst > 0 ? (($aging['dpd_90_plus_count'] ?? 0) / $totalInst) * 100 : 0 ?>%">
                                    <?= $totalInst > 0 ? number_format((($aging['dpd_90_plus_count'] ?? 0) / $totalInst) * 100, 1) : 0 ?>%
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recovery Trend -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0 fw-semibold">Recovery Trend (Last 6 Months)</h6>
            </div>
            <div class="card-body">
                <canvas id="recoveryTrendChart" height="250"></canvas>
            </div>
        </div>
    </div>

    <!-- OVERDUE LOANS TAB -->
    <div class="tab-pane fade" id="overdue" role="tabpanel">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold">Overdue Loans Details</h6>
                <span class="badge bg-danger"><?= count($r['overdue_loans'] ?? []) ?> loans</span>
            </div>
            <?php if (empty($r['overdue_loans'])): ?>
                <div class="card-body text-center py-5">
                    <i class="bi bi-check-circle text-success" style="font-size: 3rem"></i>
                    <p class="mt-3 fw-semibold">No Overdue Loans!</p>
                    <p class="text-muted">All loans are current. Excellent portfolio health.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">#</th>
                                <th>Loan No.</th>
                                <th>Member</th>
                                <th>Phone</th>
                                <th class="text-end">Loan Amount</th>
                                <th class="text-end">Outstanding</th>
                                <th class="text-end">Overdue Amount</th>
                                <th class="text-center">Days Overdue</th>
                                <th class="text-center">Overdue Installments</th>
                                <th>First Overdue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($r['overdue_loans'] as $i => $loan): ?>
                            <tr>
                                <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                                <td>
                                    <a href="<?= $base ?>?page=loan-view&id=<?= $loan['id'] ?>" class="fw-semibold text-decoration-none small">
                                        <?= htmlspecialchars($loan['loan_number']) ?>
                                    </a>
                                </td>
                                <td class="small"><?= htmlspecialchars($loan['member_name']) ?><br><small class="text-muted"><?= htmlspecialchars($loan['member_number']) ?></small></td>
                                <td class="small"><?= htmlspecialchars($loan['phone'] ?: 'N/A') ?></td>
                                <td class="text-end small">Shs <?= number_format($loan['loan_amount'], 0) ?></td>
                                <td class="text-end small text-danger fw-bold">Shs <?= number_format($loan['outstanding'], 0) ?></td>
                                <td class="text-end small text-danger fw-bold">Shs <?= number_format($loan['overdue_amount'], 0) ?></td>
                                <td class="text-center">
                                    <?php if ($loan['days_overdue'] >= 90): ?>
                                        <span class="badge bg-danger"><?= $loan['days_overdue'] ?> days</span>
                                    <?php elseif ($loan['days_overdue'] >= 60): ?>
                                        <span class="badge" style="background-color: #fd7e14"><?= $loan['days_overdue'] ?> days</span>
                                    <?php elseif ($loan['days_overdue'] >= 30): ?>
                                        <span class="badge bg-warning"><?= $loan['days_overdue'] ?> days</span>
                                    <?php else: ?>
                                        <span class="badge bg-info"><?= $loan['days_overdue'] ?> days</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><span class="badge bg-secondary"><?= $loan['overdue_installments'] ?></span></td>
                                <td class="text-muted small"><?= date('d M Y', strtotime($loan['first_overdue_date'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- PERFORMERS TAB -->
    <div class="tab-pane fade" id="performers" role="tabpanel">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-success-subtle">
                        <h6 class="mb-0 fw-semibold text-success">
                            <i class="bi bi-trophy me-2"></i>Top 10 Best Payers
                        </h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">#</th>
                                    <th>Member</th>
                                    <th class="text-center">Loans</th>
                                    <th class="text-end">Total Paid</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($r['best_payers'])): ?>
                                    <tr><td colspan="5" class="text-center py-4 text-muted">No data available</td></tr>
                                <?php else: ?>
                                    <?php foreach ($r['best_payers'] as $i => $payer): ?>
                                    <tr>
                                        <td class="ps-3 text-muted"><?= $i + 1 ?></td>
                                        <td class="small">
                                            <?= htmlspecialchars($payer['name']) ?><br>
                                            <small class="text-muted"><?= htmlspecialchars($payer['member_number']) ?></small>
                                        </td>
                                        <td class="text-center"><span class="badge bg-primary"><?= $payer['total_loans'] ?></span></td>
                                        <td class="text-end fw-bold text-success small">Shs <?= number_format($payer['total_paid'], 0) ?></td>
                                        <td class="text-center"><span class="badge bg-success">Perfect</span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-danger-subtle">
                        <h6 class="mb-0 fw-semibold text-danger">
                            <i class="bi bi-exclamation-triangle me-2"></i>Top 10 Worst Payers
                        </h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">#</th>
                                    <th>Member</th>
                                    <th class="text-center">Overdue</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-center">Days</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($r['worst_payers'])): ?>
                                    <tr><td colspan="5" class="text-center py-4 text-muted">No data available</td></tr>
                                <?php else: ?>
                                    <?php foreach ($r['worst_payers'] as $i => $payer): ?>
                                    <tr>
                                        <td class="ps-3 text-muted"><?= $i + 1 ?></td>
                                        <td class="small">
                                            <?= htmlspecialchars($payer['name']) ?><br>
                                            <small class="text-muted"><?= htmlspecialchars($payer['member_number']) ?></small>
                                        </td>
                                        <td class="text-center"><span class="badge bg-danger"><?= $payer['overdue_loans'] ?></span></td>
                                        <td class="text-end fw-bold text-danger small">Shs <?= number_format($payer['amount'], 0) ?></td>
                                        <td class="text-center"><span class="badge bg-secondary"><?= $payer['days'] ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- COHORT TAB -->
    <div class="tab-pane fade" id="cohort" role="tabpanel">
        <?php if (!empty($r['cohort_analysis'])): ?>
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0 fw-semibold">Loan Cohort Analysis (By Disbursement Month)</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Month</th>
                            <th class="text-end">Loans Issued</th>
                            <th class="text-end">Amount Disbursed</th>
                            <th class="text-center">Completed</th>
                            <th class="text-center">Still Active</th>
                            <th class="text-end">Recovery Rate</th>
                            <th class="text-end">Avg Days to Complete</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($r['cohort_analysis'] as $cohort): 
                            $recovery_rate = $cohort['total_disbursed'] > 0 
                                ? ($cohort['completed_amount'] / $cohort['total_disbursed']) * 100 
                                : 0;
                            $completion_rate = $cohort['total_loans'] > 0
                                ? ($cohort['completed_count'] / $cohort['total_loans']) * 100
                                : 0;
                        ?>
                        <tr>
                            <td class="ps-3 fw-semibold"><?= htmlspecialchars($cohort['cohort_label']) ?></td>
                            <td class="text-end"><?= number_format($cohort['total_loans']) ?></td>
                            <td class="text-end">Shs <?= number_format($cohort['total_disbursed'], 0) ?></td>
                            <td class="text-center">
                                <span class="badge bg-success-subtle text-success">
                                    <?= number_format($cohort['completed_count']) ?> (<?= number_format($completion_rate, 1) ?>%)
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-warning-subtle text-warning">
                                    <?= number_format($cohort['active_count']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="progress" style="height: 20px; min-width: 100px">
                                    <div class="progress-bar bg-success" role="progressbar" 
                                         style="width: <?= min($recovery_rate, 100) ?>%">
                                        <?= number_format($recovery_rate, 1) ?>%
                                    </div>
                                </div>
                            </td>
                            <td class="text-end text-muted">
                                <?= $cohort['avg_days_to_complete'] ? number_format($cohort['avg_days_to_complete']) . ' days' : 'N/A' ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ALL LOANS TAB -->
    <div class="tab-pane fade" id="details" role="tabpanel">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-semibold">All Loans Register</h6>
                <span class="badge bg-warning-subtle text-warning"><?= count($r['loans']) ?> loans</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="loanTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Loan No.</th>
                            <th>Member</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Outstanding</th>
                            <th>Issue Date</th>
                            <th>Due Date</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($r['loans'])): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">No loans found.</td></tr>
                        <?php else: foreach ($r['loans'] as $i => $l): ?>
                        <tr>
                            <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                            <td>
                                <a href="<?= $base ?>?page=loan-view&id=<?= $l['id'] ?>" class="fw-semibold text-decoration-none small">
                                    <?= htmlspecialchars($l['loan_number']) ?>
                                </a>
                            </td>
                            <td class="fw-semibold small"><?= htmlspecialchars($l['first_name'] . ' ' . $l['last_name']) ?></td>
                            <td class="text-end small">Shs <?= number_format($l['loan_amount'], 0) ?></td>
                            <td class="text-end fw-bold <?= $l['outstanding'] > 0 ? 'text-danger' : 'text-success' ?> small">
                                Shs <?= number_format($l['outstanding'], 0) ?>
                            </td>
                            <td class="text-muted small"><?= date('d M Y', strtotime($l['issue_date'])) ?></td>
                            <td class="text-muted small"><?= date('d M Y', strtotime($l['due_date'])) ?></td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?= match($l['status']){
                                    'active' => 'bg-success-subtle text-success',
                                    'overdue' => 'bg-danger-subtle text-danger',
                                    'completed' => 'bg-primary-subtle text-primary',
                                    default => 'bg-secondary-subtle text-secondary'
                                } ?>"><?= ucfirst($l['status']) ?></span>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function exportTable(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    let csv = [];
    table.querySelectorAll('tr').forEach(row => {
        let rowData = [];
        row.querySelectorAll('td, th').forEach(col => rowData.push('"' + col.innerText.replace(/"/g, '""') + '"'));
        csv.push(rowData.join(','));
    });
    const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = filename + '_' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
}
</script>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Principal vs Interest Breakdown - Donut Chart
const principalInterestCtx = document.getElementById('principalInterestChart');
if (principalInterestCtx) {
    new Chart(principalInterestCtx, {
        type: 'doughnut',
        data: {
            labels: ['Principal Recovered', 'Interest Recovered', 'Principal Outstanding', 'Interest Outstanding'],
            datasets: [{
                data: [
                    <?= $r['principal_recovered'] ?? 0 ?>,
                    <?= $r['interest_recovered'] ?? 0 ?>,
                    <?= $r['total_principal_outstanding'] ?? 0 ?>,
                    <?= $r['total_interest_outstanding'] ?? 0 ?>
                ],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(23, 162, 184, 0.8)',
                    'rgba(255, 193, 7, 0.8)',
                    'rgba(220, 53, 69, 0.8)'
                ],
                borderColor: [
                    'rgba(40, 167, 69, 1)',
                    'rgba(23, 162, 184, 1)',
                    'rgba(255, 193, 7, 1)',
                    'rgba(220, 53, 69, 1)'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 15, font: { size: 12 } }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': Shs ' + context.parsed.toLocaleString('en-US', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 0
                            });
                        }
                    }
                }
            }
        }
    });
}

// Recovery Trend - Line Chart
const recoveryTrendCtx = document.getElementById('recoveryTrendChart');
if (recoveryTrendCtx) {
    const trendData = <?= json_encode($r['recovery_trend'] ?? []) ?>;
    new Chart(recoveryTrendCtx, {
        type: 'line',
        data: {
            labels: trendData.map(item => item.month_label),
            datasets: [
                {
                    label: 'Principal Collected',
                    data: trendData.map(item => parseFloat(item.principal_collected)),
                    borderColor: 'rgba(40, 167, 69, 1)',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                },
                {
                    label: 'Interest Collected',
                    data: trendData.map(item => parseFloat(item.interest_collected)),
                    borderColor: 'rgba(23, 162, 184, 1)',
                    backgroundColor: 'rgba(23, 162, 184, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 15, font: { size: 12 } }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': Shs ' + context.parsed.y.toLocaleString('en-US', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 0
                            });
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Shs ' + value.toLocaleString('en-US', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 0
                            });
                        }
                    }
                }
            }
        }
    });
}
</script>

<style>
@media print {
    .no-print { display: none !important; }
    .card { box-shadow: none; border: 1px solid #dee2e6; page-break-inside: avoid; }
    .tab-content > .tab-pane { display: block !important; opacity: 1 !important; }
}

.nav-tabs .nav-link {
    color: #495057;
    border: none;
    border-bottom: 3px solid transparent;
    padding: 0.75rem 1.25rem;
}

.nav-tabs .nav-link:hover {
    border-bottom-color: #dee2e6;
}

.nav-tabs .nav-link.active {
    color: #0d6efd;
    border-bottom-color: #0d6efd;
    background: none;
}
</style>
