<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <h2>Early Settlement Details</h2>

            <?php if ($isExpired && $settlement['status'] === 'approved'): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle"></i> This settlement approval has expired (<?= date('d M Y H:i', strtotime($settlement['approval_expires_at'])) ?>).
                </div>
            <?php endif; ?>

            <div class="card mt-3">
                <div class="card-header">
                    <h5>Settlement ID: <?= $settlement['id'] ?> 
                        <span class="badge bg-<?= 
                            $settlement['status'] === 'completed' ? 'success' : 
                            ($settlement['status'] === 'approved' ? 'primary' : 
                            ($settlement['status'] === 'pending_approval' ? 'warning' : 'secondary'))
                        ?>"><?= htmlspecialchars($settlement['status']) ?></span>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Loan:</strong> <?= htmlspecialchars($loan['loan_number']) ?></p>
                            <p><strong>Member:</strong> <?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?></p>
                            <p><strong>Quotation Date:</strong> <?= date('d M Y', strtotime($settlement['quotation_date'])) ?></p>
                            <p><strong>Months Active:</strong> <?= $settlement['months_active'] ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Principal Outstanding:</strong> UGX <?= number_format($settlement['principal_outstanding'], 2) ?></p>
                            <p><strong>Interest Remaining:</strong> UGX <?= number_format($settlement['interest_remaining'], 2) ?></p>
                            <p><strong>Interest Waived:</strong> UGX <?= number_format($settlement['interest_waived'], 2) ?></p>
                            <p><strong>Penalties Due:</strong> UGX <?= number_format($settlement['penalties_due'], 2) ?></p>
                        </div>
                    </div>
                    <hr>
                    <h4>Total Settlement Amount: <span class="text-primary">UGX <?= number_format($settlement['total_settlement_amount'], 2) ?></span></h4>

                    <?php if ($settlement['status'] === 'pending_approval' && Session::hasRole(['treasurer', 'admin'])): ?>
                        <hr>
                        <form method="POST" action="<?= APP_URL ?>/index.php?page=early-settlement-approve" class="d-inline">
                            <input type="hidden" name="settlement_id" value="<?= $settlement['id'] ?>">
                            <button type="submit" class="btn btn-success">Approve</button>
                        </form>
                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">Reject</button>
                    <?php endif; ?>

                    <?php if ($settlement['status'] === 'approved' && !$isExpired && Session::hasRole(['cashier', 'treasurer', 'admin'])): ?>
                        <hr>
                        <a href="<?= APP_URL ?>/index.php?page=early-settlement-payment&id=<?= $settlement['id'] ?>" class="btn btn-primary">
                            <i class="bi bi-cash"></i> Record Payment
                        </a>
                        <p class="mt-2 text-muted">Valid until: <?= date('d M Y H:i', strtotime($settlement['approval_expires_at'])) ?></p>
                    <?php endif; ?>

                    <?php if ($settlement['status'] === 'completed'): ?>
                        <div class="alert alert-success mt-3">
                            <i class="bi bi-check-circle"></i> Settlement completed on <?= date('d M Y', strtotime($settlement['completion_date'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-3">
                <a href="<?= APP_URL ?>/index.php?page=loan-view&id=<?= $loan['id'] ?>" class="btn btn-secondary">Back to Loan</a>
            </div>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= APP_URL ?>/index.php?page=early-settlement-reject">
                <div class="modal-header">
                    <h5 class="modal-title">Reject Settlement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="settlement_id" value="<?= $settlement['id'] ?>">
                    <div class="mb-3">
                        <label for="rejection_reason" class="form-label">Reason for Rejection</label>
                        <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject Settlement</button>
                </div>
            </form>
        </div>
    </div>
</div>
