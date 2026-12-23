# Loan Withdrawal Voucher - Implementation Guide

## Overview
This feature adds a new withdrawal type `loan_payment` that allows members to use their savings to pay off loans in a single streamlined transaction. When a loan payment withdrawal is processed, it automatically creates a corresponding loan repayment record.

## Database Changes

### 1. Run Migration SQL
Execute `database/migrations/ADD_LOAN_PAYMENT_WITHDRAWAL_TYPE.sql`

This adds:
- `loan_payment` to the `withdrawal_type` ENUM
- `loan_id` column to link withdrawal to the loan being paid
- `linked_repayment_id` column to link to the automatically-created repayment
- Foreign key constraints and indexes

## Frontend Changes

### 2. Withdrawal Form UI (Already Added)
File: `app/views/withdrawals/form.php`

**Tab Added:**
```html
<li class="nav-item">
    <button type="button" class="nav-link" data-type="loan_payment" id="tabLoanPayment">
        <i class="bi bi-cash-coin me-1"></i>Loan Payment
        <span class="badge bg-light text-dark ms-1">From Savings</span>
    </button>
</li>
```

**Hidden Fields Added:**
```html
<input type="hidden" name="loan_id" id="loanId" value="<?= (int)($withdrawal['loan_id'] ?? 0) ?>">
```

**Loan Selection Card Added:**
```html
<!-- Loan Selection (for loan_payment type only) -->
<div class="card mb-4 d-none" id="loanSelectionCard">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-cash-coin text-danger"></i>
        <h6 class="mb-0 fw-semibold">Select Loan to Pay</h6>
    </div>
    <div class="card-body p-4">
        <div id="loanListContainer">
            <div class="text-muted small"><i class="bi bi-info-circle me-1"></i>Select a member first to see their active loans.</div>
        </div>
        <div id="selectedLoanCard" class="d-none mt-3 p-3 rounded-3 bg-light border">
            <div class="row g-2 small">
                <div class="col-sm-6"><span class="text-muted">Loan Number</span><br><strong id="selLoanNumber">—</strong></div>
                <div class="col-sm-6"><span class="text-muted">Loan Type</span><br><strong id="selLoanType">—</strong></div>
                <div class="col-sm-6"><span class="text-muted">Total Payable</span><br><strong class="text-primary" id="selLoanTotal">Shs 0.00</strong></div>
                <div class="col-sm-6"><span class="text-muted">Outstanding</span><br><strong class="text-danger" id="selLoanOutstanding">Shs 0.00</strong></div>
            </div>
        </div>
    </div>
</div>
```

### 3. JavaScript Updates Required

Add these functions in the script section of `app/views/withdrawals/form.php`:

