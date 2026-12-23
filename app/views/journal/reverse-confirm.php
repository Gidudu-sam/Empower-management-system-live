<?php
/**
 * Journal Entry Reversal Confirmation
 * System Admin & Treasurer only
 */

$base = APP_URL . '/index.php';
$icon = 'bi-arrow-counterclockwise text-danger';
$title = 'Reverse Journal Entry';
$subtitle = 'Create reversal entry';
$cta = '<a href="' . $base . '?page=journal-view&id=' . $entry['id'] . '" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Cancel</a>';

require VIEW_PATH . '/layouts/page-title.php';

// Calculate totals
$totalDebits = array_sum(array_column($lines, 'debit'));
$totalCredits = array_sum(array_column($lines, 'credit'));
?>

<style>
.reversal-preview { background: #fff3cd; border: 2px solid #ffc107; border-radius: 0.5rem; padding: 1.5rem; }
.original-entry { background: #f8f9fa; border: 2px solid #dee2e6; border-radius: 0.5rem; padding: 1rem; }
.line-item { padding: 0.5rem; border-bottom: 1px solid #e9ecef; }
.line-item:last-child { border-bottom: none; }
.warning-box { background: #f8d7da; border: 2px solid #dc3545; border-radius: 0.5rem; padding: 1rem; color: #721c24; }
</style>

<?php if (!$canReverse['can_reverse']): ?>
    <!-- Cannot Reverse -->
    <div class="alert alert-danger d-flex align-items-start gap-2">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1 fs-4"></i>
        <div>
            <h5 class="mb-1">Cannot Reverse This Entry</h5>
            <p class="mb-0"><strong>Reason:</strong> <?= htmlspecialchars($canReverse['reason']) ?></p>
        </div>
    </div>

    <div class="text-center mt-4">
        <a href="<?= $base ?>?page=journal-view&id=<?= $entry['id'] ?>" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back to Entry
        </a>
    </div>

<?php else: ?>
    <!-- Can Reverse -->
    
    <!-- Warning Box -->
    <div class="warning-box mb-4">
        <div class="d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-triangle-fill fs-3 flex-shrink-0"></i>
            <div>
                <h5 class="mb-2">⚠️ Important Warning</h5>
                <ul class="mb-0">
                    <li>This will create a NEW journal entry that reverses this transaction</li>
                    <li>All debits will become credits and vice versa</li>
                    <li>The original entry will be marked as "Reversed" but NOT deleted</li>
                    <li>This action CANNOT be undone</li>
                    <li>Both entries will remain in the system for audit purposes</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Original Entry -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-secondary text-white py-2">
                    <h6 class="mb-0"><i class="bi bi-file-text me-2"></i>Original Entry (Will be marked as reversed)</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="small text-muted">Entry Number</div>
                        <div class="fw-bold"><?= htmlspecialchars($entry['entry_number']) ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="small text-muted">Date</div>
                        <div><?= date('d M Y', strtotime($entry['entry_date'])) ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="small text-muted">Description</div>
                        <div><?= htmlspecialchars($entry['description']) ?></div>
                    </div>
                    
                    <hr>
                    
                    <div class="small text-muted mb-2">Lines:</div>
                    <?php foreach ($lines as $line): ?>
                        <div class="line-item">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <strong><?= htmlspecialchars($line['account_name']) ?></strong>
                                </div>
                                <div>
                                    <?php if ($line['debit'] > 0): ?>
                                        <span class="badge bg-danger">DR Shs <?= number_format($line['debit'], 2) ?></span>
                                    <?php endif; ?>
                                    <?php if ($line['credit'] > 0): ?>
                                        <span class="badge bg-success">CR Shs <?= number_format($line['credit'], 2) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="mt-3 p-2 bg-light rounded">
                        <div class="d-flex justify-content-between">
                            <strong>Total:</strong>
                            <strong>Shs <?= number_format(max($totalDebits, $totalCredits), 2) ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reversal Preview -->
        <div class="col-md-6 mb-4">
            <div class="card border-warning">
                <div class="card-header bg-warning py-2">
                    <h6 class="mb-0"><i class="bi bi-arrow-counterclockwise me-2"></i>NEW Reversal Entry (Will be created)</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="small text-muted">Entry Number</div>
                        <div class="fw-bold">Will be auto-generated</div>
                    </div>
                    <div class="mb-3">
                        <div class="small text-muted">Date</div>
                        <div><?= date('d M Y') ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="small text-muted">Description</div>
                        <div>Reversal of <?= htmlspecialchars($entry['entry_number']) ?> — [Your Reason]</div>
                    </div>
                    
                    <hr>
                    
                    <div class="small text-muted mb-2">Lines (Debits ↔ Credits Swapped):</div>
                    <?php foreach ($lines as $line): ?>
                        <div class="line-item">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <strong><?= htmlspecialchars($line['account_name']) ?></strong>
                                </div>
                                <div>
                                    <?php if ($line['credit'] > 0): ?>
                                        <span class="badge bg-danger">DR Shs <?= number_format($line['credit'], 2) ?></span>
                                    <?php endif; ?>
                                    <?php if ($line['debit'] > 0): ?>
                                        <span class="badge bg-success">CR Shs <?= number_format($line['debit'], 2) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="mt-3 p-2 bg-light rounded">
                        <div class="d-flex justify-content-between">
                            <strong>Total:</strong>
                            <strong>Shs <?= number_format(max($totalDebits, $totalCredits), 2) ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reversal Form -->
    <div class="card border-danger">
        <div class="card-header bg-danger text-white py-2">
            <h6 class="mb-0"><i class="bi bi-exclamation-octagon me-2"></i>Confirm Reversal</h6>
        </div>
        <div class="card-body">
            <form method="POST" action="<?= $base ?>?page=journal-reverse-process" id="reversalForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="entry_id" value="<?= $entry['id'] ?>">
                
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Reason for Reversal <span class="text-danger">*</span>
                        <span class="text-muted small">(Minimum 10 characters)</span>
                    </label>
                    <textarea name="reason" class="form-control" rows="4" required minlength="10" 
                              placeholder="Example: Loan was deleted due to incorrect data entry. Need to reverse all associated journal entries including insurance charges."></textarea>
                    <div class="form-text">
                        Be specific. This will be recorded in the audit trail and shown to auditors.
                    </div>
                </div>

                <div class="alert alert-warning d-flex align-items-start gap-2 mb-3">
                    <i class="bi bi-info-circle-fill flex-shrink-0 mt-1"></i>
                    <div class="small">
                        By clicking "Confirm Reversal" below, you acknowledge that:
                        <ul class="mb-0 mt-2">
                            <li>You have the authority to reverse this entry</li>
                            <li>This action is necessary and appropriate</li>
                            <li>This will create a permanent reversal in the general ledger</li>
                            <li>Both entries will remain visible for audit purposes</li>
                        </ul>
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-end">
                    <a href="<?= $base ?>?page=journal-view&id=<?= $entry['id'] ?>" class="btn btn-secondary">
                        <i class="bi bi-x-circle me-1"></i>Cancel
                    </a>
                    <button type="submit" class="btn btn-danger" id="confirmBtn">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Confirm Reversal
                    </button>
                </div>
            </form>
        </div>
    </div>

<?php endif; ?>

<script>
document.getElementById('reversalForm')?.addEventListener('submit', function(e) {
    const reason = document.querySelector('[name="reason"]').value.trim();
    
    if (reason.length < 10) {
        e.preventDefault();
        alert('Reversal reason must be at least 10 characters.');
        return false;
    }
    
    if (!confirm('⚠️ FINAL CONFIRMATION\n\nAre you absolutely sure you want to reverse this journal entry?\n\nThis will:\n- Create a new reversal entry\n- Mark the original as reversed\n- Cannot be undone\n\nClick OK to proceed, Cancel to abort.')) {
        e.preventDefault();
        return false;
    }
    
    // Disable button to prevent double-submit
    document.getElementById('confirmBtn').disabled = true;
    document.getElementById('confirmBtn').innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Processing...';
});
</script>
