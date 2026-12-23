<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Early Loan Settlement Request</h2>
                <a href="<?= APP_URL ?>/index.php?page=loan-view&id=<?= $loan['id'] ?>" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Loan
                </a>
            </div>

            <?php if (Session::has('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle"></i>
                    <?= Session::get('error') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (Session::has('success')): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle"></i>
                    <?= Session::get('success') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($activeSettlement): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i>
                    <strong>Active Settlement Request:</strong> 
                    This loan already has an active settlement request (Status: <?= htmlspecialchars($activeSettlement['status']) ?>).
                    <a href="<?= APP_URL ?>/index.php?page=early-settlement-view&id=<?= $activeSettlement['id'] ?>" class="alert-link">View Request</a>
                </div>
            <?php endif; ?>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Loan Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Loan Number:</strong> <?= htmlspecialchars($loan['loan_number']) ?></p>
                            <p><strong>Member:</strong> <?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?> (<?= htmlspecialchars($member['member_number']) ?>)</p>
                            <p><strong>Loan Amount:</strong> UGX <?= number_format($loan['loan_amount'], 2) ?></p>
                            <p><strong>Interest Rate:</strong> <?= number_format($loan['interest_rate'], 2) ?>% per month</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Total Payable:</strong> UGX <?= number_format($loan['total_payable'], 2) ?></p>
                            <p><strong>Outstanding:</strong> UGX <?= number_format($loan['outstanding'], 2) ?></p>
                            <p><strong>Disbursement Date:</strong> <?= date('d M Y', strtotime($loan['disbursement_date'])) ?></p>
                            <p><strong>Loan Status:</strong> <span class="badge bg-<?= $loan['status'] === 'active' ? 'success' : 'secondary' ?>"><?= htmlspecialchars($loan['status']) ?></span></p>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!in_array($loan['status'], ['active', 'overdue', 'defaulted'])): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                    This loan is not eligible for early settlement. Early settlement is only available for active, overdue, or defaulted loans.
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Calculate Settlement Quotation</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="<?= APP_URL ?>/index.php?page=early-settlement-calculate">
                            <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                            
                            <div class="mb-3">
                                <label for="settlement_date" class="form-label">Settlement Date</label>
                                <input type="date" 
                                       class="form-control" 
                                       id="settlement_date" 
                                       name="settlement_date" 
                                       value="<?= date('Y-m-d') ?>"
                                       max="<?= date('Y-m-d', strtotime('+1 year')) ?>"
                                       required>
                                <small class="form-text text-muted">
                                    The date when settlement payment will be made. Interest will be calculated up to and including this month.
                                </small>
                            </div>

                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i>
                                <strong>How it works:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>Interest is charged for every calendar month started, including the disbursement month and settlement month</li>
                                    <li>Future interest (for months not reached) will be waived</li>
                                    <li>You must pay the exact settlement amount (no underpayment or overpayment)</li>
                                    <li>Approved quotations are valid for 3 calendar days</li>
                                </ul>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-calculator"></i> Calculate Settlement Amount
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($existingSettlements)): ?>
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">Settlement History</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($existingSettlements as $s): ?>
                                        <tr>
                                            <td><?= date('d M Y', strtotime($s['created_at'])) ?></td>
                                            <td>UGX <?= number_format($s['total_settlement_amount'], 2) ?></td>
                                            <td>
                                                <span class="badge bg-<?= 
                                                    $s['status'] === 'completed' ? 'success' : 
                                                    ($s['status'] === 'approved' ? 'primary' : 
                                                    ($s['status'] === 'pending_approval' ? 'warning' : 'secondary'))
                                                ?>"><?= htmlspecialchars($s['status']) ?></span>
                                            </td>
                                            <td>
                                                <a href="<?= APP_URL ?>/index.php?page=early-settlement-view&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>



