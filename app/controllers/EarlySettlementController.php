<?php
require_once CORE_PATH . '/Controller.php';
require_once APP_PATH . '/models/EarlySettlementModel.php';
require_once APP_PATH . '/models/LoanModel.php';
require_once APP_PATH . '/models/MemberModel.php';
require_once APP_PATH . '/services/EarlySettlementService.php';

/**
 * Early Settlement Controller
 * 
 * Handles early loan settlement workflow:
 * - Request settlement quotation (loans_officer, cashier)
 * - Approve/reject (treasurer only)
 * - Process payment (cashier only)
 * - View history
 */
class EarlySettlementController extends Controller
{
    private $model;
    private $loanModel;
    private $memberModel;
    private $service;
    
    public function __construct()
    {
        $this->model = new EarlySettlementModel();
        $this->loanModel = new LoanModel();
        $this->memberModel = new MemberModel();
        $this->service = new EarlySettlementService();
    }
    
    /**
     * Initiators: loans_officer and cashier
     */
    private function requireInitiatorAccess(): void
    {
        Session::requireAuth();
        if (!Session::hasRole(['admin', 'treasurer', 'loans_officer', 'cashier'])) {
            Session::flash('error', 'Access denied. Only admin, treasurer, loans officer, or cashier can initiate early settlement.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            exit;
        }
    }
    
    /**
     * Approver: treasurer only
     */
    private function requireTreasurerAccess(): void
    {
        Session::requireAuth();
        if (!Session::hasRole(['admin', 'treasurer'])) {
            Session::flash('error', 'Access denied. Only admin or treasurer can approve early settlements.');
            $this->redirect(APP_URL . '/index.php?page=early-settlement-pending');
            exit;
        }
    }
    
    /**
     * Payment processor: cashier only
     */
    private function requireCashierAccess(): void
    {
        Session::requireAuth();
        if (!Session::hasRole(['admin', 'cashier', 'treasurer'])) {
            Session::flash('error', 'Access denied. Only admin, treasurer, or cashier can process settlement payments.');
            $this->redirect(APP_URL . '/index.php?page=early-settlement-approved');
            exit;
        }
    }
    
    /**
     * Request settlement quotation form
     */
    public function request(): void
    {
        $this->requireInitiatorAccess();
        
        $loanId = (int)($_GET['loan_id'] ?? 0);
        if (!$loanId) {
            Session::flash('error', 'Loan ID is required.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }
        
        $loan = $this->loanModel->find($loanId);
        if (!$loan) {
            Session::flash('error', 'Loan not found.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }
        
        $member = $this->memberModel->find((int)$loan['member_id']);
        
        // Check if there's already an active settlement request
        $existingSettlements = $this->model->getByLoanId($loanId);
        $activeSettlement = null;
        foreach ($existingSettlements as $s) {
            if (in_array($s['status'], ['draft', 'pending_approval', 'approved'])) {
                $activeSettlement = $s;
                break;
            }
        }
        
        $this->render('early_settlement/request', [
            'loan' => $loan,
            'member' => $member,
            'activeSettlement' => $activeSettlement,
            'existingSettlements' => $existingSettlements
        ]);
    }
    
    /**
     * Calculate and display quotation
     */
    public function calculate(): void
    {
        $this->requireInitiatorAccess();
        
        try {
            $loanId = (int)($_POST['loan_id'] ?? 0);
            $settlementDate = $_POST['settlement_date'] ?? date('Y-m-d');
            
            if (!$loanId) {
                throw new InvalidArgumentException('Loan ID is required.');
            }
            
            // Calculate settlement
            $calculation = $this->model->calculateSettlement($loanId, $settlementDate);
            
            $loan = $this->loanModel->find($loanId);
            $member = $this->memberModel->find((int)$loan['member_id']);
            
            $this->render('early_settlement/quotation', [
                'loan' => $loan,
                'member' => $member,
                'calculation' => $calculation,
                'settlementDate' => $settlementDate
            ]);
            
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect(APP_URL . '/index.php?page=early-settlement-request&loan_id=' . ($loanId ?? 0));
        }
    }
    
    /**
     * Save quotation and optionally submit for approval
     */
    public function save(): void
    {
        $this->requireInitiatorAccess();
        
        try {
            $loanId = (int)($_POST['loan_id'] ?? 0);
            $settlementDate = $_POST['settlement_date'] ?? date('Y-m-d');
            $submitForApproval = isset($_POST['submit_for_approval']);
            
            if (!$loanId) {
                throw new InvalidArgumentException('Loan ID is required.');
            }
            
            // Calculate settlement
            $calculation = $this->model->calculateSettlement($loanId, $settlementDate);
            
            // Add workflow data
            $calculation['initiated_by'] = Session::get('user_id');
            $calculation['status'] = $submitForApproval ? 'pending_approval' : 'draft';
            
            // Create settlement record
            $settlementId = $this->model->create($calculation);
            
            if ($submitForApproval) {
                Session::flash('success', 'Early settlement request submitted for Treasurer approval.');
                $this->redirect(APP_URL . '/index.php?page=early-settlement-view&id=' . $settlementId);
            } else {
                Session::flash('success', 'Early settlement quotation saved as draft.');
                $this->redirect(APP_URL . '/index.php?page=early-settlement-view&id=' . $settlementId);
            }
            
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect(APP_URL . '/index.php?page=early-settlement-request&loan_id=' . ($loanId ?? 0));
        }
    }
    
    /**
     * View settlement details
     */
    public function view(): void
    {
        Session::requireAuth();
        
        $settlementId = (int)($_GET['id'] ?? 0);
        if (!$settlementId) {
            Session::flash('error', 'Settlement ID is required.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }
        
        $settlement = $this->model->find($settlementId);
        if (!$settlement) {
            Session::flash('error', 'Settlement not found.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }
        
        $loan = $this->loanModel->find((int)$settlement['loan_id']);
        $member = $this->memberModel->find((int)$settlement['member_id']);
        
        // Check if expired
        $isExpired = $this->model->isExpired($settlement);
        
        $this->render('early_settlement/view', [
            'settlement' => $settlement,
            'loan' => $loan,
            'member' => $member,
            'isExpired' => $isExpired
        ]);
    }
    
    /**
     * Pending approvals (Treasurer view)
     */
    public function pendingApprovals(): void
    {
        $this->requireTreasurerAccess();
        
        $settlements = $this->model->getPendingApprovals();
        
        $this->render('early_settlement/pending_approvals', [
            'settlements' => $settlements
        ]);
    }
    
    /**
     * Approve settlement (Treasurer only)
     */
    public function approve(): void
    {
        $this->requireTreasurerAccess();
        
        try {
            $settlementId = (int)($_POST['settlement_id'] ?? 0);
            if (!$settlementId) {
                throw new InvalidArgumentException('Settlement ID is required.');
            }
            
            $userId = Session::get('user_id');
            $this->model->approve($settlementId, $userId);
            
            Session::flash('success', 'Early settlement approved successfully. Valid for 3 calendar days.');
            $this->redirect(APP_URL . '/index.php?page=early-settlement-view&id=' . $settlementId);
            
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect(APP_URL . '/index.php?page=early-settlement-pending');
        }
    }
    
    /**
     * Reject settlement (Treasurer only)
     */
    public function reject(): void
    {
        $this->requireTreasurerAccess();
        
        try {
            $settlementId = (int)($_POST['settlement_id'] ?? 0);
            $reason = trim($_POST['rejection_reason'] ?? '');
            
            if (!$settlementId) {
                throw new InvalidArgumentException('Settlement ID is required.');
            }
            
            if (empty($reason)) {
                throw new InvalidArgumentException('Rejection reason is required.');
            }
            
            $userId = Session::get('user_id');
            $this->model->reject($settlementId, $userId, $reason);
            
            Session::flash('success', 'Early settlement rejected.');
            $this->redirect(APP_URL . '/index.php?page=early-settlement-pending');
            
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect(APP_URL . '/index.php?page=early-settlement-pending');
        }
    }
    
    /**
     * Approved settlements ready for payment (Cashier view)
     */
    public function approvedForPayment(): void
    {
        $this->requireCashierAccess();
        
        $settlements = $this->model->getApprovedForPayment();
        
        // Mark expired ones
        foreach ($settlements as &$settlement) {
            $settlement['is_expired'] = $this->model->isExpired($settlement);
        }
        
        $this->render('early_settlement/approved_for_payment', [
            'settlements' => $settlements
        ]);
    }
    
    /**
     * Payment form (Cashier)
     */
    public function paymentForm(): void
    {
        $this->requireCashierAccess();
        
        $settlementId = (int)($_GET['id'] ?? 0);
        if (!$settlementId) {
            Session::flash('error', 'Settlement ID is required.');
            $this->redirect(APP_URL . '/index.php?page=early-settlement-approved');
            return;
        }
        
        $settlement = $this->model->find($settlementId);
        if (!$settlement) {
            Session::flash('error', 'Settlement not found.');
            $this->redirect(APP_URL . '/index.php?page=early-settlement-approved');
            return;
        }
        
        $loan = $this->loanModel->find((int)$settlement['loan_id']);
        $member = $this->memberModel->find((int)$settlement['member_id']);
        
        // Check if expired
        if ($this->model->isExpired($settlement)) {
            Session::flash('error', 'Settlement approval has expired. Cannot process payment.');
            $this->redirect(APP_URL . '/index.php?page=early-settlement-view&id=' . $settlementId);
            return;
        }
        
        $this->render('early_settlement/payment_form', [
            'settlement' => $settlement,
            'loan' => $loan,
            'member' => $member
        ]);
    }
    
    /**
     * Process payment (Cashier only)
     */
    public function processPayment(): void
    {
        $this->requireCashierAccess();
        
        try {
            $settlementId = (int)($_POST['settlement_id'] ?? 0);
            
            if (!$settlementId) {
                throw new InvalidArgumentException('Settlement ID is required.');
            }
            
            // Prepare payment data
            $paymentData = [
                'amount_paid' => (float)($_POST['amount_paid'] ?? 0),
                'payment_method' => $_POST['payment_method'] ?? 'Cash',
                'payment_date' => $_POST['payment_date'] ?? date('Y-m-d'),
                'received_by' => Session::get('user_id'),
                'notes' => trim($_POST['notes'] ?? '')
            ];
            
            // Process settlement payment (atomic transaction)
            $result = $this->service->processSettlementPayment($settlementId, $paymentData);
            
            if ($result['success']) {
                Session::flash('success', $result['message']);
                $this->redirect(APP_URL . '/index.php?page=early-settlement-view&id=' . $settlementId);
            } else {
                throw new Exception($result['message'] ?? 'Payment processing failed.');
            }
            
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect(APP_URL . '/index.php?page=early-settlement-payment&id=' . ($settlementId ?? 0));
        }
    }
    
    /**
     * Settlement history
     */
    public function history(): void
    {
        Session::requireAuth();
        
        $loanId = (int)($_GET['loan_id'] ?? 0);
        
        if ($loanId) {
            $settlements = $this->model->getByLoanId($loanId);
            $loan = $this->loanModel->find($loanId);
        } else {
            // All settlements
            $stmt = $this->model->getDb()->query(
                "SELECT els.*, l.loan_number, m.first_name, m.last_name, m.member_number
                 FROM early_loan_settlements els
                 JOIN loans l ON l.id = els.loan_id
                 JOIN members m ON m.id = els.member_id
                 ORDER BY els.created_at DESC
                 LIMIT 100"
            );
            $settlements = $stmt->fetchAll();
            $loan = null;
        }
        
        $this->render('early_settlement/history', [
            'settlements' => $settlements,
            'loan' => $loan
        ]);
    }
}