```javascript
// At the top of the IIFE, add:
let currentLoan = null; // selected loan for loan_payment type
let memberLoans = []; // list of member's active loans

// Update the updateTypeUI function to handle loan_payment:
function updateTypeUI(){
    document.getElementById('tabCompulsory').classList.toggle('active', currentType === 'annual_compulsory');
    document.getElementById('tabVoluntary').classList.toggle('active', currentType === 'voluntary');
    document.getElementById('tabLoanPayment').classList.toggle('active', currentType === 'loan_payment');
    typeHidden.value = currentType;

    const isAnnual = currentType === 'annual_compulsory';
    const isLoanPayment = currentType === 'loan_payment';
    
    // Toggle loan selection card
    const loanCard = document.getElementById('loanSelectionCard');
    if (loanCard) {
        if (isLoanPayment) {
            loanCard.classList.remove('d-none');
            if (currentMember) loadMemberLoans(currentMember.id);
        } else {
            loanCard.classList.add('d-none');
        }
    }

    // Update UI labels
    if (isLoanPayment) {
        setText('calcCardTitle', 'Savings Withdrawal — Loan Payment');
        setText('balanceLabel', 'Available Savings Balance');
        setText('afterLabel', 'Remaining Savings');
        setText('sumType', 'Loan Payment');
        setText('sumRetainedLabel', 'Loan Payment');
        document.getElementById('retainedCol').style.display = 'none';
        document.getElementById('modelAExplainer').style.display = 'none';
    } else {
        setText('calcCardTitle', isAnnual ? 'Compulsory Savings — Annual Withdrawal' : 'Voluntary Savings — Withdrawal');
        setText('balanceLabel', isAnnual ? 'Compulsory Savings Balance' : 'Voluntary Savings Balance');
        setText('afterLabel', isAnnual ? 'Remaining Compulsory Balance' : 'Remaining Voluntary Balance');
        setText('sumType', isAnnual ? 'Annual Compulsory' : 'Voluntary');
        setText('sumRetainedLabel', isAnnual ? 'Share Capital' : 'Share Capital (n/a)');
        document.getElementById('retainedCol').style.display = isAnnual ? '' : 'none';
        document.getElementById('modelAExplainer').style.display = isAnnual ? '' : 'none';
    }

    if (currentMember) applyMemberForType();
}

// Add click handler for loan payment tab:
document.getElementById('tabLoanPayment').addEventListener('click', () => { currentType='loan_payment'; updateTypeUI(); });

// Add these new functions before selectMember():

// Load member's active/overdue loans for loan_payment type
function loadMemberLoans(memberId) {
    const container = document.getElementById('loanListContainer');
    container.innerHTML = '<div class="text-muted small"><i class="bi bi-hourglass-split me-1"></i>Loading loans...</div>';
    
    fetch('<?=APP_URL?>/index.php?page=repayment-member-search&q=' + memberId)
        .then(r => r.json())
        .then(data => {
            if (!data.members || data.members.length === 0 || !data.members[0].active_loan) {
                container.innerHTML = '<div class="alert alert-warning small mb-0"><i class="bi bi-info-circle me-1"></i>This member has no active loans.</div>';
                return;
            }
            
            const member = data.members[0];
            const loan = member.active_loan;
            memberLoans = [loan];
            
            // Display loan info
            container.innerHTML = `
                <div class="list-group">
                    <a href="#" class="list-group-item list-group-item-action" data-loan-id="${loan.id}">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong>${escHtml(loan.loan_number)}</strong>
                                <span class="badge bg-${loan.status === 'overdue' ? 'danger' : 'primary'} ms-2">${loan.status.toUpperCase()}</span>
                                <div class="small text-muted">${escHtml(loan.loan_type_name)}</div>
                            </div>
                            <div class="text-end">
                                <div class="text-danger fw-bold">Shs ${fmt(loan.outstanding)}</div>
                                <div class="small text-muted">Outstanding</div>
                            </div>
                        </div>
                    </a>
                </div>
            `;
            
            // Auto-select the loan
            selectLoan(loan);
            
            // Add click handler
            container.querySelector('[data-loan-id]').addEventListener('click', function(e) {
                e.preventDefault();
                selectLoan(loan);
            });
        })
        .catch(err => {
            console.error('Error loading loans:', err);
            container.innerHTML = '<div class="alert alert-danger small mb-0">Error loading loans</div>';
        });
}

function selectLoan(loan) {
    currentLoan = loan;
    document.getElementById('loanId').value = loan.id;
    
    // Update selected loan card
    setText('selLoanNumber', loan.loan_number);
    setText('selLoanType', loan.loan_type_name);
    setText('selLoanTotal', 'Shs ' + fmt(loan.total_payable));
    setText('selLoanOutstanding', 'Shs ' + fmt(loan.outstanding));
    
    document.getElementById('selectedLoanCard').classList.remove('d-none');
    
    // Update amount field suggestion
    const amountHint = document.getElementById('maxHint');
    if (amountHint) {
        amountHint.textContent = 'Loan outstanding: Shs ' + fmt(loan.outstanding);
    }
    
    // Enable amount field
    if (amountEl) {
        amountEl.disabled = false;
        const totalBalance = (currentMember.voluntary_balance || 0) + (currentMember.compulsory_balance || 0);
        amountEl.max = Math.min(loan.outstanding, totalBalance).toFixed(2);
        submitBtn.disabled = false;
    }
}
```

## Backend Changes

### 4. WithdrawalController.php Updates

Add a new method `processLoanPayment()` to handle loan payment withdrawals:

