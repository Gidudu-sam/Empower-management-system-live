<?php
$base    = APP_URL . '/index.php';
$v       = fn(string $k, string $d='') => htmlspecialchars($withdrawal[$k] ?? $d);
$err     = fn(string $k) => $errors[$k] ?? '';
$cls     = fn(string $k) => isset($errors[$k]) ? ' is-invalid' : '';
$methods = ['Cash','Airtel Money','MTN Mobile Money','Bank Transfer','Cheque','Other'];
$cPct    = $compulsoryPolicy ? (float)$compulsoryPolicy['maximum_withdrawal_percent'] : null;
$vPct    = $voluntaryPolicy  ? (float)$voluntaryPolicy['maximum_withdrawal_percent']  : null;
$initialType = ($withdrawal['withdrawal_type'] ?? '') === 'voluntary' ? 'voluntary' : 'annual_compulsory';
?>

<div class="d-flex align-items-center justify-content-between mt-4 mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-1 fw-bold text-gray-800">
            <i class="bi bi-box-arrow-up-right me-2 text-danger"></i>Process Withdrawal
        </h1>
        <p class="text-muted mb-0 small">
            Number: <strong class="text-danger"><?= htmlspecialchars($wdlNumber) ?></strong>
            &nbsp;·&nbsp; Financial Year: <strong><?= $currentYear ?></strong>
        </p>
    </div>
    <a href="<?=$base?>?page=withdrawals" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<?php if (!empty($errors) && isset($errors[0])): ?>
<div class="alert alert-danger"><?= htmlspecialchars($errors[0]) ?></div>
<?php endif; ?>

<!-- Withdrawal Type Selector -->
<ul class="nav nav-pills mb-4" id="typeTabs">
    <li class="nav-item">
        <button type="button" class="nav-link active" data-type="annual_compulsory" id="tabCompulsory">
            <i class="bi bi-piggy-bank me-1"></i>Annual Compulsory
            <?php if ($cPct !== null): ?><span class="badge bg-light text-dark ms-1"><?= $cPct ?>% max</span><?php endif; ?>
        </button>
    </li>
    <li class="nav-item">
        <button type="button" class="nav-link" data-type="voluntary" id="tabVoluntary">
            <i class="bi bi-wallet2 me-1"></i>Voluntary
            <?php if ($vPct !== null): ?><span class="badge bg-light text-dark ms-1"><?= $vPct ?>% max</span><?php endif; ?>
        </button>
    </li>
    <li class="nav-item">
        <button type="button" class="nav-link" data-type="loan_payment" id="tabLoanPayment">
            <i class="bi bi-cash-coin me-1"></i>Loan Payment
            <span class="badge bg-light text-dark ms-1">From Savings</span>
        </button>
    </li>
</ul>

<?php if (!$compulsoryPolicy): ?>
<div class="alert alert-warning small mb-3"><i class="bi bi-exclamation-triangle me-1"></i>No active Compulsory withdrawal policy is configured — the Annual Compulsory tab will be unavailable.</div>
<?php endif; ?>
<?php if (!$voluntaryPolicy): ?>
<div class="alert alert-warning small mb-3"><i class="bi bi-exclamation-triangle me-1"></i>No active Voluntary withdrawal policy is configured — the Voluntary tab will be unavailable.</div>
<?php endif; ?>

<form id="wdlForm" method="POST" action="<?=$formAction?>" novalidate>
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
<input type="hidden" name="withdrawal_type" id="withdrawalTypeHidden" value="<?= htmlspecialchars($initialType) ?>">
<input type="hidden" name="member_id" id="memberId" value="<?= (int)($withdrawal['member_id'] ?? $preselected['id'] ?? 0) ?>">
<input type="hidden" name="loan_id" id="loanId" value="<?= (int)($withdrawal['loan_id'] ?? 0) ?>">

