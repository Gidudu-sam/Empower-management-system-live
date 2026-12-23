<?php
/**
 * InsuranceController
 * Handles Old Mutual insurance distribution and remittance
 * 
 * Phase 3: Distribution Module
 * Phase 4: Remittance Module
 */

require_once CORE_PATH . '/Controller.php';
require_once APP_PATH . '/models/InsuranceModel.php';

class InsuranceController extends Controller
{
    private InsuranceModel $model;

    public function __construct()
    {
        Session::requireAuth();
        
        // Only admin, treasurer can manage insurance distribution/remittance
        if (!Session::hasRole(['admin', 'treasurer'])) {
            Session::flash('error', 'Access denied. Only admin or treasurer can manage insurance.');
            header('Location: ' . APP_URL . '/index.php?page=dashboard');
            exit;
        }

        $this->model = new InsuranceModel();
    }

    // ================================================================
    // DISTRIBUTION (Phase 3)
    // ================================================================

    /**
     * Show insurance distribution page
     * Lists all loans with undistributed insurance
     */
    public function distributionIndex(): void
    {
        $undistributed = $this->model->getUndistributedInsurance();
        $summary = $this->model->getDistributionSummary();
        $fundBalance = $this->model->getInsuranceFundBalance();

        $this->render('insurance/distribution', [
            'pageTitle' => 'Insurance Distribution',
            'undistributed' => $undistributed,
            'summary' => $summary,
            'fundBalance' => $fundBalance,
            'csrfToken' => $this->getCsrf(),
        ]);
    }

    /**
     * Process insurance distribution
     * Splits insurance fund into premium payable and commission income
     */
    public function distribute(): void
    {
        if (!$this->verifyCsrf($_POST['csrf_token'] ?? '')) {
            Session::flash('error', 'Security token mismatch. Please try again.');
            $this->redirect(APP_URL . '/index.php?page=insurance-distribution');
            return;
        }

        $loanIds = $_POST['loan_ids'] ?? [];
        
        if (empty($loanIds) || !is_array($loanIds)) {
            Session::flash('error', 'Please select at least one loan to distribute.');
            $this->redirect(APP_URL . '/index.php?page=insurance-distribution');
            return;
        }

        try {
            $result = $this->model->distributeInsurance(
                array_map('intval', $loanIds),
                (int)Session::get('user_id')
            );

            Session::flash('success', sprintf(
                'Insurance distributed successfully! %d loans processed. Journal Entry: %s. Premium: UGX %s, Commission: UGX %s.',
                $result['loan_count'],
                $result['entry_number'],
                number_format($result['total_premium'], 2),
                number_format($result['total_commission'], 2)
            ));
        } catch (Exception $e) {
            Session::flash('error', 'Distribution failed: ' . $e->getMessage());
        }

        $this->redirect(APP_URL . '/index.php?page=insurance-distribution');
    }

    /**
     * View distribution history
     */
    public function distributionHistory(): void
    {
        $history = $this->model->getDistributionHistory();

        $this->render('insurance/distribution-history', [
            'pageTitle' => 'Insurance Distribution History',
            'history' => $history,
        ]);
    }

    // ================================================================
    // REMITTANCE (Phase 4)
    // ================================================================

    /**
     * Show remittance page
     * Lists distributed but unremitted insurance
     */
    public function remittanceIndex(): void
    {
        $unremitted = $this->model->getUnremittedInsurance();
        $summary = $this->model->getRemittanceSummary();

        $this->render('insurance/remittance', [
            'pageTitle' => 'Old Mutual Remittance',
            'unremitted' => $unremitted,
            'summary' => $summary,
            'csrfToken' => $this->getCsrf(),
        ]);
    }

