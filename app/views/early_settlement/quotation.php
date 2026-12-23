<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Early Settlement Quotation</h2>
                <a href="<?= APP_URL ?>/index.php?page=early-settlement-request&loan_id=<?= $loan['id'] ?>" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Settlement Breakdown</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Loan Details</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Loan Number:</strong></td>
                                    <td><?= htmlspecialchars($loan['loan_number']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Member:</strong></td>
                                    <td><?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Disbursement Date:</strong></td>
                                    <td><?= date('d M Y', strtotime($loan['disbursement_date'])) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Settlement Date:</strong></td>
                                    <td class="fw-bold"><?= date('d M Y', strtotime($settlementDate)) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Months Active:</strong></td>
                                    <td class="fw-bold"><?= $calculation['months_active'] ?> of <?= $loan['loan_period_months'] ?> months</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Principal</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Original Principal:</strong></td>
                                    <td>UGX <?= number_format($calculation['original_principal'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Principal Paid:</strong></td>
                                    <td class="text-success">-UGX <?= number_format($calculation['original_principal'] - $calculation['principal_outstanding'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Principal Outstanding:</strong></td>
                                    <td class="fw-bold text-danger">UGX <?= number_format($calculation['principal_outstanding'], 2) ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Interest</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Total Contractual Interest:</strong></td>
                                    <td>UGX <?= number_format($calculation['total_contractual_interest'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Interest Due (<?= $calculation['months_active'] ?> months):</strong></td>
                                    <td>UGX <?= number_format($calculation['interest_due_for_period'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Interest Paid:</strong></td>
                                    <td class="text-success">-UGX <?= number_format($calculation['interest_already_paid'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Interest Remaining:</strong></td>
                                    <td class="fw-bold text-danger">UGX <?= number_format($calculation['interest_remaining'], 2) ?></td>
                                </tr>
                                <tr class="table-active">
                                    <td><strong>Interest Waived:</strong></td>
                                    <td class="fw-bold text-primary">UGX <?= number_format($calculation['interest_waived'], 2) ?></td>
                                </tr>
                            </table>
                            <small class="text-muted">
                                <i class="bi bi-info-circle"></i> Interest waived represents future interest for months not reached. 
                                This amount will not be charged.
                            </small>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Penalties</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Outstanding Penalties:</strong></td>
                                    <td class="fw-bold <?= $calculation['penalties_due'] > 0 ? 'text-danger' : '' ?>">
                                        UGX <?= number_format($calculation['penalties_due'], 2) ?>
                                    </td>
                                </tr>
                            </table>

                            <div class="mt-4 p-3 bg-light border rounded">
                                <h5 class="mb-3">Total Settlement Amount</h5>
                                <div class="display-6 fw-bold text-primary">
                                    UGX <?= number_format($calculation['total_settlement_amount'], 2) ?>
                                </div>
                                <hr>
                                <small class="text-muted">
                                    Principal Outstanding + Interest Remaining + Penalties
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-warning mt-3">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>Important:</strong>
                        <ul class="mb-0 mt-2">
                            <li>You must pay the <strong>exact amount</strong> shown above</li>
                            <li>No underpayment or overpayment will be accepted</li>
                            <li>Once approved by Treasurer, this quotation is valid for 3 calendar days</li>
                            <li>If loan balance changes after approval, the quotation will be invalidated</li>
                        </ul>
                    </div>

                    <form method="POST" action="<?= APP_URL ?>/index.php?page=early-settlement-save" class="mt-4">
                        <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                        <input type="hidden" name="settlement_date" value="<?= $settlementDate ?>">
                        
                        <div class="d-flex gap-2">
                            <button type="submit" name="submit_for_approval" class="btn btn-primary">
                                <i class="bi bi-send"></i> Submit for Treasurer Approval
                            </button>
                            <button type="submit" class="btn btn-secondary">
                                <i class="bi bi-save"></i> Save as Draft
                            </button>
                            <a href="<?= APP_URL ?>/index.php?page=early-settlement-request&loan_id=<?= $loan['id'] ?>" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
