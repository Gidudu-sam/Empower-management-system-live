<?php
/**
 * Loan Extension Controller
 * Allows System Admin and Treasurer to extend loan periods and recalculate interest
 */

require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/Model.php';
require_once CORE_PATH . '/Controller.php';
require_once CORE_PATH . '/Session.php';
require_once APP_PATH . '/models/LoanModel.php';

class LoanExtensionController extends Controller
{
    private $model;

    public function __construct()
    {
        $this->model = new LoanModel();
    }

    /**
     * Undo the last extension for a loan
     */
    public function undo()
    {
        Session::requireAuth();
        
        // Only System Admin and Treasurer can undo extensions
        if (!Session::hasRole(['admin', 'treasurer'])) {
            Session::flash('error', 'Only System Administrators and Treasurers can undo loan extensions.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        $loanId = (int)($_GET['loan_id'] ?? 0);
        
        if (!$loanId) {
            Session::flash('error', 'Loan ID is required.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        $db = $this->model->getDb();
        
        // Get the last extension
        $stmt = $db->prepare("SELECT * FROM loan_extensions WHERE loan_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$loanId]);
        $extension = $stmt->fetch();
        
        if (!$extension) {
            Session::flash('error', 'No extension found for this loan.');
            $this->redirect(APP_URL . '/index.php?page=loan-view&id=' . $loanId);
            return;
        }

        $db->beginTransaction();
        try {
            // Restore loan to previous values
            $oldPeriodText = $extension['old_period_months'] . ' month' . ($extension['old_period_months'] > 1 ? 's' : '');
            $oldMonthlyInstallment = $extension['old_total_payable'] / $extension['old_period_months'];
            
            $stmt = $db->prepare("
                UPDATE loans 
                SET 
                    loan_period_months = ?,
                    loan_period = ?,
                    interest_amount = ?,
                    total_payable = ?,
                    outstanding = ?,
                    monthly_installment = ?,
                    extension_count = GREATEST(0, COALESCE(extension_count, 0) - 1),
                    last_extension_date = NULL,
                    last_extension_months = NULL,
                    last_extension_reason = NULL
                WHERE id = ?
            ");
            
            // Calculate old interest amount
            $loan = $this->model->find($loanId);
            $oldInterestAmount = $extension['old_total_payable'] - (float)$loan['loan_amount'];
            
            $stmt->execute([
                $extension['old_period_months'],
                $oldPeriodText,
                $oldInterestAmount,
                $extension['old_total_payable'],
                $extension['old_total_payable'],
                $oldMonthlyInstallment,
                $loanId
            ]);
            
            // Delete installments added during extension
            $stmt = $db->prepare("
                DELETE FROM loan_installments 
                WHERE loan_id = ? 
                AND installment_no > ?
            ");
            $stmt->execute([$loanId, $extension['old_period_months']]);
            
            // Delete the extension history record
            $stmt = $db->prepare("DELETE FROM loan_extensions WHERE id = ?");
            $stmt->execute([$extension['id']]);
            
            $db->commit();
            
            Session::flash('success', 'Loan extension has been successfully reversed.');
            $this->redirect(APP_URL . '/index.php?page=loan-view&id=' . $loanId);
            
        } catch (Exception $e) {
            $db->rollBack();
            Session::flash('error', 'Failed to undo extension: ' . $e->getMessage());
            $this->redirect(APP_URL . '/index.php?page=loan-view&id=' . $loanId);
        }
    }

    /**
     * Fix incorrect due date before extension
     */
    public function fixDueDate()
    {
        Session::requireAuth();
        
        if (!Session::hasRole(['admin', 'treasurer'])) {
            Session::flash('error', 'Only System Administrators and Treasurers can fix loan dates.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        $loanId = (int)($_GET['loan_id'] ?? 0);
        
        if (!$loanId) {
            Session::flash('error', 'Loan ID is required.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        $loan = $this->model->find($loanId);
        
        if (!$loan) {
            Session::flash('error', 'Loan not found.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        // Calculate correct due date based on issue date + loan period
        $issueDate = $loan['issue_date'];
        $periodMonths = (int)$loan['loan_period_months'];
        $correctDueDate = date('Y-m-d', strtotime($issueDate . ' +' . $periodMonths . ' months'));
        
        // Update the due date
        $db = $this->model->getDb();
        $stmt = $db->prepare("UPDATE loans SET due_date = ? WHERE id = ?");
        $stmt->execute([$correctDueDate, $loanId]);
        
        Session::flash('success', "Due date corrected from {$loan['due_date']} to {$correctDueDate}");
        $this->redirect(APP_URL . '/index.php?page=loan-view&id=' . $loanId);
    }

    /**
     * Show extension form
     */
    public function form()
    {
        Session::requireAuth();
        
        // Only System Admin and Treasurer can extend loans
        if (!Session::hasRole(['admin', 'treasurer'])) {
            Session::flash('error', 'Only System Administrators and Treasurers can extend loans.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        $loanId = (int)($_GET['loan_id'] ?? 0);
        
        if (!$loanId) {
            Session::flash('error', 'Loan ID is required.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        $loan = $this->model->find($loanId);
        
        if (!$loan) {
            Session::flash('error', 'Loan not found.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        // Can only extend active or overdue loans
        if (!in_array($loan['status'], ['active', 'overdue'])) {
            Session::flash('error', 'Only active or overdue loans can be extended.');
            $this->redirect(APP_URL . '/index.php?page=loan-view&id=' . $loanId);
            return;
        }

        // Get member info
        $db = $this->model->getDb();
        $stmt = $db->prepare("
            SELECT first_name, last_name, member_number 
            FROM members 
            WHERE id = ?
        ");
        $stmt->execute([$loan['member_id']]);
        $member = $stmt->fetch();

        // Get current installments summary
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total_installments,
                COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_installments,
                COUNT(CASE WHEN status IN ('pending', 'overdue', 'partial') THEN 1 END) as pending_installments
            FROM loan_installments 
            WHERE loan_id = ?
        ");
        $stmt->execute([$loanId]);
        $installmentStats = $stmt->fetch();

        $this->render('loans/extend', [
            'pageTitle' => 'Extend Loan - ' . APP_NAME,
            'breadcrumbs' => [
                ['label' => 'Loans', 'url' => APP_URL . '/index.php?page=loans'],
                ['label' => $loan['loan_number'], 'url' => APP_URL . '/index.php?page=loan-view&id=' . $loanId],
                ['label' => 'Extend Loan'],
            ],
            'loan' => $loan,
            'member' => $member,
            'installmentStats' => $installmentStats,
            'csrfToken' => $this->getCsrf(),
            'success' => Session::flash('success'),
            'error' => Session::flash('error'),
        ], 'main');
    }

    /**
     * Process loan extension
     */
    public function extend()
    {
        Session::requireAuth();
        
        // Only System Admin and Treasurer can extend loans
        if (!Session::hasRole(['admin', 'treasurer'])) {
            Session::flash('error', 'Only System Administrators and Treasurers can extend loans.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        if (!$this->isPost()) {
            Session::flash('error', 'Invalid request method.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        if (!$this->verifyCsrf($_POST['csrf_token'] ?? '')) {
            Session::flash('error', 'Security token mismatch. Please try again.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        $loanId = (int)($_POST['loan_id'] ?? 0);
        $additionalMonths = (int)($_POST['additional_months'] ?? 0);
        $additionalInterestRate = (float)($_POST['additional_interest_rate'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');

        // Validation
        if (!$loanId || $additionalMonths <= 0) {
            Session::flash('error', 'Invalid loan or extension period.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        if ($additionalMonths > 12) {
            Session::flash('error', 'Cannot extend by more than 12 months at a time.');
            $this->redirect(APP_URL . '/index.php?page=loan-extension-form&loan_id=' . $loanId);
            return;
        }

        if ($additionalInterestRate < 0 || $additionalInterestRate > 50) {
            Session::flash('error', 'Interest rate must be between 0% and 50%.');
            $this->redirect(APP_URL . '/index.php?page=loan-extension-form&loan_id=' . $loanId);
            return;
        }

        if (empty($reason)) {
            Session::flash('error', 'Extension reason is required.');
            $this->redirect(APP_URL . '/index.php?page=loan-extension-form&loan_id=' . $loanId);
            return;
        }

        $loan = $this->model->find($loanId);
        
        if (!$loan) {
            Session::flash('error', 'Loan not found.');
            $this->redirect(APP_URL . '/index.php?page=loans');
            return;
        }

        // Can only extend active or overdue loans
        if (!in_array($loan['status'], ['active', 'overdue'])) {
            Session::flash('error', 'Only active or overdue loans can be extended.');
            $this->redirect(APP_URL . '/index.php?page=loan-view&id=' . $loanId);
            return;
        }

        try {
            $userId = (int)Session::get('user_id');
            $result = $this->processExtension($loan, $additionalMonths, $additionalInterestRate, $reason, $userId);
            
            // Log the extension
            $this->model->log(
                $userId,
                'loan_extended',
                "Extended loan {$loan['loan_number']} by {$additionalMonths} month(s) with {$additionalInterestRate}% additional interest. " .
                "New total: UGX " . number_format($result['new_total_payable'], 0) . ". Reason: {$reason}"
            );

            Session::flash('success', 
                "Loan extended successfully! " .
                "New period: {$result['new_period']}. " .
                "New total payable: UGX " . number_format($result['new_total_payable'], 0) . ". " .
                "Additional interest: UGX " . number_format($result['additional_interest'], 0) . "."
            );
            
            $this->redirect(APP_URL . '/index.php?page=loan-view&id=' . $loanId);
        } catch (Exception $e) {
            Session::flash('error', 'Extension failed: ' . $e->getMessage());
            $this->redirect(APP_URL . '/index.php?page=loan-extension-form&loan_id=' . $loanId);
        }
    }

    /**
     * Process the loan extension
     */
    private function processExtension(array $loan, int $additionalMonths, float $additionalInterestRate, string $reason, int $userId)
    {
        $db = $this->model->getDb();
        
        // Ensure loan_extensions table exists BEFORE starting transaction
        // (DDL statements auto-commit, so must be done outside transaction)
        $this->ensureExtensionTableExists();
        
        $db->beginTransaction();
        try {
            // Calculate new values
            $currentPeriodMonths = (int)$loan['loan_period_months'];
            $newPeriodMonths = $currentPeriodMonths + $additionalMonths;
            
            $loanAmount = (float)$loan['loan_amount'];
            $currentOutstanding = (float)$loan['outstanding'];
            
            // Calculate additional interest: Flat rate per period based on ORIGINAL PRINCIPAL
            // Interest per month = (Principal × Rate) / 100
            // Total additional interest = Interest per month × Number of additional months
            $interestPerMonth = ($loanAmount * $additionalInterestRate) / 100;
            $additionalInterest = $interestPerMonth * $additionalMonths;
            
            $currentTotalPayable = (float)$loan['total_payable'];
            $currentInterestAmount = (float)$loan['interest_amount'];
            
            $newInterestAmount = $currentInterestAmount + $additionalInterest;
            $newTotalPayable = $currentTotalPayable + $additionalInterest;
            $newOutstanding = $currentOutstanding + $additionalInterest;
            
            // Calculate new monthly installment
            $newMonthlyInstallment = $newTotalPayable / $newPeriodMonths;
            
            // Calculate new due date
            $currentDueDate = $loan['due_date'];
            $newDueDate = date('Y-m-d', strtotime($currentDueDate . ' +' . $additionalMonths . ' months'));
            
            // Update loan record
            $stmt = $db->prepare("
                UPDATE loans 
                SET 
                    loan_period_months = ?,
                    loan_period = ?,
                    interest_amount = ?,
                    total_payable = ?,
                    outstanding = ?,
                    monthly_installment = ?,
                    due_date = ?,
                    extension_count = COALESCE(extension_count, 0) + 1,
                    last_extension_date = NOW(),
                    last_extension_months = ?,
                    last_extension_reason = ?
                WHERE id = ?
            ");
            
            $newPeriodText = $newPeriodMonths . ' month' . ($newPeriodMonths > 1 ? 's' : '');
            
            $stmt->execute([
                $newPeriodMonths,
                $newPeriodText,
                $newInterestAmount,
                $newTotalPayable,
                $newOutstanding,
                $newMonthlyInstallment,
                $newDueDate,
                $additionalMonths,
                $reason,
                $loan['id']
            ]);
            
            // Generate new installments for the extended period
            // For extensions, each additional month should have its own interest payment
            // NOT a recalculated average of the total
            $this->generateExtensionInstallments(
                $loan['id'],
                $additionalMonths,
                $interestPerMonth,  // Changed: Use interest per month, not recalculated average
                $currentDueDate
            );
            
            // Record extension in history table (create if doesn't exist)
            $this->recordExtensionHistory(
                $loan['id'],
                $userId,
                $additionalMonths,
                $additionalInterestRate,
                $additionalInterest,
                $currentPeriodMonths,
                $newPeriodMonths,
                $currentTotalPayable,
                $newTotalPayable,
                $reason
            );
            
            $db->commit();
            
            return [
                'new_period' => $newPeriodText,
                'new_total_payable' => $newTotalPayable,
                'new_outstanding' => $newOutstanding,
                'additional_interest' => $additionalInterest,
                'new_due_date' => $newDueDate,
            ];
            
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Generate new installments for the extended period
     */
    private function generateExtensionInstallments(int $loanId, int $additionalMonths, float $monthlyInstallment, string $lastDueDate)
    {
        $db = $this->model->getDb();
        
        // Get the last installment number
        $stmt = $db->prepare("
            SELECT MAX(installment_no) as last_number 
            FROM loan_installments 
            WHERE loan_id = ?
        ");
        $stmt->execute([$loanId]);
        $lastNumber = (int)($stmt->fetchColumn() ?? 0);
        
        // Generate new installments
        for ($i = 1; $i <= $additionalMonths; $i++) {
            $installmentNumber = $lastNumber + $i;
            $dueDate = date('Y-m-d', strtotime($lastDueDate . ' +' . $i . ' months'));
            
            $stmt = $db->prepare("
                INSERT INTO loan_installments 
                (loan_id, installment_no, due_date, amount_due, amount_paid, status, payment_type, created_at)
                VALUES (?, ?, ?, ?, 0, 'pending', 'installment', NOW())
            ");
            
            $stmt->execute([
                $loanId,
                $installmentNumber,
                $dueDate,
                $monthlyInstallment
            ]);
        }
    }

    /**
     * Ensure loan_extensions table exists
     * Must be called OUTSIDE of any transaction (DDL auto-commits)
     */
    private function ensureExtensionTableExists()
    {
        $db = $this->model->getDb();
        
        $db->exec("
            CREATE TABLE IF NOT EXISTS loan_extensions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                loan_id INT NOT NULL,
                extended_by INT NOT NULL,
                extension_months INT NOT NULL,
                additional_interest_rate DECIMAL(5,2) NOT NULL,
                additional_interest_amount DECIMAL(15,2) NOT NULL,
                old_period_months INT NOT NULL,
                new_period_months INT NOT NULL,
                old_total_payable DECIMAL(15,2) NOT NULL,
                new_total_payable DECIMAL(15,2) NOT NULL,
                reason TEXT NOT NULL,
                extended_at DATETIME NOT NULL,
                INDEX idx_loan_id (loan_id),
                INDEX idx_extended_by (extended_by),
                INDEX idx_extended_at (extended_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    /**
     * Record extension history
     */
    private function recordExtensionHistory(
        int $loanId,
        int $userId,
        int $additionalMonths,
        float $additionalInterestRate,
        float $additionalInterest,
        int $oldPeriodMonths,
        int $newPeriodMonths,
        float $oldTotalPayable,
        float $newTotalPayable,
        string $reason
    ) {
        $db = $this->model->getDb();
        
        // Insert history record (table should already exist)
        $stmt = $db->prepare("
            INSERT INTO loan_extensions 
            (loan_id, extended_by, extension_months, additional_interest_rate, additional_interest_amount,
             old_period_months, new_period_months, old_total_payable, new_total_payable, reason, extended_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $loanId,
            $userId,
            $additionalMonths,
            $additionalInterestRate,
            $additionalInterest,
            $oldPeriodMonths,
            $newPeriodMonths,
            $oldTotalPayable,
            $newTotalPayable,
            $reason
        ]);
    }
    
    /**
     * Generate and return a CSRF token
     */
    private function getCsrf()
    {
        if (!Session::has('csrf_token')) {
            Session::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('csrf_token');
    }
    
    /**
     * Verify CSRF token
     */
    private function verifyCsrf($token)
    {
        $stored = Session::get('csrf_token', '');
        return hash_equals($stored, $token);
    }
}
