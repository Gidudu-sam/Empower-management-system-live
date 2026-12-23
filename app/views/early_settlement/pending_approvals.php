<div class="container-fluid mt-4">
    <h2>Early Settlements Pending Approval</h2>

    <?php if (empty($settlements)): ?>
        <div class="alert alert-info mt-3">
            <i class="bi bi-info-circle"></i> No settlements pending approval.
        </div>
    <?php else: ?>
        <div class="table-responsive mt-3">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Loan</th>
                        <th>Member</th>
                        <th>Amount</th>
                        <th>Initiated By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($settlements as $s): ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($s['created_at'])) ?></td>
                            <td><?= htmlspecialchars($s['loan_number']) ?></td>
                            <td><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?><br>
                                <small class="text-muted"><?= htmlspecialchars($s['member_number']) ?></small></td>
                            <td><strong>UGX <?= number_format($s['total_settlement_amount'], 2) ?></strong></td>
                            <td><?= htmlspecialchars($s['initiated_by_name']) ?></td>
                            <td>
                                <a href="<?= APP_URL ?>/index.php?page=early-settlement-view&id=<?= $s['id'] ?>" class="btn btn-sm btn-primary">Review</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
