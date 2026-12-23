<div class="container-fluid mt-4">
    <h2>Approved Settlements Ready for Payment</h2>

    <?php if (empty($settlements)): ?>
        <div class="alert alert-info mt-3">
            <i class="bi bi-info-circle"></i> No approved settlements waiting for payment.
        </div>
    <?php else: ?>
        <div class="table-responsive mt-3">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Approval Date</th>
                        <th>Expires</th>
                        <th>Loan</th>
                        <th>Member</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($settlements as $s): ?>
                        <tr class="<?= $s['is_expired'] ? 'table-danger' : '' ?>">
                            <td><?= date('d M Y', strtotime($s['approval_date'])) ?></td>
                            <td><?= date('d M Y H:i', strtotime($s['approval_expires_at'])) ?></td>
                            <td><?= htmlspecialchars($s['loan_number']) ?></td>
                            <td><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></td>
                            <td><strong>UGX <?= number_format($s['total_settlement_amount'], 2) ?></strong></td>
                            <td>
                                <?php if ($s['is_expired']): ?>
                                    <span class="badge bg-danger">Expired</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Valid</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$s['is_expired']): ?>
                                    <a href="<?= APP_URL ?>/index.php?page=early-settlement-payment&id=<?= $s['id'] ?>" class="btn btn-sm btn-primary">
                                        <i class="bi bi-cash"></i> Record Payment
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Expired</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
