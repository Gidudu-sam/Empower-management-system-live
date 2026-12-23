<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <h2>Process Early Settlement Payment</h2>

            <div class="card mt-3">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Settlement Summary</h5>
                </div>
                <div class="card-body">
                    <p><strong>Loan Number:</strong> <?= htmlspecialchars($loan['loan_number']) ?></p>
                    <p><strong>Member:</strong> <?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?></p>
                    <h4 class="mt-3">Amount to Receive: <span class="text-primary">UGX <?= number_format($settlement['total_settlement_amount'], 2) ?></span></h4>
                    <p class="text-muted">Principal: UGX <?= number_format($settlement['principal_outstanding'], 2) ?> + 
                       Interest: UGX <?= number_format($settlement['interest_remaining'], 2) ?> + 
                       Penalties: UGX <?= number_format($settlement['penalties_due'], 2) ?></p>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0">Payment Details</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= APP_URL ?>/index.php?page=early-settlement-process-payment" id="paymentForm">
                        <input type="hidden" name="settlement_id" value="<?= $settlement['id'] ?>">

                        <div class="mb-3">
                            <label for="amount_paid" class="form-label">Amount Received <span class="text-danger">*</span></label>
                            <input type="number" 
                                   class="form-control form-control-lg" 
                                   id="amount_paid" 
                                   name="amount_paid" 
                                   value="<?= $settlement['total_settlement_amount'] ?>"
                                   step="0.01"
                                   min="0"
                                   required>
                            <div class="form-text">Must exactly match the settlement amount. No underpayment or overpayment.</div>
                        </div>

                        <div class="mb-3">
                            <label for="payment_method" class="form-label">Payment Method <span class="text-danger">*</span></label>
                            <select class="form-select" id="payment_method" name="payment_method" required>
                                <option value="Cash">Cash</option>
                                <option value="Mobile Money">Mobile Money</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Cheque">Cheque</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="payment_date" class="form-label">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" 
                                   class="form-control" 
                                   id="payment_date" 
                                   name="payment_date" 
                                   value="<?= date('Y-m-d') ?>"
                                   max="<?= date('Y-m-d') ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                        </div>

                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            <strong>Warning:</strong> This action will:
                            <ul class="mb-0">
                                <li>Record the payment</li>
                                <li>Post to general ledger</li>
                                <li>Close the loan permanently</li>
                                <li>Discharge future installments</li>
                            </ul>
                            This cannot be undone. Verify the amount is correct.
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success btn-lg" id="submitBtn">
                                <i class="bi bi-check-circle"></i> Process Payment
                            </button>
                            <a href="<?= APP_URL ?>/index.php?page=early-settlement-view&id=<?= $settlement['id'] ?>" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('paymentForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('submitBtn');
    const amount = parseFloat(document.getElementById('amount_paid').value);
    const expected = <?= $settlement['total_settlement_amount'] ?>;
    
    if (Math.abs(amount - expected) > 0.01) {
        e.preventDefault();
        alert('Amount must exactly match the settlement amount of UGX ' + expected.toLocaleString('en-UG', {minimumFractionDigits: 2}));
        return false;
    }
    
    if (!confirm('Confirm processing payment of UGX ' + amount.toLocaleString('en-UG', {minimumFractionDigits: 2}) + '?\n\nThis will close the loan permanently.')) {
        e.preventDefault();
        return false;
    }
    
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';
});
</script>
