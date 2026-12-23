<?php
require_once CORE_PATH . '/Controller.php';
require_once APP_PATH  . '/models/LoanModel.php';

/**
 * LoanDiagnosticController
 * 
 * Emergency diagnostic tool for investigating loan status issues
 * Access: Admin only
 */
class LoanDiagnosticController extends Controller
{
    private LoanModel $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new LoanModel();
        
        // Require admin access
        Session::requireAuth();
        if (!in_array(Session::get('role'), ['admin', 'super_admin', 'manager'])) {
            Session::flash('error', 'Access denied. Admin privileges required.');
            $this->redirect(APP_URL . '/index.php?page=dashboard');
        }
    }

    public function index(): void
    {
        $loanNumber = $_GET['loan_number'] ?? '';
        $action = $_GET['diagnostic_action'] ?? 'view';
        
        $diagnosis = null;
        $loan = null;
        
        if ($loanNumber) {
            $loan = $this->model->findByNumber($loanNumber);
            
            if ($loan) {
                $diagnosis = $this->diagnose($loan['id']);
                
                // Handle fix action
                if ($action === 'fix' && $this->isPost()) {
                    if (!$this->verifyCsrf($_POST['csrf_token'] ?? '')) {
                        Session::flash('error', 'Security token mismatch.');
                    } else {
                        $this->fixLoan($loan);
                        // Refresh data
                        $loan = $this->model->find($loan['id']);
                        $diagnosis = $this->diagnose($loan['id']);
                        Session::flash('success', "Loan {$loanNumber} has been corrected.");
                    }
                }
            }
        }
        
        $this->render('loans/diagnostic', [
            'pageTitle' => 'Loan Diagnostic Tool',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/index.php?page=dashboard'],
                ['label' => 'Loan Diagnostic'],
            ],
            'loanNumber' => $loanNumber,
            'loan' => $loan,
            'diagnosis' => $diagnosis,
        ]);
    }

    private function diagnose(int $loanId): array
    {
        $db = Database::getInstance()->getConnection();
        
        // Get installment stats
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status='paid' THEN 1 ELSE 0 END) as paid_count,
                SUM(amount_due) as total_due,
                SUM(amount_paid) as total_paid
            FROM loan_installments 
            WHERE loan_id = ?
        ");
        $stmt->execute([$loanId]);
        $installments = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get repayment stats
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total,
                COALESCE(SUM(amount_paid), 0) as total_paid,
                COALESCE(SUM(principal_paid), 0) as total_principal,
                COALESCE(SUM(interest_paid), 0) as total_interest
            FROM repayments 
            WHERE loan_id = ?
        ");
        $stmt->execute([$loanId]);
        $repayments = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get recent repayments
        $stmt = $db->prepare("
            SELECT * FROM repayments 
            WHERE loan_id = ? 
            ORDER BY payment_date DESC 
            LIMIT 10
        ");
        $stmt->execute([$loanId]);
        $recentRepayments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'installments' => $installments,
            'repayments' => $repayments,
            'recent_repayments' => $recentRepayments,
        ];
    }

    private function fixLoan(array $loan): void
    {
        if ($loan['status'] === 'completed' && $loan['amount_paid'] == 0) {
            $this->model->update($loan['id'], [
                'status' => 'active',
                'outstanding' => $loan['total_payable']
            ]);
            
            // Log the correction
            $this->model->log(
                (int)Session::get('user_id'),
                'status_corrected',
                "Corrected erroneous completed status via diagnostic tool - loan had no payments recorded"
            );
        }
    }

    private function getCsrf(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function verifyCsrf(string $token): bool
    {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
