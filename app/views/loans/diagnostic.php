<?php require_once VIEWS_PATH . '/layout/header.php'; ?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">🔍 Loan Diagnostic Tool</h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>⚠️ Admin Tool:</strong> This diagnostic tool helps investigate and fix loan status issues.
                    </div>

                    <!-- Search Form -->
                    <form method="GET" class="mb-4">
                        <input type="hidden" name="page" value="loan-diagnostic">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label"><strong>Loan Number:</strong></label>
                                <input type="text" name="loan_number" class="form-control" 
                                       value="<?= htmlspecialchars($loanNumber) ?>" 
                                       placeholder="e.g., LNS-000001" required>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i> Diagnose
                                </button>
                            </div>
                        </div>
                    </form>

                    <?php if ($loanNumber && !$loan): ?>
                        <div class="alert alert-danger">
                            <strong>❌ Error:</strong> Loan '<?= htmlspecialchars($loanNumber) ?>' not found!
                        </div>
                    <?php endif; ?>

                    <?php if ($loan): ?>
                        <!-- Loan Information -->
                        <h5 class="mt-4 mb-3">📋 Loan Information</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="30%">Loan ID</th>
                                    <td><?= $loan['id'] ?></td>
                                </tr>
                                <tr>
                                    <th>Loan Number</th>
                                    <td><strong><?= htmlspecialchars($loan['loan_number']) ?></strong></td>
                                </tr>
                                <tr>
                                    <th>Status</th>
                                    <td>
                                        <span class="badge bg-<?= $loan['status'] === 'completed' ? 'success' : 'primary' ?>">
                                            <?= strtoupper($loan['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Loan Amount</th>
                                    <td>Shs <?= number_format($loan['loan_amount'], 2) ?></td>
                                </tr>
                                <tr>
                                    <th>Interest Amount</th>
                                    <td>Shs <?= number_format($loan['interest_amount'], 2) ?></td>
                                </tr>
                                <tr>
                                    <th>Total Payable</th>
                                    <td><strong>Shs <?= number_format($loan['total_payable'], 2) ?></strong></td>
                                </tr>
                                <tr>
                                    <th>Outstanding Balance</th>
                                    <td class="<?= $loan['outstanding'] == 0 && $loan['amount_paid'] == 0 ? 'text-danger fw-bold' : '' ?>">
                                        Shs <?= number_format($loan['outstanding'], 2) ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Amount Paid</th>
                                    <td class="<?= $loan['amount_paid'] == 0 ? 'text-danger fw-bold' : 'text-success' ?>">
                                        Shs <?= number_format($loan['amount_paid'], 2) ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Disbursement Date</th>
                                    <td><?= $loan['disbursement_date'] ?? 'N/A' ?></td>
                                </tr>
                                <tr>
                                    <th>Disbursed At</th>
                                    <td><?= $loan['disbursed_at'] ?? 'N/A' ?></td>
                                </tr>
                            </table>
                        </div>

                        <!-- Installment Schedule -->
                        <h5 class="mt-4 mb-3">📅 Installment Schedule</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="30%">Total Installments</th>
                                    <td><strong><?= $diagnosis['installments']['total'] ?></strong></td>
                                </tr>
                                <tr>
                                    <th>Paid Installments</th>
                                    <td><?= $diagnosis['installments']['paid_count'] ?></td>
                                </tr>
                                <tr>
                                    <th>Schedule Total Due</th>
                                    <td>Shs <?= number_format($diagnosis['installments']['total_due'], 2) ?></td>
                                </tr>
                                <tr>
                                    <th>Schedule Total Paid</th>
                                    <td>Shs <?= number_format($diagnosis['installments']['total_paid'], 2) ?></td>
                                </tr>
                            </table>
                        </div>

                        <?php if ($diagnosis['installments']['total'] == 0): ?>
                            <div class="alert alert-danger">
                                <strong>❌ CRITICAL:</strong> No installment schedule found! This loan has no payment schedule.
                            </div>
                        <?php endif; ?>

                        <!-- Repayment History -->
                        <h5 class="mt-4 mb-3">💰 Repayment History</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="30%">Total Repayments</th>
                                    <td><strong><?= $diagnosis['repayments']['total'] ?></strong></td>
                                </tr>
                                <tr>
                                    <th>Total Amount Paid</th>
                                    <td>Shs <?= number_format($diagnosis['repayments']['total_paid'], 2) ?></td>
                                </tr>
                                <tr>
                                    <th>Total Principal Paid</th>
                                    <td>Shs <?= number_format($diagnosis['repayments']['total_principal'], 2) ?></td>
                                </tr>
                                <tr>
                                    <th>Total Interest Paid</th>
                                    <td>Shs <?= number_format($diagnosis['repayments']['total_interest'], 2) ?></td>
                                </tr>
                            </table>
                        </div>

                        <?php if (count($diagnosis['recent_repayments']) > 0): ?>
                            <h6 class="mt-3">Recent Repayments (Last 10)</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Amount</th>
                                            <th>Principal</th>
                                            <th>Interest</th>
                                            <th>Method</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($diagnosis['recent_repayments'] as $rep): ?>
                                            <tr>
                                                <td><?= $rep['payment_date'] ?></td>
                                                <td>Shs <?= number_format($rep['amount_paid'], 2) ?></td>
                                                <td>Shs <?= number_format($rep['principal_paid'], 2) ?></td>
                                                <td>Shs <?= number_format($rep['interest_paid'], 2) ?></td>
                                                <td><?= $rep['payment_method'] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <!-- Diagnosis -->
                        <h5 class="mt-4 mb-3">🔬 Diagnosis</h5>
                        
                        <?php 
                        $hasIssue = false;
                        
                        // Check for the main issue
                        if ($loan['status'] === 'completed' && $loan['amount_paid'] == 0):
                            $hasIssue = true;
                        ?>
                            <div class="alert alert-danger">
                                <h5 class="alert-heading">❌ CRITICAL ISSUE DETECTED</h5>
                                <p><strong>Problem:</strong> Loan is marked as 'completed' but NO payments have been recorded.</p>
                                <ul>
                                    <li>Status: completed (WRONG - should be 'active')</li>
                                    <li>Amount Paid: Shs 0.00 (no payments recorded)</li>
                                    <li>Outstanding: Shs <?= number_format($loan['outstanding'], 2) ?> (should be Shs <?= number_format($loan['total_payable'], 2) ?>)</li>
                                </ul>
                                
                                <?php if ($diagnosis['installments']['total'] == 0): ?>
                                    <p><strong>Root Cause:</strong> No installment schedule was generated during disbursement. The system's <code>scheduleFullyReconciled()</code> method returns TRUE when no schedule exists, incorrectly allowing the loan to be marked as completed.</p>
                                <?php endif; ?>
                                
                                <hr>
                                <h6>🔧 Fix This Loan:</h6>
                                <form method="POST" onsubmit="return confirm('Are you sure you want to fix this loan? This will reset the status to active and restore the outstanding balance.');">
                                    <input type="hidden" name="page" value="loan-diagnostic">
                                    <input type="hidden" name="loan_number" value="<?= htmlspecialchars($loan['loan_number']) ?>">
                                    <input type="hidden" name="diagnostic_action" value="fix">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                    <button type="submit" class="btn btn-warning">
                                        <i class="bi bi-wrench"></i> Fix Loan Now
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>

                        <?php if (!$hasIssue): ?>
                            <div class="alert alert-success">
                                <h5 class="alert-heading">✅ Loan Status: HEALTHY</h5>
                                <p>No issues detected. Loan data appears to be consistent.</p>
                            </div>
                        <?php endif; ?>

                        <!-- Quick Actions -->
                        <h5 class="mt-4 mb-3">🔗 Quick Actions</h5>
                        <a href="<?= APP_URL ?>/index.php?page=loan-view&id=<?= $loan['id'] ?>" class="btn btn-primary">
                            <i class="bi bi-eye"></i> View Loan in System
                        </a>
                        <?php if ($loan['status'] === 'active'): ?>
                            <a href="<?= APP_URL ?>/index.php?page=repayment-add&loan_id=<?= $loan['id'] ?>" class="btn btn-success">
                                <i class="bi bi-cash"></i> Record Payment
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once VIEWS_PATH . '/layout/footer.php'; ?>