<div class="row g-4">
<div class="col-lg-8">

    <!-- Member Selection -->
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center gap-2">
            <i class="bi bi-person-circle text-danger"></i>
            <h6 class="mb-0 fw-semibold">Select Member</h6>
        </div>
        <div class="card-body p-4">
            <label class="form-label fw-semibold" for="memberSearch">
                Search Member <span class="text-danger">*</span>
            </label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" id="memberSearch" class="form-control<?= $cls('member_id') ?>"
                       placeholder="Type name, number or phone…" autocomplete="off"
                       value="<?= $preselected ? htmlspecialchars($preselected['first_name'].' '.$preselected['last_name'].' ('.$preselected['member_number'].')') : '' ?>">
            </div>
            <?php if($err('member_id')): ?>
            <div class="text-danger small mt-1"><?= htmlspecialchars($err('member_id')) ?></div>
            <?php endif; ?>
            <div id="memberDropdown" class="list-group shadow mt-1"
                 style="position:absolute;z-index:1050;width:100%;max-width:480px;display:none;max-height:260px;overflow-y:auto;"></div>

            <div id="memberCard" class="d-none mt-3 p-3 rounded-3 bg-light border">
                <div class="row g-2 small" id="memberCardContent"></div>
                <div id="ineligibleAlert" class="d-none mt-2 alert alert-danger mb-0 py-2 small">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <span id="ineligibleText"></span>
                </div>
            </div>
        </div>
    </div>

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
                    <div class="col-12"><span class="text-muted">Loan ID (Debug)</span><br><strong class="text-info" id="selLoanId">—</strong></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Withdrawal Calculation -->
    <div class="card mb-4" id="savingsSummaryCard">
        <div class="card-header d-flex align-items-center gap-2">
            <i class="bi bi-calculator text-danger"></i>
            <h6 class="mb-0 fw-semibold" id="calcCardTitle">Compulsory Savings — Annual Withdrawal</h6>
            <span class="badge bg-danger-subtle text-danger ms-auto small">Server recalculates independently</span>
        </div>
        <div class="card-body p-4">
            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <div class="detail-label" id="balanceLabel">Compulsory Savings Balance</div>
                    <div class="fw-bold fs-5 text-primary" id="displayBalance">Shs 0.00</div>
                </div>
                <div class="col-sm-6">
                    <div class="detail-label">Maximum Cash Withdrawal (<span id="maxPctLabel">—</span>%)</div>
                    <div class="fw-bold fs-5 text-success" id="displayMax">Shs 0.00</div>
                </div>
            </div>
            <hr>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="requested_amount">
                    Requested Withdrawal Amount (Shs) <span class="text-danger">*</span>
                </label>
                <input type="number" id="requested_amount" name="requested_amount" step="0.01" min="0.01"
                       class="form-control form-control-lg<?= $cls('requested_amount') ?>"
                       value="<?= $v('requested_amount') ?>" placeholder="0.00" disabled required>
                <div class="form-text" id="maxHint"></div>
            </div>
            <div class="row g-3">
                <div class="col-sm-6" id="retainedCol">
                    <div class="p-3 bg-success bg-opacity-10 rounded-3 text-center">
                        <div class="text-success fw-semibold" style="font-size:.7rem;text-transform:uppercase;letter-spacing:.06em">Converts to Share Capital</div>
                        <div class="fw-bold fs-4 text-success" id="displayRetained">Shs 0.00</div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 bg-primary bg-opacity-10 rounded-3 text-center">
                        <div class="text-primary fw-semibold" style="font-size:.7rem;text-transform:uppercase;letter-spacing:.06em" id="afterLabel">Remaining Compulsory Balance</div>
                        <div class="fw-bold fs-4 text-primary" id="displayAfter">Shs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="alert alert-light border small mt-3 mb-0" id="modelAExplainer">
                <i class="bi bi-info-circle me-1"></i>
                Under the approved rule, the entire qualifying compulsory balance is
                consumed in this transaction: whatever is not paid out as cash converts
                fully to Share Capital, leaving a zero compulsory balance.
            </div>
        </div>
    </div>

    <!-- Payment Details -->
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center gap-2">
            <i class="bi bi-cash-coin text-danger"></i>
            <h6 class="mb-0 fw-semibold">Payment Details</h6>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="payment_method">Payment Method <span class="text-danger">*</span></label>
                    <select id="payment_method" name="payment_method" class="form-select" required>
                        <?php foreach($methods as $pm): ?>
                        <option value="<?=$pm?>" <?= ($v('payment_method','Cash')===$pm)?'selected':'' ?>><?=$pm?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="withdrawal_date">Withdrawal Date <span class="text-danger">*</span></label>
                    <input type="date" id="withdrawal_date" name="withdrawal_date"
                           class="form-control" value="<?= $v('withdrawal_date', date('Y-m-d')) ?>"
                           max="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="reference_number">Reference Number</label>
                    <input type="text" id="reference_number" name="reference_number"
                           class="form-control" value="<?= $v('reference_number') ?>"
                           placeholder="Mobile Money code, cheque no…" maxlength="100">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="remarks">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="2"
                              class="form-control" placeholder="Optional notes…"><?= $v('remarks') ?></textarea>
                </div>
            </div>
        </div>
    </div>