```php
/**
 * Process a loan payment withdrawal. Withdraws from member's savings
 * (prioritizing voluntary, then compulsory) and automatically creates
 * a loan repayment record. Both operations occur in a single transaction.
 */
public function processLoanPayment(array $data, int $userId): int
{
    $memberId        = (int)($data['member_id'] ?? 0);
    $loanId          = (int)($data['loan_id'] ?? 0);
    $requestedAmount = round((float)($data['requested_amount'] ?? 0), 2);
    $paymentMethod   = 'Savings Deduction'; // Always this method for loan payments
    $withdrawalDate  = $data['withdrawal_date'] ?? date('Y-m-d');

    if ($memberId <= 0) {
        throw new InvalidArgumentException('A member must be selected.');
    }
    if ($loanId <= 0) {
        throw new InvalidArgumentException('A loan must be selected.');
    }
    if ($requestedAmount <= 0) {
        throw new InvalidArgumentException('Payment amount must be greater than zero.');
    }

    $member = (new MemberModel())->find($memberId);
    if (!$member || $member['status'] !== 'active') {
        throw new InvalidArgumentException('Member not found or inactive.');
    }

    $loan = (new LoanModel())->find($loanId);
    if (!$loan) {
        throw new InvalidArgumentException('Loan not found.');
    }
    if ($loan['member_id'] !== $memberId) {
        throw new InvalidArgumentException('This loan does not belong to the selected member.');
    }
    if (!in_array($loan['status'], ['active', 'overdue'])) {
        throw new InvalidArgumentException('This loan is not active or overdue.');
    }
    if ($requestedAmount > (float)$loan['outstanding'] + 0.01) {
        throw new InvalidArgumentException(sprintf(
            'Payment amount of Shs %s exceeds the loan outstanding balance of Shs %s.',
            number_format($requestedAmount, 2),
            number_format((float)$loan['outstanding'], 2)
        ));
    }

    $accountModel = new MemberSavingsAccountModel();
    
    // Check available savings (voluntary + compulsory)
    $voluntaryAccount = $this->findMemberAccountByType($accountModel, $memberId, 'voluntary');
    $compulsoryAccount = $this->findMemberAccountByType($accountModel, $memberId, 'compulsory');
    
    $voluntaryBalance = $voluntaryAccount ? $accountModel->getAccountBalance((int)$voluntaryAccount['id']) : 0.0;
    $compulsoryBalance = $compulsoryAccount ? $accountModel->getAccountBalance((int)$compulsoryAccount['id']) : 0.0;
    $totalBalance = $voluntaryBalance + $compulsoryBalance;
    
    if ($requestedAmount > $totalBalance + 0.01) {
        throw new InvalidArgumentException(sprintf(
            'Requested payment of Shs %s exceeds available savings of Shs %s (Voluntary: Shs %s, Compulsory: Shs %s).',
            number_format($requestedAmount, 2),
            number_format($totalBalance, 2),
            number_format($voluntaryBalance, 2),
            number_format($compulsoryBalance, 2)
        ));
    }

    $ownTransaction = !$this->db->inTransaction();
    if ($ownTransaction) {
        $this->db->beginTransaction();
    }
    
    try {
        // Determine which account(s) to withdraw from
        // Priority: voluntary first, then compulsory
        $fromVoluntary = min($requestedAmount, $voluntaryBalance);
        $fromCompulsory = $requestedAmount - $fromVoluntary;
        
        $savingsModel = new SavingsModel();
        $withdrawalNumber = $this->model->generateNumber();
        
        // Withdraw from voluntary if applicable
        if ($fromVoluntary > 0.01) {
            $this->db->prepare("SELECT id FROM `member_savings_accounts` WHERE id = ? FOR UPDATE")
                ->execute([$voluntaryAccount['id']]);
            
            $savingsModel->create([
                'member_id'          => $memberId,
                'savings_account_id' => $voluntaryAccount['id'],
                'transaction_type'   => 'withdrawal',
                'amount'             => $fromVoluntary,
                'payment_method'     => $paymentMethod,
                'transaction_date'   => $withdrawalDate,
                'receipt_number'     => $savingsModel->generateReceiptNumber(),
                'recorded_by'        => $userId,
            ]);
        }
        
        // Withdraw from compulsory if needed
        if ($fromCompulsory > 0.01) {
            $this->db->prepare("SELECT id FROM `member_savings_accounts` WHERE id = ? FOR UPDATE")
                ->execute([$compulsoryAccount['id']]);
            
            $savingsModel->create([
                'member_id'          => $memberId,
                'savings_account_id' => $compulsoryAccount['id'],
                'transaction_type'   => 'withdrawal',
                'amount'             => $fromCompulsory,
                'payment_method'     => $paymentMethod,
                'transaction_date'   => $withdrawalDate,
                'receipt_number'     => $savingsModel->generateReceiptNumber(),
                'recorded_by'        => $userId,
            ]);
        }
        
        // Create the withdrawal record
        $primaryAccount = $voluntaryAccount ?: $compulsoryAccount;
        $withdrawalId = $this->model->create([
            'withdrawal_number'       => $withdrawalNumber,
            'member_id'               => $memberId,
            'savings_account_id'      => $primaryAccount['id'],
            'financial_year'          => (int)date('Y', strtotime($withdrawalDate)),
            'withdrawal_type'         => 'loan_payment',
            'loan_id'                 => $loanId,
            'total_available_savings' => $totalBalance,
            'withdrawal_percentage'   => $totalBalance > 0 ? round($requestedAmount / $totalBalance * 100, 2) : 0,
            'retained_percentage'     => 0,
            'withdrawal_amount'       => $requestedAmount,
            'retained_amount'         => 0,
            'withdrawal_date'         => $withdrawalDate,
            'payment_method'          => $paymentMethod,
            'reference_number'        => $data['reference_number'] ?? "LOAN-{$loan['loan_number']}",
            'remarks'                 => $data['remarks'] ?? "Loan payment from savings for {$loan['loan_number']}",
            'processed_by'            => $userId,
        ]);
        
        if (!$withdrawalId) {
            throw new RuntimeException('Failed to create withdrawal record.');
        }
        
        // Create the loan repayment record
        $repaymentModel = new RepaymentModel();
        $repaymentNumber = $repaymentModel->generateRepaymentNumber();
        
        $repaymentId = $repaymentModel->recordRepayment([
            'loan_id'          => $loanId,
            'member_id'        => $memberId,
            'repayment_number' => $repaymentNumber,
            'payment_type'     => 'installment',
            'payment_date'     => $withdrawalDate,
            'amount_paid'      => $requestedAmount,
            'penalty_paid'     => 0,
            'payment_method'   => $paymentMethod,
            'reference_number' => "WDL-{$withdrawalNumber}",
            'notes'            => "Auto-created from withdrawal {$withdrawalNumber}",
            'received_by'      => $userId,
            'submission_token' => bin2hex(random_bytes(16)),
        ]);
        
        if (!$repaymentId) {
            throw new RuntimeException('Failed to create loan repayment record.');
        }
        
        // Link the two records
        $this->model->update($withdrawalId, ['linked_repayment_id' => $repaymentId]);
        
        // Log the transaction
        $this->model->log($userId, 'loan_payment_withdrawal',
            "Processed loan payment withdrawal {$withdrawalNumber} for loan {$loan['loan_number']} — Shs " .
            number_format($requestedAmount, 2) . " from savings (Voluntary: Shs " . number_format($fromVoluntary, 2) .
            ", Compulsory: Shs " . number_format($fromCompulsory, 2) . ")");
        
        if ($ownTransaction) {
            $this->db->commit();
        }
        
        return $withdrawalId;
    } catch (Throwable $e) {
        if ($ownTransaction && $this->db->inTransaction()) {
            $this->db->rollBack();
        }
        throw $e;
    }
}
```

