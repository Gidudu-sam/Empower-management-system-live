<?php
/**
 * Journal Entry Detail View
 * Show complete double-entry with drill-down capabilities
 */

$base = APP_URL . '/index.php';
$icon = 'bi-journal-text text-primary';
$title = $entry['entry_number'];
$subtitle = htmlspecialchars($entry['description']);

// Check if can reverse (System Admin or Treasurer only)
$canShowReverseButton = Session::hasRole(['admin', 'system_admin', 'treasurer']) 
                        && empty($entry['is_reversed']) 
                        && empty($entry['reverses_entry_id']);

$cta = '';
if ($canShowReverseButton) {
    $cta .= '<a href="' . $base . '?page=journal-reverse-confirm&id=' . $entry['id'] . '" class="btn btn-danger btn-sm"><i class="bi bi-arrow-counterclockwise me-1"></i>Reverse Entry</a>';
}
$cta .= '<a href="' . $base . '?page=journal-entries" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to List</a>';

require VIEW_PATH . '/layouts/page-title.php';

// Calculate totals
$totalDebits = array_sum(array_column($lines, 'debit'));
$totalCredits = array_sum(array_column($lines, 'credit'));
$isBalanced = abs($totalDebits - $totalCredits) < 0.01;

// Split lines into debits and credits
$debitLines = array_filter($lines, fn($line) => $line['debit'] > 0);
$creditLines = array_filter($lines, fn($line) => $line['credit'] > 0);
?>

