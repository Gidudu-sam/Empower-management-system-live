<?php
/**
 * JournalController
 * Complete Journal Entries viewing and tracing system
 * 
 * Features:
 * - View all journal entries
 * - Detailed entry view with drill-down
 * - Account ledger with running balances
 * - Search and filter capabilities
 * - Export functionality
 * - Links to source transactions
 */

require_once CORE_PATH . '/Controller.php';
require_once APP_PATH . '/models/JournalModel.php';

class JournalController extends Controller
{
    private JournalModel $model;

    public function __construct()
    {
        Session::requireAuth();
        
        // Only admin, treasurer, accountant can access
        if (!Session::hasRole(['admin', 'treasurer', 'accountant'])) {
            Session::flash('error', 'Access denied. Only admin, treasurer, or accountant can view journal entries.');
            header('Location: ' . APP_URL . '/index.php?page=dashboard');
            exit;
        }

        $this->model = new JournalModel();
    }

    /**
     * Journal Entries listing page
     */
    public function index(): void
    {
        // Get filters from request
        $filters = [
            'date_from' => $_GET['date_from'] ?? date('Y-m-01'), // First day of current month
            'date_to' => $_GET['date_to'] ?? date('Y-m-t'),       // Last day of current month
            'module' => $_GET['module'] ?? '',
            'account_id' => $_GET['account_id'] ?? '',
            'search' => $_GET['search'] ?? '',
            'page' => (int)($_GET['pg'] ?? 1),
            'per_page' => 50
        ];

        // Get entries with pagination
        $result = $this->model->getJournalEntries($filters);
        
        // Get filter options
        $modules = $this->model->getModules();
        $accounts = $this->model->getAccounts();

        $this->render('journal/index', [
            'pageTitle' => 'Journal Entries',
            'entries' => $result['entries'],
            'pagination' => $result['pagination'],
            'filters' => $filters,
            'modules' => $modules,
            'accounts' => $accounts,
        ]);
    }

    /**
     * View detailed journal entry
     */
    public function view(): void
    {
        $entryId = (int)($_GET['id'] ?? 0);
        
        if (!$entryId) {
            Session::flash('error', 'Journal entry not found.');
            $this->redirect(APP_URL . '/index.php?page=journal-entries');
            return;
        }

        $entry = $this->model->getEntry($entryId);
        
        if (!$entry) {
            Session::flash('error', 'Journal entry not found.');
            $this->redirect(APP_URL . '/index.php?page=journal-entries');
            return;
        }

        $lines = $this->model->getEntryLines($entryId);

        $this->render('journal/view', [
            'pageTitle' => 'Journal Entry: ' . $entry['entry_number'],
            'entry' => $entry,
            'lines' => $lines,
        ]);
    }

    /**
     * Account Ledger view
     */
    public function accountLedger(): void
    {
        $accountId = (int)($_GET['account_id'] ?? 0);
        
        if (!$accountId) {
            Session::flash('error', 'Please select an account.');
            $this->redirect(APP_URL . '/index.php?page=journal-entries');
            return;
        }

        // Get filters
        $filters = [
            'date_from' => $_GET['date_from'] ?? date('Y-m-01'),
            'date_to' => $_GET['date_to'] ?? date('Y-m-t'),
        ];

        // Get account details
        $account = $this->model->getAccount($accountId);
        
        if (!$account) {
            Session::flash('error', 'Account not found.');
            $this->redirect(APP_URL . '/index.php?page=journal-entries');
            return;
        }

        // Get account transactions
        $transactions = $this->model->getAccountTransactions($accountId, $filters);
        
        // Calculate opening balance
        $openingBalance = $this->model->getAccountBalanceBeforeDate($accountId, $filters['date_from']);

        $this->render('journal/account-ledger', [
            'pageTitle' => 'Account Ledger: ' . $account['account_number'] . ' - ' . $account['account_name'],
            'account' => $account,
            'transactions' => $transactions,
            'openingBalance' => $openingBalance,
            'filters' => $filters,
        ]);
    }

    /**
     * Export journal entries to CSV
     */
    public function exportCsv(): void
    {
        // Get filters
        $filters = [
            'date_from' => $_GET['date_from'] ?? date('Y-m-01'),
            'date_to' => $_GET['date_to'] ?? date('Y-m-t'),
            'module' => $_GET['module'] ?? '',
            'account_id' => $_GET['account_id'] ?? '',
            'search' => $_GET['search'] ?? '',
            'page' => 1,
            'per_page' => 10000 // Export all matching
        ];

        $result = $this->model->getJournalEntries($filters);
        $entries = $result['entries'];

        // Generate CSV
        $filename = 'journal_entries_' . date('Y-m-d') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // Header row
        fputcsv($output, [
            'Entry Number',
            'Date',
            'Description',
            'Module',
            'Type',
            'Total Amount',
            'Status'
        ]);
        
        // Data rows
        foreach ($entries as $entry) {
            fputcsv($output, [
                $entry['entry_number'],
                $entry['entry_date'],
                $entry['description'],
                $entry['source_module'] ?? 'Manual',
                $entry['source_reference_type'] ?? 'N/A',
                number_format($entry['total_amount'], 2, '.', ''),
                $entry['status'] ?? 'posted'
            ]);
        }
        
        fclose($output);
        exit;
    }

