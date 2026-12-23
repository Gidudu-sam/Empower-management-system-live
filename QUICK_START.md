# Quick Start - Loan Payment Withdrawal Feature

## 1. Run Database Migration (5 minutes)

```sql
-- Open phpMyAdmin, select your database, run this:
ALTER TABLE `withdrawals` 
MODIFY COLUMN `withdrawal_type` 
ENUM('annual_compulsory', 'voluntary', 'loan_payment') 
NOT NULL DEFAULT 'annual_compulsory';

ALTER TABLE `withdrawals`
ADD COLUMN `loan_id` INT UNSIGNED NULL DEFAULT NULL AFTER `savings_account_id`,
ADD COLUMN `linked_repayment_id` INT UNSIGNED NULL DEFAULT NULL AFTER `journal_entry_id`,
ADD CONSTRAINT `fk_withdrawals_loan` 
    FOREIGN KEY (`loan_id`) REFERENCES `loans`(`id`) ON DELETE SET NULL,
ADD CONSTRAINT `fk_withdrawals_repayment` 
    FOREIGN KEY (`linked_repayment_id`) REFERENCES `loan_repayments`(`id`) ON DELETE SET NULL;

CREATE INDEX `idx_withdrawals_loan_type` ON `withdrawals` (`loan_id`, `withdrawal_type`);
```

**Verify:** 
```sql
DESC withdrawals;
-- Should show loan_id and linked_repayment_id columns
```

## 2. Complete JavaScript (10 minutes)

Open `app/views/withdrawals/form.php`, find `<script>` section (~line 240)

**Add after line `let timer;`:**
```javascript
let currentLoan = null;
let memberLoans = [];
```

**Replace `updateTypeUI()` function with:**
```javascript
function updateTypeUI(){
    document.getElementById('tabCompulsory').classList.toggle('active', currentType === 'annual_compulsory');
    document.getElementById('tabVoluntary').classList.toggle('active', currentType === 'voluntary');
    document.getElementById('tabLoanPayment').classList.toggle('active', currentType === 'loan_payment');
    typeHidden.value = currentType;

    const isAnnual = currentType === 'annual_compulsory';
    const isLoanPayment = currentType === 'loan_payment';
    
    const loanCard = document.getElementById('loanSelectionCard');
    if (loanCard) {
        if (isLoanPayment) {
            loanCard.classList.remove('d-none');
            if (currentMember) loadMemberLoans(currentMember.id);
        } else {
            loanCard.classList.add('d-none');
        }
    }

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
```

**Add after the tab click handlers:**
```javascript
document.getElementById('tabLoanPayment').addEventListener('click', () => { currentType='loan_payment'; updateTypeUI(); });
```

**Add before `selectMember()` function:**
```javascript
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
            
            selectLoan(loan);
            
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
    
    setText('selLoanNumber', loan.loan_number);
    setText('selLoanType', loan.loan_type_name);
    setText('selLoanTotal', 'Shs ' + fmt(loan.total_payable));
    setText('selLoanOutstanding', 'Shs ' + fmt(loan.outstanding));
    
    document.getElementById('selectedLoanCard').classList.remove('d-none');
    
    const amountHint = document.getElementById('maxHint');
    if (amountHint) {
        amountHint.textContent = 'Loan outstanding: Shs ' + fmt(loan.outstanding);
    }
    
    if (amountEl) {
        amountEl.disabled = false;
        const totalBalance = (currentMember.voluntary_balance || 0) + (currentMember.compulsory_balance || 0);
        amountEl.max = Math.min(loan.outstanding, totalBalance).toFixed(2);
        submitBtn.disabled = false;
    }
}
```

## 3. Backend Logic (15 minutes)

Open `app/controllers/WithdrawalController.php`

**Add this method after `processVoluntary()`:**

See LOAN_WITHDRAWAL_IMPLEMENTATION_GUIDE.md section 4 for the complete `processLoanPayment()` method (too long for quick start)

**Update `handleProcess()` method:**

Find this line:
```php
$type = ($_POST['withdrawal_type'] ?? '') === 'voluntary' ? 'voluntary' : 'annual_compulsory';
```

Replace with:
```php
$type = $_POST['withdrawal_type'] ?? 'annual_compulsory';
if (!in_array($type, ['annual_compulsory', 'voluntary', 'loan_payment'])) {
    $type = 'annual_compulsory';
}
```

Add loan_id to data array:
```php
$data = [
    'member_id'         => (int)($_POST['member_id'] ?? 0),
    'loan_id'           => (int)($_POST['loan_id'] ?? 0), // ADD THIS LINE
    'requested_amount'  => (float)($_POST['requested_amount'] ?? 0),
    // ... rest of fields
];
```

Replace the try block with:
```php
try {
    if ($type === 'loan_payment') {
        $newId = $this->processLoanPayment($data, $userId);
    } elseif ($type === 'voluntary') {
        $newId = $this->model->processVoluntary($data, $userId);
    } else {
        $newId = $this->model->processAnnualCompulsory($data, $userId);
    }
    // ... rest of success handling
```

## 4. Test (10 minutes)

1. **Create Test Member** with:
   - Active compulsory or voluntary savings (e.g., 500,000 UGX)
   - Active loan (e.g., 300,000 UGX outstanding)

2. **Test Flow:**
   ```
   Navigate to: Withdrawals > Process Withdrawal
   Click: "Loan Payment" tab
   Search: Member name
   Select: Member (should auto-load their loan)
   Enter: 300000 (or any amount ≤ min(loan_outstanding, savings_balance))
   Click: "Process Withdrawal"
   ```

3. **Verify:**
   - Withdrawal created with type='loan_payment'
   - Loan repayment created automatically
   - Savings balance decreased
   - Loan outstanding decreased
   - Both records link to each other

## 5. Troubleshooting

**JavaScript errors?**
- Open browser console (F12)
- Check for syntax errors
- Ensure all function names match

**Backend errors?**
- Check error logs
- Verify database columns exist
- Ensure RepaymentModel methods are accessible

**UI not updating?**
- Clear browser cache
- Check element IDs match
- Verify PHP file saved correctly

## Done!

You now have a streamlined loan payment system that combines withdrawal and repayment in one transaction.

**Next:** See IMPLEMENTATION_STATUS.md for detailed status and LOAN_WITHDRAWAL_IMPLEMENTATION_GUIDE.md for complete reference.