</div><!-- /.col-lg-8 -->

<!-- Summary Panel -->
<div class="col-lg-4">
    <div class="card mb-4 sticky-top" style="top:70px;border:1px solid rgba(220,38,38,.25);">
        <div class="card-header d-flex align-items-center gap-2" style="background:rgba(220,38,38,.08)">
            <i class="bi bi-receipt text-danger"></i>
            <h6 class="mb-0 fw-semibold text-danger">Withdrawal Summary</h6>
        </div>
        <div class="card-body p-4">
            <dl class="row mb-0 small">
                <dt class="col-7 text-muted">Withdrawal No.</dt>
                <dd class="col-5 fw-semibold text-danger"><?= htmlspecialchars($wdlNumber) ?></dd>
                <dt class="col-7 text-muted">Type</dt>
                <dd class="col-5 fw-semibold" id="sumType">Annual Compulsory</dd>
                <dt class="col-7 text-muted">Member</dt>
                <dd class="col-5" id="sumMember"><?= $preselected ? htmlspecialchars($preselected['first_name'].' '.$preselected['last_name']) : '—' ?></dd>
                <dt class="col-7 text-muted">Financial Year</dt>
                <dd class="col-5 fw-semibold"><?= $currentYear ?></dd>
                <hr class="my-2">
                <dt class="col-7 text-muted">Requested</dt>
                <dd class="col-5 fw-bold text-danger" id="sumRequested">—</dd>
                <dt class="col-7 text-muted" id="sumRetainedLabel">Share Capital</dt>
                <dd class="col-5 fw-bold text-success" id="sumRetained">—</dd>
            </dl>
        </div>
    </div>
    <div class="d-flex flex-column gap-2">
        <button type="submit" id="submitBtn" class="btn btn-danger w-100 fw-semibold py-2" disabled>
            <i class="bi bi-box-arrow-up-right me-2"></i>Process Withdrawal
        </button>
        <a href="<?=$base?>?page=withdrawals" class="btn btn-outline-secondary w-100">
            <i class="bi bi-x-lg me-1"></i>Cancel
        </a>
    </div>
</div>

</div><!-- /.row -->
</form>