<style>
.detail-label { font-size: 0.75rem; color: #6c757d; text-transform: uppercase; letter-spacing: 0.05em; }
.detail-value { font-size: 0.95rem; font-weight: 600; color: #212529; }
.t-account { background: #f8f9fa; border: 2px solid #dee2e6; border-radius: 0.5rem; }
.t-account-header { background: #e9ecef; padding: 0.75rem; font-weight: 700; border-bottom: 2px solid #dee2e6; }
.t-account-line { padding: 0.5rem 0.75rem; border-bottom: 1px solid #e9ecef; }
.t-account-line:last-child { border-bottom: none; }
.t-account-total { background: #dee2e6; padding: 0.75rem; font-weight: 700; border-top: 2px solid #adb5bd; }
.account-link { text-decoration: none; color: #0d6efd; }
.account-link:hover { text-decoration: underline; }
.balanced-badge { font-size: 0.875rem; }
</style>

<!-- Entry Details -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header py-2">
                <h6 class="mb-0 fw-semibold small"><i class="bi bi-info-circle me-2"></i>Entry Information</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="detail-label">Entry Number</div>
                        <div class="detail-value"><code><?= htmlspecialchars($entry['entry_number']) ?></code></div>
                    </div>
                    <div class="col-md-4">
                        <div class="detail-label">Entry Date</div>
                        <div class="detail-value"><?= date('d M Y', strtotime($entry['entry_date'])) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="detail-label">Status</div>
                        <div class="detail-value">
                            <?php if ($isBalanced): ?>
                                <span class="badge bg-success balanced-badge">
                                    <i class="bi bi-check-circle me-1"></i>Balanced
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger balanced-badge">
                                    <i class="bi bi-exclamation-triangle me-1"></i>Unbalanced
                                </span>
                            <?php endif; ?>
                            
                            <?php if (!empty($entry['is_reversed'])): ?>
                                <span class="badge bg-warning text-dark balanced-badge ms-1">
                                    <i class="bi bi-x-circle me-1"></i>Reversed
                                </span>
                            <?php endif; ?>
                            
                            <?php if (!empty($entry['reverses_entry_id'])): ?>
                                <span class="badge bg-info balanced-badge ms-1">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reversal
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="detail-label">Description</div>
                        <div class="detail-value"><?= htmlspecialchars($entry['description']) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header py-2">
                <h6 class="mb-0 fw-semibold small"><i class="bi bi-tag me-2"></i>Source Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="detail-label">Module</div>
                        <div class="detail-value">
                            <?php
                            $module = $entry['source_module'] ?? 'Manual';
                            $colors = [
                                'loans' => 'primary',
                                'insurance' => 'success',
                                'savings' => 'info',
                                'reversal' => 'danger',
                                'manual' => 'warning',
                            ];
                            $color = $colors[strtolower($module)] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?= $color ?>">
                                <?= htmlspecialchars(ucfirst($module)) ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="detail-label">Reference Type</div>
                        <div class="detail-value"><?= htmlspecialchars($entry['source_reference_type'] ?? 'N/A') ?></div>
                    </div>
                    <?php if (!empty($entry['source_reference_id'])): ?>
                    <div class="col-12">
                        <div class="detail-label">Reference ID</div>
                        <div class="detail-value">
                            <?php if ($entry['source_module'] === 'loans' && $entry['source_reference_type'] === 'disbursement'): ?>
                                <a href="<?= $base ?>?page=loan-view&id=<?= $entry['source_reference_id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-box-arrow-up-right me-1"></i>View Loan #<?= $entry['source_reference_id'] ?>
                                </a>
                            <?php else: ?>
                                #<?= $entry['source_reference_id'] ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="col-12">
                        <div class="detail-label">Created By</div>
                        <div class="detail-value">
                            <?php if (!empty($entry['created_by'])): ?>
                                User ID: <?= $entry['created_by'] ?>
                            <?php else: ?>
                                System
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($entry['is_reversed']) || !empty($entry['reverses_entry_id'])): ?>
<!-- Reversal Information -->
<div class="card mt-3 border-warning">
    <div class="card-header bg-warning bg-opacity-10 py-2">
        <h6 class="mb-0 fw-semibold small">
            <i class="bi bi-exclamation-triangle me-2"></i>Reversal Information
        </h6>
    </div>
    <div class="card-body">
        <?php if (!empty($entry['is_reversed'])): ?>
            <!-- This entry has been reversed -->
            <div class="alert alert-warning mb-0">
                <div class="d-flex align-items-start">
                    <i class="bi bi-x-circle-fill fs-4 me-3 mt-1"></i>
                    <div class="flex-grow-1">
                        <h6 class="alert-heading mb-2">This Entry Has Been Reversed</h6>
                        <div class="row g-2 small">
                            <div class="col-md-6">
                                <strong>Reversed By:</strong> User ID <?= htmlspecialchars($entry['reversed_by']) ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Reversed On:</strong> <?= date('d M Y H:i', strtotime($entry['reversed_at'])) ?>
                            </div>
                            <div class="col-12">
                                <strong>Reason:</strong><br>
                                <?= nl2br(htmlspecialchars($entry['reversal_reason'])) ?>
                            </div>
                            <?php if (!empty($entry['reversed_by_entry_id'])): ?>
                            <div class="col-12 mt-2">
                                <a href="<?= $base ?>?page=journal-view&id=<?= $entry['reversed_by_entry_id'] ?>" 
                                   class="btn btn-sm btn-outline-warning">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>View Reversal Entry
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($entry['reverses_entry_id'])): ?>
            <!-- This is a reversal entry -->
            <div class="alert alert-info mb-0">
                <div class="d-flex align-items-start">
                    <i class="bi bi-arrow-counterclockwise fs-4 me-3 mt-1"></i>
                    <div class="flex-grow-1">
                        <h6 class="alert-heading mb-2">This is a Reversal Entry</h6>
                        <p class="mb-2 small">This entry reverses a previously posted journal entry.</p>
                        <div class="row g-2 small">
                            <div class="col-12">
                                <strong>Reversal Reason:</strong><br>
                                <?= nl2br(htmlspecialchars($entry['reversal_reason'])) ?>
                            </div>
                            <div class="col-12 mt-2">
                                <a href="<?= $base ?>?page=journal-view&id=<?= $entry['reverses_entry_id'] ?>" 
                                   class="btn btn-sm btn-outline-info">
                                    <i class="bi bi-box-arrow-up-right me-1"></i>View Original Entry
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- T-Account View -->
<div class="card">
    <div class="card-header py-2">
        <h6 class="mb-0 fw-semibold small"><i class="bi bi-columns-gap me-2"></i>Journal Entry Lines (T-Account View)</h6>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <!-- Debit Side -->
            <div class="col-md-6">
                <div class="t-account">
                    <div class="t-account-header">
                        <i class="bi bi-arrow-left-circle me-2"></i>DEBITS
                    </div>
                    <?php if (empty($debitLines)): ?>
                        <div class="t-account-line text-muted text-center">No debits</div>
                    <?php else: ?>
                        <?php foreach ($debitLines as $line): ?>
                        <div class="t-account-line">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <a href="<?= $base ?>?page=journal-account-ledger&account_id=<?= $line['account_id'] ?>" class="account-link">
                                        <strong><?= htmlspecialchars($line['account_number']) ?></strong>
                                        <?= htmlspecialchars($line['account_name']) ?>
                                    </a>
                                    <?php if ($line['description']): ?>
                                        <div class="small text-muted"><?= htmlspecialchars($line['description']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="text-end ms-3">
                                    <strong>Shs <?= number_format($line['debit'], 2) ?></strong>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <div class="t-account-total">
                            <div class="d-flex justify-content-between">
                                <span>TOTAL DEBITS</span>
                                <span>Shs <?= number_format($totalDebits, 2) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Credit Side -->
            <div class="col-md-6">
                <div class="t-account">
                    <div class="t-account-header">
                        <i class="bi bi-arrow-right-circle me-2"></i>CREDITS
                    </div>
                    <?php if (empty($creditLines)): ?>
                        <div class="t-account-line text-muted text-center">No credits</div>
                    <?php else: ?>
                        <?php foreach ($creditLines as $line): ?>
                        <div class="t-account-line">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <a href="<?= $base ?>?page=journal-account-ledger&account_id=<?= $line['account_id'] ?>" class="account-link">
                                        <strong><?= htmlspecialchars($line['account_number']) ?></strong>
                                        <?= htmlspecialchars($line['account_name']) ?>
                                    </a>
                                    <?php if ($line['description']): ?>
                                        <div class="small text-muted"><?= htmlspecialchars($line['description']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="text-end ms-3">
                                    <strong>Shs <?= number_format($line['credit'], 2) ?></strong>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <div class="t-account-total">
                            <div class="d-flex justify-content-between">
                                <span>TOTAL CREDITS</span>
                                <span>Shs <?= number_format($totalCredits, 2) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Balance Verification -->
        <div class="mt-3 p-3 <?= $isBalanced ? 'bg-success' : 'bg-danger' ?> bg-opacity-10 rounded">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <?php if ($isBalanced): ?>
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        <strong class="text-success">Entry is balanced</strong>
                        <span class="text-muted ms-2">(Debits = Credits)</span>
                    <?php else: ?>
                        <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                        <strong class="text-danger">Entry is NOT balanced</strong>
                        <span class="text-muted ms-2">(Difference: Shs <?= number_format(abs($totalDebits - $totalCredits), 2) ?>)</span>
                    <?php endif; ?>
                </div>
                <div class="text-end">
                    <div class="small text-muted">Total Amount</div>
                    <div class="h5 mb-0">Shs <?= number_format(max($totalDebits, $totalCredits), 2) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
