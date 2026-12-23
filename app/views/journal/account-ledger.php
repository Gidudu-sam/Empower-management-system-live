<?php
/**
 * Account Ledger View
 * Show all transactions for a specific account with running balance
 */

$base = APP_URL . '/index.php';
$icon = 'bi-book text-info';
$title = 'Account Ledger';
$subtitle = $account['account_number'] . ' - ' . $account['account_name'];
$cta = '<a href="' . $base . '?page=journal-export-ledger-csv&account_id=' . $account['id'] . '&' . http_build_query($filters) . '" class="btn btn-outline-success btn-sm"><i class="bi bi-download me-1"></i>Export CSV</a>'
     . '<a href="' . $base . '?page=journal-entries" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>';

require VIEW_PATH . '/layouts/page-title.php';

// Calculate closing balance
$runningBalance = $openingBalance;
foreach ($transactions as $txn) {
    $runningBalance += ($txn['credit'] - $txn['debit']);
}
$closingBalance = $runningBalance;
?>

<style>
.balance-card { border-left: 4px solid #0d6efd; }
.ledger-row { font-size: 0.85rem; }
.ledger-row:hover { background-color: #f8f9fa; }
.amount-col { font-family: 'Courier New', monospace; }
.balance-col { font-weight: 700; color: #0d6efd; }
</style>

<!-- Period and Balance Summary -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card balance-card">
            <div class="card-body">
                <div class="small text-muted mb-1">OPENING BALANCE</div>
                <div class="h4 mb-0">Shs <?= number_format($openingBalance, 2) ?></div>
                <div class="small text-muted">as of <?= date('d M Y', strtotime($filters['date_from'])) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card balance-card" style="border-left-color: #198754;">
            <div class="card-body">
                <div class="small text-muted mb-1">CLOSING BALANCE</div>
                <div class="h4 mb-0">Shs <?= number_format($closingBalance, 2) ?></div>
                <div class="small text-muted">as of <?= date('d M Y', strtotime($filters['date_to'])) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card balance-card" style="border-left-color: #6c757d;">
            <div class="card-body">
                <div class="small text-muted mb-1">NET CHANGE</div>
                <div class="h4 mb-0 <?= ($closingBalance - $openingBalance) >= 0 ? 'text-success' : 'text-danger' ?>">
                    <?= ($closingBalance - $openingBalance) >= 0 ? '+' : '' ?>Shs <?= number_format($closingBalance - $openingBalance, 2) ?>
                </div>
                <div class="small text-muted"><?= count($transactions) ?> transactions</div>
            </div>
        </div>
    </div>
</div>

<!-- Account Information -->
<div class="card mb-4">
    <div class="card-header py-2">
        <h6 class="mb-0 fw-semibold small"><i class="bi bi-info-circle me-2"></i>Account Information</h6>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="small text-muted">Account Number</div>
                <div class="fw-semibold"><?= htmlspecialchars($account['account_number']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="small text-muted">Account Name</div>
                <div class="fw-semibold"><?= htmlspecialchars($account['account_name']) ?></div>
            </div>
            <div class="col-md-3">
                <div class="small text-muted">Account Type</div>
                <div class="fw-semibold"><?= htmlspecialchars(ucfirst($account['account_type'] ?? 'N/A')) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card mb-4">
    <div class="card-header py-2">
        <h6 class="mb-0 fw-semibold small"><i class="bi bi-calendar-range me-2"></i>Period Filter</h6>
    </div>
    <div class="card-body">
        <form method="GET" action="<?= $base ?>" class="row g-3">
            <input type="hidden" name="page" value="journal-account-ledger">
            <input type="hidden" name="account_id" value="<?= $account['id'] ?>">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">From Date</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_from']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">To Date</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_to']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">&nbsp;</label>
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-funnel me-1"></i>Apply Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Ledger Transactions -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center py-2">
        <h6 class="mb-0 fw-semibold small">
            <i class="bi bi-list-ul me-2"></i>Transactions
            <span class="badge bg-primary ms-2"><?= count($transactions) ?></span>
        </h6>
        <div class="small text-muted">
            <?= date('d M Y', strtotime($filters['date_from'])) ?> - <?= date('d M Y', strtotime($filters['date_to'])) ?>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($transactions)): ?>
            <div class="p-4 text-center text-muted">
                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                <p class="mb-0">No transactions found for this period.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead class="table-light">
                        <tr style="font-size:0.75rem;">
                            <th style="width:90px;">Date</th>
                            <th style="width:120px;">Entry #</th>
                            <th>Description</th>
                            <th class="text-end" style="width:120px;">Debit</th>
                            <th class="text-end" style="width:120px;">Credit</th>
                            <th class="text-end" style="width:140px;">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Opening Balance Row -->
                        <tr class="table-active">
                            <td colspan="3" class="fw-semibold">Opening Balance</td>
                            <td></td>
                            <td></td>
                            <td class="text-end balance-col amount-col">
                                Shs <?= number_format($openingBalance, 2) ?>
                            </td>
                        </tr>
                        
                        <!-- Transaction Rows -->
                        <?php 
                        $runningBalance = $openingBalance;
                        foreach ($transactions as $txn): 
                            $runningBalance += ($txn['credit'] - $txn['debit']);
                        ?>
                        <tr class="ledger-row">
                            <td><?= date('d M Y', strtotime($txn['entry_date'])) ?></td>
                            <td>
                                <a href="<?= $base ?>?page=journal-view&id=<?= $txn['entry_id'] ?>" class="text-decoration-none">
                                    <code><?= htmlspecialchars($txn['entry_number']) ?></code>
                                </a>
                            </td>
                            <td>
                                <?= htmlspecialchars(substr($txn['description'], 0, 50)) ?>
                                <?= strlen($txn['description']) > 50 ? '...' : '' ?>
                                <?php if ($txn['source_module']): ?>
                                    <span class="badge bg-secondary" style="font-size:0.65rem;">
                                        <?= htmlspecialchars($txn['source_module']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end amount-col">
                                <?= $txn['debit'] > 0 ? 'Shs ' . number_format($txn['debit'], 2) : '' ?>
                            </td>
                            <td class="text-end amount-col">
                                <?= $txn['credit'] > 0 ? 'Shs ' . number_format($txn['credit'], 2) : '' ?>
                            </td>
                            <td class="text-end balance-col amount-col">
                                Shs <?= number_format($runningBalance, 2) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <!-- Closing Balance Row -->
                        <tr class="table-active fw-bold">
                            <td colspan="3" class="fw-semibold">Closing Balance</td>
                            <td class="text-end amount-col">
                                Shs <?= number_format(array_sum(array_column($transactions, 'debit')), 2) ?>
                            </td>
                            <td class="text-end amount-col">
                                Shs <?= number_format(array_sum(array_column($transactions, 'credit')), 2) ?>
                            </td>
                            <td class="text-end balance-col amount-col">
                                Shs <?= number_format($closingBalance, 2) ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