    /**
     * Process remittance to Old Mutual
     */
    public function remit(): void
    {
        if (!$this->verifyCsrf($_POST['csrf_token'] ?? '')) {
            Session::flash('error', 'Security token mismatch. Please try again.');
            $this->redirect(APP_URL . '/index.php?page=insurance-remittance');
            return;
        }

        $loanIds = $_POST['loan_ids'] ?? [];
        $paymentMethod = trim($_POST['payment_method'] ?? '');
        $paymentReference = trim($_POST['payment_reference'] ?? '');
        
        if (empty($loanIds) || !is_array($loanIds)) {
            Session::flash('error', 'Please select at least one loan to remit.');
            $this->redirect(APP_URL . '/index.php?page=insurance-remittance');
            return;
        }

        if (empty($paymentMethod)) {
            Session::flash('error', 'Please select a payment method.');
            $this->redirect(APP_URL . '/index.php?page=insurance-remittance');
            return;
        }

        try {
            $result = $this->model->remitToOldMutual(
                array_map('intval', $loanIds),
                (int)Session::get('user_id'),
                $paymentMethod,
                $paymentReference
            );

            Session::flash('success', sprintf(
                'Remittance to Old Mutual successful! %d loans processed. Journal Entry: %s. Amount: UGX %s.',
                $result['loan_count'],
                $result['entry_number'],
                number_format($result['total_premium'], 2)
            ));
        } catch (Exception $e) {
            Session::flash('error', 'Remittance failed: ' . $e->getMessage());
        }

        $this->redirect(APP_URL . '/index.php?page=insurance-remittance');
    }

    /**
     * Export CSV for Old Mutual
     */
    public function exportCsv(): void
    {
        $loanIds = $_GET['loan_ids'] ?? '';
        
        if (empty($loanIds)) {
            Session::flash('error', 'No loans selected for export.');
            $this->redirect(APP_URL . '/index.php?page=insurance-remittance');
            return;
        }

        $ids = array_map('intval', explode(',', $loanIds));
        $loans = $this->model->getLoansForExport($ids);

        if (empty($loans)) {
            Session::flash('error', 'No loans found for export.');
            $this->redirect(APP_URL . '/index.php?page=insurance-remittance');
            return;
        }

        // Generate CSV
        $filename = 'old_mutual_remittance_' . date('Y-m-d') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // Header row
        fputcsv($output, [
            'Loan Number',
            'Member Number',
            'Member Name',
            'Loan Amount',
            'Insurance Amount (4%)',
            'Premium Amount (0.65%)',
            'Disbursement Date',
            'Distribution Date'
        ]);
        
        // Data rows
        foreach ($loans as $loan) {
            fputcsv($output, [
                $loan['loan_number'],
                $loan['member_number'],
                $loan['first_name'] . ' ' . $loan['last_name'],
                number_format($loan['loan_amount'], 2, '.', ''),
                number_format($loan['insurance_amount'], 2, '.', ''),
                number_format($loan['insurance_premium_amount'], 2, '.', ''),
                $loan['disbursement_date'],
                $loan['insurance_distributed_date']
            ]);
        }
        
        fclose($output);
        exit;
    }

    /**
     * View remittance history
     */
    public function remittanceHistory(): void
    {
        $history = $this->model->getRemittanceHistory();

        $this->render('insurance/remittance-history', [
            'pageTitle' => 'Old Mutual Remittance History',
            'history' => $history,
        ]);
    }

    // ================================================================
    // REPORTS
    // ================================================================

    /**
     * Insurance fund dashboard/summary
     */
    public function dashboard(): void
    {
        $fundBalance = $this->model->getInsuranceFundBalance();
        $summary = $this->model->getOverallSummary();
        $recentActivity = $this->model->getRecentActivity();

        $this->render('insurance/dashboard', [
            'pageTitle' => 'Insurance Management',
            'fundBalance' => $fundBalance,
            'summary' => $summary,
            'recentActivity' => $recentActivity,
        ]);
    }

    // ================================================================
    // HELPERS
    // ================================================================

    private function getCsrf(): string
    {
        if (!Session::has('csrf_token')) {
            Session::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('csrf_token');
    }

    private function verifyCsrf(string $token): bool
    {
        $stored = Session::get('csrf_token', '');
        Session::set('csrf_token', bin2hex(random_bytes(32)));
        return hash_equals($stored, $token);
    }
}