<script>
(function(){
'use strict';
const fmt = n => parseFloat(n||0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g,',');
const setText = (id,v) => { const e=document.getElementById(id); if(e) e.textContent=v; };

let currentType = <?= json_encode($initialType) ?>;
let currentMember = null; // full member payload from AJAX search

// Initialize preselected member if available
<?php if ($preselected): ?>
currentMember = {
    id: <?= (int)$preselected['id'] ?>,
    member_number: <?= json_encode($preselected['member_number']) ?>,
    full_name: <?= json_encode($preselected['first_name'] . ' ' . $preselected['last_name']) ?>,
    compulsory_balance: 0, // Will be loaded from search
    voluntary_balance: 0,
    loan_outstanding: 0,
    compulsory_account_id: null,
    voluntary_account_id: null,
    compulsory_qualified: false,
    already_withdrew_annual: false,
    compulsory_max_withdrawal: 0,
    voluntary_max_withdrawal: 0
};
console.log('Preselected member initialized:', currentMember);
// Load full member details
if (currentMember.member_number) {
    fetch('<?=APP_URL?>/index.php?page=withdrawal-member-search&q=' + encodeURIComponent(currentMember.member_number))
        .then(r => r.json())
        .then(data => {
            if (data.members && data.members.length > 0) {
                currentMember = data.members[0];
                console.log('Preselected member details loaded:', currentMember);
                applyMemberForType();
            }
        })
        .catch(err => console.error('Error loading preselected member details:', err));
}
<?php endif; ?>

const searchEl   = document.getElementById('memberSearch');
const dropdown   = document.getElementById('memberDropdown');
const memberCard = document.getElementById('memberCard');
const memberIdEl = document.getElementById('memberId');
const submitBtn  = document.getElementById('submitBtn');
const amountEl   = document.getElementById('requested_amount');
const typeHidden = document.getElementById('withdrawalTypeHidden');
let timer;

let currentLoan = null; // selected loan for loan_payment type
let memberLoans = []; // list of member's active loans

function updateTypeUI(){
    console.log('=== updateTypeUI called ===');
    console.log('currentType:', currentType);
    console.log('currentMember:', currentMember);
    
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
            console.log('Showing loan card...');
            loanCard.classList.remove('d-none');
            if (currentMember) {
                console.log('Loading loans for member ID:', currentMember.id, 'Member Number:', currentMember.member_number);
                loadMemberLoans(currentMember.id);
            } else {
                console.log('No member selected yet');
            }
        } else {
            loanCard.classList.add('d-none');
            // Clear loan selection when switching away from loan payment
            document.getElementById('loanId').value = '0';
        }
    } else {
        console.error('loanCard element not found!');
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

document.getElementById('tabCompulsory').addEventListener('click', () => { currentType='annual_compulsory'; updateTypeUI(); });
document.getElementById('tabVoluntary').addEventListener('click', () => { currentType='voluntary'; updateTypeUI(); });
document.getElementById('tabLoanPayment').addEventListener('click', () => { currentType='loan_payment'; updateTypeUI(); });

// Load member's active loans for loan_payment type
function loadMemberLoans(memberId) {
    const container = document.getElementById('loanListContainer');
    if (!container) return;
    container.innerHTML = '<div class="text-muted small"><i class="bi bi-hourglass-split me-1"></i>Loading loans...</div>';
    
    // Use member number instead of member ID for the search
    const memberNumber = currentMember ? currentMember.member_number : '';
    if (!memberNumber) {
        console.error('No member number available');
        container.innerHTML = '<div class="alert alert-danger small mb-0">No member selected</div>';
        return;
    }
    
    console.log('Searching for loans with member number:', memberNumber);
    
    fetch('<?=APP_URL?>/index.php?page=repayment-member-search&q=' + encodeURIComponent(memberNumber))
        .then(r => r.json())
        .then(data => {
            console.log('Loan data received:', data); // Debug log
            
            if (!data.members || data.members.length === 0) {
                container.innerHTML = '<div class="alert alert-warning small mb-0"><i class="bi bi-info-circle me-1"></i>No member data found.</div>';
                // Clear loan selection
                document.getElementById('loanId').value = '0';
                document.getElementById('selectedLoanCard').classList.add('d-none');
                return;
            }
            
            const member = data.members[0];
            if (!member.active_loan) {
                container.innerHTML = '<div class="alert alert-warning small mb-0"><i class="bi bi-info-circle me-1"></i>This member has no active loans.</div>';
                // Clear loan selection
                document.getElementById('loanId').value = '0';
                document.getElementById('selectedLoanCard').classList.add('d-none');
                return;
            }
            
            const loan = member.active_loan;
            memberLoans = [loan];
            
            console.log('Loan to select:', loan); // Debug log
            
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
            
            // Automatically select the loan
            selectLoan(loan);
            
            const loanLink = container.querySelector('[data-loan-id]');
            if (loanLink) {
                loanLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    selectLoan(loan);
                });
            }
        })
        .catch(err => {
            console.error('Error loading loans:', err);
            container.innerHTML = '<div class="alert alert-danger small mb-0">Error loading loans. Check console for details.</div>';
        });
}

