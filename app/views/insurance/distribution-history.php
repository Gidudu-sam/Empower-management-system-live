<?php
/**
 * Insurance Distribution History
 * View past distribution batches
 */

$base = APP_URL . '/index.php';
$icon = 'bi-clock-history text-info';
$title = 'Distribution History';
$subtitle = 'Past Insurance Distributions';
$cta = '<a href="' . $base . '?page=insurance-distribution" class="btn btn-primary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Distribution</a>';

require VIEW_PATH . '/layouts/page-title.php';
?>

<div class="card">
    <div class="card-header py-2">
        <h6 class="mb-0 fw-semibold small"><i class="bi bi-list-ul me-2"></i>Distribution Batches</h6>
    </div>
    <div class="card-body p-0">
        <?php if (empty($history)): ?>
            <div class="p-4 text-center text-muted">
                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                <p class="mb-0">No distribution history yet.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0 align-middle">
                    <thead class="table-light">
                        <tr style="font-size:0.75rem;">
                            <th>Entry Number</th>
                            <th>Date</th>
                            <th>Description</th>
                            <th class="text-center">Loans</th>
                            <th class="text-end">Total Insurance</th>
                            <th class="text-end">Premium (0.65%)</th>
                            <th class="text-end">Commission (3.35%)</th>
                        </tr>
                    </thead>
                    <tbody style="font-size:0.8rem;">
                        <?php foreach ($history as $item): ?>
                        <tr>
                            <td>
                                <span class="badge bg-info text-white"><?= htmlspecialchars($item['entry_number']) ?></span>
                            </td>
                            <td><?= date('d M Y', strtotime($item['entry_date'])) ?></td>
                            <td class="small"><?= htmlspecialchars($item['description']) ?></td>
                            <td class="text-center">
                                <span class="badge bg-secondary"><?= $item['loan_count'] ?></span>
                            </td>
                            <td class="text-end">Shs <?= number_format($item['total_insurance'], 0) ?></td>
                            <td class="text-end text-danger">Shs <?= number_format($item['total_premium'], 0) ?></td>
                            <td class="text-end text-success">Shs <?= number_format($item['total_commission'], 0) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
