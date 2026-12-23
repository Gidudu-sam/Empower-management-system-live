<?php
$base = APP_URL . '/index.php';
?>

<div class="d-flex align-items-center justify-content-between mt-4 mb-3">
    <div>
        <h1 class="h3 mb-1 fw-bold text-gray-800">
            <i class="bi bi-bank2 me-2 text-warning"></i>Loan Product Configuration
        </h1>
        <p class="text-muted mb-0 small">Configure loan product rules, limits, and requirements</p>
    </div>
</div>

<?php if ($msg = Session::flash('success')): ?>
<div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-check-circle-fill flex-shrink-0"></i><div><?= htmlspecialchars($msg) ?></div>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if ($msg = Session::flash('error')): ?>
<div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i><div><?= htmlspecialchars($msg) ?></div>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php include VIEW_PATH . '/settings/partials/nav-tabs.php'; ?>

<div class="row g-3">
    <?php foreach ($products as $product): ?>
    <div class="col-12 col-lg-6">
        <div class="card">
            <div class="card-header bg-light d-flex align-items-center gap-2">
                <i class="bi bi-bank2 text-warning"></i>
                <h6 class="mb-0 fw-semibold"><?= htmlspecialchars($product['loan_type_name']) ?></h6>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= $base ?>?page=settings-loan-products-save">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="loan_type_id" value="<?= (int)$product['loan_type_id'] ?>">

                    <div class="row g-3">
                        <!-- Amount Limits -->
                        <div class="col-12">
                            <h6 class="text-muted fw-semibold small mb-2">AMOUNT LIMITS</h6>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Min Amount (Shs)</label>
                            <input type="number" name="min_amount" class="form-control form-control-sm"
                                   value="<?= number_format((float)$product['min_amount'], 0, '', '') ?>" 
                                   min="0" step="1000" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Max Amount (Shs)</label>
                            <input type="number" name="max_amount" class="form-control form-control-sm"
                                   value="<?= number_format((float)($product['max_amount'] ?? 0), 0, '', '') ?>" 
                                   min="0" step="1000">
                            <div class="form-text">Leave 0 for no limit</div>
                        </div>

                        <!-- Period Limits -->
                        <div class="col-12 mt-3">
                            <h6 class="text-muted fw-semibold small mb-2">PERIOD LIMITS (MONTHS)</h6>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Min Period</label>
                            <input type="number" name="min_period_months" class="form-control form-control-sm"
                                   value="<?= (int)$product['min_period_months'] ?>" 
                                   min="1" max="120" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Max Period</label>
                            <input type="number" name="max_period_months" class="form-control form-control-sm"
                                   value="<?= (int)($product['max_period_months'] ?? 0) ?>" 
                                   min="1" max="120">
                            <div class="form-text">Leave 0 for no limit</div>
                        </div>

                        <!-- Other Settings -->
                        <div class="col-12 mt-3">
                            <h6 class="text-muted fw-semibold small mb-2">OTHER REQUIREMENTS</h6>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Grace Period (months)</label>
                            <input type="number" name="grace_period_months" class="form-control form-control-sm"
                                   value="<?= (int)($product['grace_period_months'] ?? 0) ?>" 
                                   min="0" max="12">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Min Savings (months)</label>
                            <input type="number" name="min_savings_months" class="form-control form-control-sm"
                                   value="<?= (int)($product['min_savings_months'] ?? 0) ?>" 
                                   min="0" max="120">
                        </div>

                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-sm btn-primary w-100">
                                <i class="bi bi-floppy me-1"></i>Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