### 5. Update handleProcess() in WithdrawalController.php

Add handling for the new loan_payment type:

```php
private function handleProcess(): void
{
    if (!$this->verifyCsrf($_POST['csrf_token'] ?? '')) {
        Session::flash('error', 'Security token mismatch.');
        $this->redirect(APP_URL . '/index.php?page=withdrawal-process');
        return;
    }

    $s    = fn(string $k) => $this->sanitize($_POST[$k] ?? '');
    $type = $_POST['withdrawal_type'] ?? 'annual_compulsory';
    
    // Validate type
    if (!in_array($type, ['annual_compulsory', 'voluntary', 'loan_payment'])) {
        $type = 'annual_compulsory';
    }

    $data = [
        'member_id'         => (int)($_POST['member_id'] ?? 0),
        'loan_id'           => (int)($_POST['loan_id'] ?? 0), // For loan_payment type
        'requested_amount'  => (float)($_POST['requested_amount'] ?? 0),
        'withdrawal_date'   => $s('withdrawal_date') ?: date('Y-m-d'),
        'payment_method'    => $type === 'loan_payment' ? 'Savings Deduction' : ($s('payment_method') ?: 'Cash'),
        'reference_number'  => $s('reference_number') ?: null,
        'remarks'           => $s('remarks') ?: null,
    ];

    $userId = (int)Session::get('user_id');

    try {
        if ($type === 'loan_payment') {
            $newId = $this->processLoanPayment($data, $userId);
        } elseif ($type === 'voluntary') {
            $newId = $this->model->processVoluntary($data, $userId);
        } else {
            $newId = $this->model->processAnnualCompulsory($data, $userId);
        }

        $withdrawal = $this->model->find($newId);
        $logMsg = "Processed {$withdrawal['withdrawal_number']} ({$type}) for member_id {$data['member_id']} — Shs " .
            number_format((float)$withdrawal['withdrawal_amount'], 2);
        
        if ($type === 'loan_payment') {
            $logMsg .= " (Loan Payment)";
        } else {
            $logMsg .= " withdrawn, Shs " . number_format((float)$withdrawal['retained_amount'], 2) . " retained as shares";
        }
        
        $this->model->log($userId, 'withdrawal_processed', $logMsg);
        Session::flash('success', "Withdrawal {$withdrawal['withdrawal_number']} processed successfully.");
        $this->redirect(APP_URL . '/index.php?page=withdrawal-view&id=' . $newId);
    } catch (Throwable $e) {
        Session::flash('error', 'Could not process withdrawal: ' . $e->getMessage());
        Session::flash('form_old', $_POST);
        $this->redirect(APP_URL . '/index.php?page=withdrawal-process');
    }
}
```