function selectLoan(loan) {
    if (!loan || !loan.id) {
        console.error('Invalid loan object:', loan);
        return;
    }
    
    console.log('selectLoan called with loan:', loan);
    
    currentLoan = loan;
    const loanIdField = document.getElementById('loanId');
    if (loanIdField) {
        loanIdField.value = loan.id;
        console.log('Set loanId field to:', loan.id);
        console.log('loanId field value is now:', loanIdField.value);
    } else {
        console.error('loanId field not found!');
    }
    
    setText('selLoanNumber', loan.loan_number);
    setText('selLoanType', loan.loan_type_name);
    setText('selLoanTotal', 'Shs ' + fmt(loan.total_payable));
    setText('selLoanOutstanding', 'Shs ' + fmt(loan.outstanding));
    setText('selLoanId', loan.id); // Show the ID on the page
    
    const selectedCard = document.getElementById('selectedLoanCard');
    if (selectedCard) {
        selectedCard.classList.remove('d-none');
    }
    
    const amountHint = document.getElementById('maxHint');
    if (amountHint) {
        amountHint.textContent = 'Loan outstanding: Shs ' + fmt(loan.outstanding);
    }
    
    if (amountEl && currentMember) {
        amountEl.disabled = false;
        const totalBalance = (currentMember.voluntary_balance || 0) + (currentMember.compulsory_balance || 0);
        amountEl.max = Math.min(loan.outstanding, totalBalance).toFixed(2);
        if (submitBtn) submitBtn.disabled = false;
    }
}

// Stage 13-F2 (13E-XSS-01 chain): m.full_name/m.member_number below come
// from a member search AJAX response -- ultimately the same member data a
// CSV import can write. escHtml() is the same safe-templating helper
// already used elsewhere in this codebase (app/views/loans/form.php) --
// it round-trips the string through a detached element's textContent so
// the returned string is HTML-safe to interpolate into a template
// literal, instead of splicing raw attacker-controlled text into markup.
function escHtml(str){ const d=document.createElement('div'); d.textContent=str||''; return d.innerHTML; }

if(searchEl){
    searchEl.addEventListener('input', function(){
        clearTimeout(timer);
        if(this.value.trim().length<2){ if(dropdown) dropdown.style.display='none'; return; }
        timer = setTimeout(()=>{
            fetch('<?=APP_URL?>/index.php?page=withdrawal-member-search&q='+encodeURIComponent(this.value.trim()))
                .then(r=>r.json()).then(data=>{
                    dropdown.innerHTML='';
                    if(!data.members?.length){ dropdown.style.display='none'; return; }
                    data.members.forEach(m=>{
                        const a=document.createElement('a');
                        a.href='#'; a.className='list-group-item list-group-item-action py-2 px-3';
                        a.innerHTML=`<div class="fw-semibold small">${escHtml(m.full_name)}</div>
                                     <div class="text-muted" style="font-size:.75rem">${escHtml(m.member_number)} · Compulsory: Shs ${fmt(m.compulsory_balance)} · Voluntary: Shs ${fmt(m.voluntary_balance)}</div>`;
                        a.addEventListener('click',e=>{e.preventDefault();selectMember(m);});
                        dropdown.appendChild(a);
                    });
                    dropdown.style.display='block';
                }).catch(()=>{});
        },300);
    });
    document.addEventListener('click',e=>{ if(!searchEl.contains(e.target)) dropdown.style.display='none'; });
}