    /**
     * Export account ledger to CSV
     */
    public function exportLedgerCsv(): void
    {
        $accountId = (int)($_GET['account_id'] ?? 0);
        
        if (!$accountId) {
            Session::flash('error', 'Please select an account.');
            $this->redirect(APP_URL . '/index.php?page=journal-entries');
            return;
        }

        $filters = [
            'date_from' => $_GET['date_from'] ?? date('Y-m-01'),
            'date_to' => $_GET['date_to'] ?? date('Y-m-t'),
        ];

        $account = $this->model->getAccount($accountId);
        $transactions = $this->model->getAccountTransactions($accountId, $filters);
        $openingBalance = $this->model->getAccountBalanceBeforeDate($accountId, $filters['date_from']);

        // Generate CSV
        $filename = 'ledger_' . $account['account_number'] . '_' . date('Y-m-d') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // Header
        fputcsv($output, ['Account:', $account['account_number'] . ' - ' . $account['account_name']]);
        fputcsv($output, ['Period:', $filters['date_from'] . ' to ' . $filters['date_to']]);
        fputcsv($output, []);
        
        // Column headers
        fputcsv($output, [
            'Date',
            'Entry Number',
            'Description',
            'Debit',
            'Credit',
            'Balance'
        ]);
        
        // Opening balance
        fputcsv($output, [
            '',
            '',
            'Opening Balance',
            '',
            '',
            number_format($openingBalance, 2, '.', '')
        ]);
        
        // Transactions
        $runningBalance = $openingBalance;
        foreach ($transactions as $txn) {
            $runningBalance += ($txn['credit'] - $txn['debit']);
            fputcsv($output, [
                $txn['entry_date'],
                $txn['entry_number'],
                $txn['description'],
                $txn['debit'] > 0 ? number_format($txn['debit'], 2, '.', '') : '',
                $txn['credit'] > 0 ? number_format($txn['credit'], 2, '.', '') : '',
                number_format($runningBalance, 2, '.', '')
            ]);
        }
        
        // Closing balance
        fputcsv($output, []);
        fputcsv($output, [
            '',
            '',
            'Closing Balance',
            '',
            '',
            number_format($runningBalance, 2, '.', '')
        ]);
        
        fclose($output);
        exit;
    }

    /**
     * Quick search for AJAX
     */
    public function quickSearch(): void
    {
        $query = $_GET['q'] ?? '';
        
        if (strlen($query) < 2) {
            echo json_encode([]);
            exit;
        }

        $results = $this->model->quickSearch($query);
        
        header('Content-Type: application/json');
        echo json_encode($results);
        exit;
    }

    /**
     * Show reversal confirmation page
     */
    public function reverseConfirm(): void
    {
        // Only System Admin and Treasurer can reverse
        if (!Session::hasRole(['admin', 'system_admin', 'treasurer'])) {
            Session::flash('error', 'Access denied. Only System Admin or Treasurer can reverse journal entries.');
            $this->redirect(APP_URL . '/index.php?page=journal-entries');
            return;
        }

        $entryId = (int)($_GET['id'] ?? 0);
        
        if (!$entryId) {
            Session::flash('error', 'Journal entry not found.');
            $this->redirect(APP_URL . '/index.php?page=journal-entries');
            return;
        }

        // Get entry and check if can reverse
        $entry = $this->model->getEntry($entryId);
        $lines = $this->model->getEntryLines($entryId);
        $canReverse = $this->model->canReverse($entryId);

        if (!$entry) {
            Session::flash('error', 'Journal entry not found.');
            $this->redirect(APP_URL . '/index.php?page=journal-entries');
            return;
        }

        $this->render('journal/reverse-confirm', [
            'pageTitle' => 'Reverse Journal Entry',
            'entry' => $entry,
            'lines' => $lines,
            'canReverse' => $canReverse,
            'csrfToken' => $this->getCsrf(),
        ]);
    }

    /**
     * Process the reversal
     */
    public function reverseProcess(): void
    {
        // Only System Admin and Treasurer can reverse
        if (!Session::hasRole(['admin', 'system_admin', 'treasurer'])) {
            Session::flash('error', 'Access denied. Only System Admin or Treasurer can reverse journal entries.');
            $this->redirect(APP_URL . '/index.php?page=journal-entries');
            return;
        }

        if (!$this->verifyCsrf($_POST['csrf_token'] ?? '')) {
            Session::flash('error', 'Security token mismatch. Please try again.');
            $this->redirect(APP_URL . '/index.php?page=journal-entries');
            return;
        }

        $entryId = (int)($_POST['entry_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');

        // Validate
        if (!$entryId) {
            Session::flash('error', 'Invalid entry ID.');
            $this->redirect(APP_URL . '/index.php?page=journal-entries');
            return;
        }

        if (strlen($reason) < 10) {
            Session::flash('error', 'Reversal reason must be at least 10 characters.');
            $this->redirect(APP_URL . '/index.php?page=journal-reverse-confirm&id=' . $entryId);
            return;
        }

        try {
            $result = $this->model->reverseEntry(
                $entryId,
                (int)Session::get('user_id'),
                $reason
            );

            Session::flash('success', sprintf(
                'Journal entry reversed successfully! Original: %s, Reversal: %s',
                $result['original_entry_number'],
                $result['reversal_entry_number']
            ));

            $this->redirect(APP_URL . '/index.php?page=journal-view&id=' . $result['reversal_entry_id']);

        } catch (Exception $e) {
            Session::flash('error', 'Reversal failed: ' . $e->getMessage());
            $this->redirect(APP_URL . '/index.php?page=journal-reverse-confirm&id=' . $entryId);
        }
    }

    /**
     * Get/verify CSRF token
     */
    private function getCsrf(): string
    {
        if (!Session::has('csrf_token')) {
            Session::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('csrf_token');
    }

    /**
     * Verify CSRF token
     */
    private function verifyCsrf(string $token): bool
    {
        $stored = Session::get('csrf_token', '');
        Session::set('csrf_token', bin2hex(random_bytes(32)));
        return hash_equals($stored, $token);
    }
}