## Testing Checklist

1. **Database Migration**
   - [ ] Run the SQL migration successfully
   - [ ] Verify new columns exist in `withdrawals` table
   - [ ] Verify ENUM has 'loan_payment' value

2. **UI Testing**
   - [ ] "Loan Payment" tab appears on withdrawal form
   - [ ] Tab switches correctly between types
   - [ ] Loan selection card appears only for loan_payment type
   - [ ] Member search loads member's active loans
   - [ ] Loan details display correctly
   - [ ] Amount field updates with loan outstanding

3. **Backend Testing**
   - [ ] Create a loan payment withdrawal with sufficient savings
   - [ ] Verify withdrawal record created with type='loan_payment'
   - [ ] Verify loan repayment record created automatically
   - [ ] Verify loan outstanding balance decreased
   - [ ] Verify savings balance decreased
   - [ ] Verify linked_repayment_id populated
   - [ ] Test with insufficient savings (should fail gracefully)
   - [ ] Test with amount exceeding loan outstanding (should fail)
   - [ ] Test transaction rollback on error

4. **Receipt/View Testing**
   - [ ] Withdrawal receipt displays loan payment correctly
   - [ ] Loan repayment receipt shows "Savings Deduction" method
   - [ ] Both records link to each other

## Benefits

1. **Single Transaction**: Member requests loan payment, staff processes one withdrawal, both withdrawal and repayment created automatically
2. **Audit Trail**: Clear linkage between withdrawal and repayment via `loan_id` and `linked_repayment_id`
3. **Accurate Accounting**: Both savings reduction and loan reduction happen atomically
4. **User-Friendly**: Staff don't need to remember to create separate repayment records
5. **Flexible**: Can use any combination of voluntary and compulsory savings

## Rollback Plan

If issues arise:

```sql
-- Remove the loan payment withdrawals
DELETE FROM withdrawals WHERE withdrawal_type = 'loan_payment';

-- Remove the columns (optional, only if reverting completely)
ALTER TABLE withdrawals DROP FOREIGN KEY fk_withdrawals_loan;
ALTER TABLE withdrawals DROP FOREIGN KEY fk_withdrawals_repayment;
ALTER TABLE withdrawals DROP COLUMN loan_id;
ALTER TABLE withdrawals DROP COLUMN linked_repayment_id;

-- Revert ENUM
ALTER TABLE withdrawals 
MODIFY COLUMN withdrawal_type 
ENUM('annual_compulsory', 'voluntary') 
NOT NULL DEFAULT 'annual_compulsory';
```