function selectMember(m){
    console.log('=== selectMember called ===');
    console.log('Member data:', m);
    
    memberIdEl.value = m.id;
    searchEl.value   = m.full_name + ' (' + m.member_number + ')';
    dropdown.style.display = 'none';
    currentMember = m;
    
    console.log('currentMember set to:', currentMember);

    document.getElementById('memberCardContent').innerHTML =
        `<div class="col-sm-6"><span class="text-muted">Member</span><br><strong>${escHtml(m.full_name)}</strong></div>
         <div class="col-sm-6"><span class="text-muted">Member No.</span><br><strong>${escHtml(m.member_number)}</strong></div>
         <div class="col-sm-6"><span class="text-muted">Compulsory Balance</span><br><strong class="text-primary">Shs ${fmt(m.compulsory_balance)}</strong></div>
         <div class="col-sm-6"><span class="text-muted">Voluntary Balance</span><br><strong class="text-primary">Shs ${fmt(m.voluntary_balance)}</strong></div>
         <div class="col-sm-6"><span class="text-muted">Loan Outstanding</span><br><strong class="${m.loan_outstanding>0?'text-danger':'text-muted'}">Shs ${fmt(m.loan_outstanding)}</strong></div>`;
    memberCard.classList.remove('d-none');
    setText('sumMember', m.full_name);

    applyMemberForType();
    
    // If loan payment tab is active, load loans immediately
    if (currentType === 'loan_payment') {
        console.log('Loan payment tab is active, loading loans immediately...');
        loadMemberLoans(m.id);
    }
}

function applyMemberForType(){
    const m = currentMember;
    if (!m) return;
    const isAnnual = currentType === 'annual_compulsory';
    const isLoanPayment = currentType === 'loan_payment';
    const alert_ = document.getElementById('ineligibleAlert');
    const alertText = document.getElementById('ineligibleText');

    let ineligible = null;
    if (isAnnual) {
        if (!m.compulsory_account_id) ineligible = 'This member has no compulsory savings account.';
        else if (!m.compulsory_qualified) ineligible = 'This member\'s compulsory account has not met the qualification threshold.';
        else if (m.already_withdrew_annual) ineligible = 'This member has already made the annual withdrawal this financial year.';
    } else if (isLoanPayment) {
        // For loan payments, member needs EITHER voluntary OR compulsory savings (or both)
        const totalBalance = (m.voluntary_balance || 0) + (m.compulsory_balance || 0);
        if (!m.voluntary_account_id && !m.compulsory_account_id) {
            ineligible = 'This member has no savings accounts.';
        } else if (totalBalance <= 0) {
            ineligible = 'This member has no available savings balance.';
        }
    } else {
        // Voluntary withdrawal
        if (!m.voluntary_account_id) ineligible = 'This member has no voluntary savings account.';
    }

    if (ineligible) {
        alertText.textContent = ineligible;
        alert_.classList.remove('d-none');
        submitBtn.disabled = true;
        amountEl.disabled = true;
        setDisplays(0, 0);
        return;
    }
    alert_.classList.add('d-none');
    amountEl.disabled = false;
    submitBtn.disabled = false;

    let balance, maxWithdrawal, pct;
    
    if (isLoanPayment) {
        // For loan payments, show combined balance
        balance = (m.voluntary_balance || 0) + (m.compulsory_balance || 0);
        maxWithdrawal = balance; // Can use all available savings for loan payment
        pct = 100;
        
        setText('displayBalance', 'Shs ' + fmt(balance));
        setText('displayMax', 'Shs ' + fmt(maxWithdrawal));
        setText('maxPctLabel', pct.toFixed(2));
        amountEl.max = maxWithdrawal.toFixed(2);
        document.getElementById('maxHint').textContent = 'Available savings: Voluntary Shs ' + fmt(m.voluntary_balance || 0) + ' + Compulsory Shs ' + fmt(m.compulsory_balance || 0) + ' = Shs ' + fmt(balance);
    } else {
        // Annual compulsory or voluntary withdrawal
        balance = isAnnual ? m.compulsory_balance : m.voluntary_balance;
        maxWithdrawal = isAnnual ? m.compulsory_max_withdrawal : m.voluntary_max_withdrawal;
        pct = balance > 0 ? (maxWithdrawal / balance * 100) : 0;

        setText('displayBalance', 'Shs ' + fmt(balance));
        setText('displayMax', 'Shs ' + fmt(maxWithdrawal));
        setText('maxPctLabel', pct.toFixed(2));
        amountEl.max = maxWithdrawal.toFixed(2);
        document.getElementById('maxHint').textContent = 'Maximum collectible now: Shs ' + fmt(maxWithdrawal);
    }

    calc();
}

function setDisplays(retained, after){
    setText('displayRetained', 'Shs ' + fmt(retained));
    setText('displayAfter', 'Shs ' + fmt(after));
    setText('sumRequested', 'Shs 0.00');
    setText('sumRetained', 'Shs ' + fmt(retained));
}

function calc(){
    if (!currentMember) return;
    const isAnnual = currentType === 'annual_compulsory';
    const isLoanPayment = currentType === 'loan_payment';
    const requested = Math.max(0, parseFloat(amountEl.value) || 0);

    let retained = 0, after = 0, balance;
    
    if (isLoanPayment) {
        // For loan payments, calculate from combined balance
        balance = (currentMember.voluntary_balance || 0) + (currentMember.compulsory_balance || 0);
        retained = 0; // No share capital conversion for loan payments
        after = Math.max(0, balance - requested);
        
        // For loan payment type, show the requested amount as the loan payment amount
        setText('displayRetained', 'Shs ' + fmt(0));
        setText('displayAfter', 'Shs ' + fmt(after));
        setText('sumRequested', 'Shs ' + fmt(requested));
        setText('sumRetained', 'Shs ' + fmt(requested)); // Show loan payment amount
    } else if (isAnnual) {
        // Client-side preview only, mirrors Model A -- server always
        // recalculates authoritatively and never trusts this value.
        balance = currentMember.compulsory_balance;
        retained = Math.max(0, balance - requested);
        after = 0;
        
        setText('displayRetained', 'Shs ' + fmt(retained));
        setText('displayAfter', 'Shs ' + fmt(after));
        setText('sumRequested', 'Shs ' + fmt(requested));
        setText('sumRetained', 'Shs ' + fmt(retained));
    } else {
        // Voluntary withdrawal
        balance = currentMember.voluntary_balance;
        retained = 0;
        after = Math.max(0, balance - requested);
        
        setText('displayRetained', 'Shs ' + fmt(retained));
        setText('displayAfter', 'Shs ' + fmt(after));
        setText('sumRequested', 'Shs ' + fmt(requested));
        setText('sumRetained', 'Shs ' + fmt(retained));
    }
}
amountEl.addEventListener('input', calc);

// Form submit
const form = document.getElementById('wdlForm');
form.addEventListener('submit', function(e){
    const mid = parseInt(memberIdEl.value||0);
    
    console.log('Form submit - Type:', currentType);
    console.log('Form submit - Member ID:', mid);
    console.log('Form submit - Loan ID field value:', document.getElementById('loanId').value);
    
    // Validate member selection
    if(mid<1){
        e.preventDefault(); e.stopPropagation();
        if(searchEl) searchEl.classList.add('is-invalid');
        alert('Please select a member.');
        return;
    }
    
    // For loan_payment type, try to load loan one more time before submitting
    if(currentType === 'loan_payment' && currentMember && (!currentLoan || parseInt(document.getElementById('loanId').value||0) < 1)) {
        e.preventDefault();
        console.log('Loan not loaded, attempting to load now...');
        loadMemberLoans(currentMember.id);
        alert('Please wait for the loan to load, then click Process Withdrawal again.');
        return;
    }
    
    // Validate form
    if(!form.checkValidity()){
        e.preventDefault(); e.stopPropagation();
        const first=form.querySelector(':invalid');
        if(first) first.scrollIntoView({behavior:'smooth',block:'center'});
        return;
    }
    
    console.log('Submitting form...');
    submitBtn.disabled=true;
    submitBtn.innerHTML='<span class="spinner-border spinner-border-sm me-2"></span>Processing…';
    form.classList.add('was-validated');
});

updateTypeUI();
})();
</script>
