<?php
/**
 * InsuranceModel
 * Handles Old Mutual Life Assurance insurance operations
 * 
 * Insurance Flow:
 * 1. Disbursement: 4% deducted, credited to Insurance Fund (2070)
 * 2. Distribution: Manual monthly process splits fund into:
 *    - Premium Payable to Old Mutual (2075) - 0.65%
 *    - Commission Income (4170) - 3.35%
 * 3. Remittance: Pay Old Mutual from Premium Payable account
 */

require_once CORE_PATH . '/Model.php';
require_once APP_PATH . '/services/JournalService.php';

class InsuranceModel extends Model
{
    protected string $table = 'loans';
    protected string $primaryKey = 'id';

    // GL Account IDs
    private const INSURANCE_FUND_ACCOUNT = 22;        // 2070 - Loan Insurance Fund
    private const PREMIUM_PAYABLE_ACCOUNT = 91;       // 2075 - Insurance Premium Payable - Old Mutual
    private const COMMISSION_INCOME_ACCOUNT = 92;     // 4170 - Insurance Commission Income
    private const CASH_ACCOUNT = 7;                   // 1110 - Cash at Hand
    private const BANK_ACCOUNT = 10;                  // 1140 - Bank Accounts

    // Payment method mapping
    private const PAYMENT_ACCOUNTS = [
        'Cash' => 7,
        'Bank Transfer' => 10,
        'Cheque' => 10,
    ];

    // ================================================================
    // DISTRIBUTION QUERIES
    // ================================================================

    /**
     * Get all loans with undistributed insurance
     */
    public function getUndistributedInsurance(): array
    {
        $stmt = $this->db->query("
            SELECT 
                l.id,
                l.loan_number,
                l.member_id,
                m.member_number,
                m.first_name,
                m.last_name,
                l.loan_amount,
                l.insurance_amount,
                l.insurance_premium_amount,
                l.insurance_commission_amount,
                l.disbursement_date,
                l.status
            FROM loans l
            JOIN members m ON m.id = l.member_id
            WHERE l.insurance_amount > 0
              AND l.insurance_distributed = 0
              AND l.disbursement_date IS NOT NULL
            ORDER BY l.disbursement_date DESC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Get distribution summary totals
     */
    public function getDistributionSummary(): array
    {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as loan_count,
                SUM(insurance_amount) as total_insurance,
                SUM(insurance_premium_amount) as total_premium,
                SUM(insurance_commission_amount) as total_commission
            FROM loans
            WHERE insurance_amount > 0
              AND insurance_distributed = 0
              AND disbursement_date IS NOT NULL
        ");
        return $stmt->fetch() ?: [
            'loan_count' => 0,
            'total_insurance' => 0,
            'total_premium' => 0,
            'total_commission' => 0
        ];
    }

    /**
     * Get current insurance fund balance from GL
     */
    public function getInsuranceFundBalance(): float
    {
        $stmt = $this->db->prepare("
            SELECT 
                COALESCE(SUM(credit), 0) - COALESCE(SUM(debit), 0) as balance
            FROM journal_lines
            WHERE account_id = ?
        ");
        $stmt->execute([self::INSURANCE_FUND_ACCOUNT]);
        return (float)$stmt->fetchColumn();
    }

    // ================================================================
    // DISTRIBUTION PROCESSING
    // ================================================================

    /**
     * Distribute insurance from fund to premium payable and commission income
     * 
     * Journal Entry:
     * DR Insurance Fund (2070)
     *     CR Premium Payable - Old Mutual (2075)
     *     CR Commission Income (4170)
     */
    public function distributeInsurance(array $loanIds, int $userId): array
    {
        if (empty($loanIds)) {
            throw new InvalidArgumentException('No loans selected for distribution.');
        }

        $ownTransaction = !$this->db->inTransaction();
        if ($ownTransaction) {
            $this->db->beginTransaction();
        }

        try {
            // Get loan details and validate
            $placeholders = implode(',', array_fill(0, count($loanIds), '?'));
            $stmt = $this->db->prepare("
                SELECT 
                    id,
                    loan_number,
                    insurance_amount,
                    insurance_premium_amount,
                    insurance_commission_amount,
                    insurance_distributed
                FROM loans
                WHERE id IN ($placeholders)
                  AND insurance_amount > 0
                  AND insurance_distributed = 0
            ");
            $stmt->execute($loanIds);
            $loans = $stmt->fetchAll();

            if (empty($loans)) {
                throw new InvalidArgumentException('No valid undistributed loans found.');
            }

            // Calculate totals
            $totalInsurance = 0;
            $totalPremium = 0;
            $totalCommission = 0;
            $loanNumbers = [];

            foreach ($loans as $loan) {
                $totalInsurance += (float)$loan['insurance_amount'];
                $totalPremium += (float)$loan['insurance_premium_amount'];
                $totalCommission += (float)$loan['insurance_commission_amount'];
                $loanNumbers[] = $loan['loan_number'];
            }

            // Get accounting period
            $today = date('Y-m-d');
            $periodStmt = $this->db->prepare("
                SELECT ap.id AS period_id, ap.financial_year_id
                FROM accounting_periods ap
                LEFT JOIN financial_years fy ON fy.id = ap.financial_year_id
                WHERE ap.status = 'open'
                  AND ap.start_date <= ? AND ap.end_date >= ?
                  AND (fy.status = 'active' OR fy.status IS NULL)
                LIMIT 1
            ");
            $periodStmt->execute([$today, $today]);
            $period = $periodStmt->fetch();

            // Create journal entry
            $service = new JournalService();
            $result = $service->post([
                'entry_date' => $today,
                'description' => 'Insurance distribution - ' . count($loans) . ' loans: ' . implode(', ', array_slice($loanNumbers, 0, 5)) . (count($loanNumbers) > 5 ? '...' : ''),
                'source_module' => 'insurance',
                'source_reference_type' => 'distribution',
                'source_reference_id' => 0,
                'financial_year_id' => $period['financial_year_id'] ?? null,
                'accounting_period_id' => $period['period_id'] ?? null,
                'created_by' => $userId,
                'lines' => [
                    ['account_id' => self::INSURANCE_FUND_ACCOUNT, 'debit' => $totalInsurance, 'credit' => 0, 'description' => 'Insurance Fund distribution'],
                    ['account_id' => self::PREMIUM_PAYABLE_ACCOUNT, 'debit' => 0, 'credit' => $totalPremium, 'description' => 'Premium payable to Old Mutual (0.65%)'],
                    ['account_id' => self::COMMISSION_INCOME_ACCOUNT, 'debit' => 0, 'credit' => $totalCommission, 'description' => 'Insurance commission income (3.35%)'],
                ],
            ]);

            // Update loans
            $updateIds = array_column($loans, 'id');
            $updatePlaceholders = implode(',', array_fill(0, count($updateIds), '?'));
            $this->db->prepare("
                UPDATE loans
                SET insurance_distributed = 1,
                    insurance_distributed_date = ?
                WHERE id IN ($updatePlaceholders)
            ")->execute(array_merge([$today], $updateIds));

            if ($ownTransaction) {
                $this->db->commit();
            }

            return [
                'journal_entry_id' => $result['id'],
                'entry_number' => $result['entry_number'],
                'loan_count' => count($loans),
                'total_insurance' => $totalInsurance,
                'total_premium' => $totalPremium,
                'total_commission' => $totalCommission,
            ];

        } catch (Throwable $e) {
            if ($ownTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Get distribution history with journal entries
     */
    public function getDistributionHistory(): array
    {
        $stmt = $this->db->query("
            SELECT 
                je.id as entry_id,
                je.entry_number,
                je.entry_date,
                je.description,
                COUNT(DISTINCT l.id) as loan_count,
                SUM(l.insurance_amount) as total_insurance,
                SUM(l.insurance_premium_amount) as total_premium,
                SUM(l.insurance_commission_amount) as total_commission
            FROM journal_entries je
            JOIN loans l ON l.insurance_distributed_date = je.entry_date
            WHERE je.source_module = 'insurance'
              AND je.source_reference_type = 'distribution'
              AND l.insurance_distributed = 1
            GROUP BY je.id, je.entry_number, je.entry_date, je.description
            ORDER BY je.entry_date DESC
            LIMIT 50
        ");
        return $stmt->fetchAll();
    }

    // ================================================================
    // REMITTANCE QUERIES
    // ================================================================

    /**
     * Get distributed but unremitted insurance
     */
    public function getUnremittedInsurance(): array
    {
        $stmt = $this->db->query("
            SELECT 
                l.id,
                l.loan_number,
                l.member_id,
                m.member_number,
                m.first_name,
                m.last_name,
                l.loan_amount,
                l.insurance_amount,
                l.insurance_premium_amount,
                l.disbursement_date,
                l.insurance_distributed_date,
                l.status
            FROM loans l
            JOIN members m ON m.id = l.member_id
            WHERE l.insurance_distributed = 1
              AND l.insurance_remitted = 0
            ORDER BY l.insurance_distributed_date DESC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Get remittance summary totals
     */
    public function getRemittanceSummary(): array
    {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as loan_count,
                SUM(insurance_premium_amount) as total_premium
            FROM loans
            WHERE insurance_distributed = 1
              AND insurance_remitted = 0
        ");
        return $stmt->fetch() ?: [
            'loan_count' => 0,
            'total_premium' => 0
        ];
    }

    /**
     * Get loans for CSV export
     */
    public function getLoansForExport(array $loanIds): array
    {
        if (empty($loanIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($loanIds), '?'));
        $stmt = $this->db->prepare("
            SELECT 
                l.loan_number,
                m.member_number,
                m.first_name,
                m.last_name,
                l.loan_amount,
                l.insurance_amount,
                l.insurance_premium_amount,
                l.disbursement_date,
                l.insurance_distributed_date
            FROM loans l
            JOIN members m ON m.id = l.member_id
            WHERE l.id IN ($placeholders)
              AND l.insurance_distributed = 1
            ORDER BY l.disbursement_date
        ");
        $stmt->execute($loanIds);
        return $stmt->fetchAll();
    }

    // ================================================================
    // REMITTANCE PROCESSING
    // ================================================================

    /**
     * Remit premium to Old Mutual
     * 
     * Journal Entry:
     * DR Premium Payable - Old Mutual (2075)
     *     CR Cash/Bank
     */
    public function remitToOldMutual(array $loanIds, int $userId, string $paymentMethod, string $paymentReference = ''): array
    {
        if (empty($loanIds)) {
            throw new InvalidArgumentException('No loans selected for remittance.');
        }

        if (!isset(self::PAYMENT_ACCOUNTS[$paymentMethod])) {
            throw new InvalidArgumentException('Invalid payment method.');
        }

        $ownTransaction = !$this->db->inTransaction();
        if ($ownTransaction) {
            $this->db->beginTransaction();
        }

        try {
            // Get loan details
            $placeholders = implode(',', array_fill(0, count($loanIds), '?'));
            $stmt = $this->db->prepare("
                SELECT 
                    id,
                    loan_number,
                    insurance_premium_amount,
                    insurance_distributed,
                    insurance_remitted
                FROM loans
                WHERE id IN ($placeholders)
                  AND insurance_distributed = 1
                  AND insurance_remitted = 0
            ");
            $stmt->execute($loanIds);
            $loans = $stmt->fetchAll();

            if (empty($loans)) {
                throw new InvalidArgumentException('No valid unremitted loans found.');
            }

            // Calculate total
            $totalPremium = 0;
            $loanNumbers = [];

            foreach ($loans as $loan) {
                $totalPremium += (float)$loan['insurance_premium_amount'];
                $loanNumbers[] = $loan['loan_number'];
            }

            // Get accounting period
            $today = date('Y-m-d');
            $periodStmt = $this->db->prepare("
                SELECT ap.id AS period_id, ap.financial_year_id
                FROM accounting_periods ap
                LEFT JOIN financial_years fy ON fy.id = ap.financial_year_id
                WHERE ap.status = 'open'
                  AND ap.start_date <= ? AND ap.end_date >= ?
                  AND (fy.status = 'active' OR fy.status IS NULL)
                LIMIT 1
            ");
            $periodStmt->execute([$today, $today]);
            $period = $periodStmt->fetch();

            $paymentAccountId = self::PAYMENT_ACCOUNTS[$paymentMethod];
            $description = 'Old Mutual premium remittance - ' . count($loans) . ' loans';
            if ($paymentReference) {
                $description .= ' (Ref: ' . $paymentReference . ')';
            }

            // Create journal entry
            $service = new JournalService();
            $result = $service->post([
                'entry_date' => $today,
                'description' => $description,
                'source_module' => 'insurance',
                'source_reference_type' => 'remittance',
                'source_reference_id' => 0,
                'financial_year_id' => $period['financial_year_id'] ?? null,
                'accounting_period_id' => $period['period_id'] ?? null,
                'created_by' => $userId,
                'lines' => [
                    ['account_id' => self::PREMIUM_PAYABLE_ACCOUNT, 'debit' => $totalPremium, 'credit' => 0, 'description' => 'Premium payable cleared'],
                    ['account_id' => $paymentAccountId, 'debit' => 0, 'credit' => $totalPremium, 'description' => $paymentMethod],
                ],
            ]);

            // Update loans
            $updateIds = array_column($loans, 'id');
            $updatePlaceholders = implode(',', array_fill(0, count($updateIds), '?'));
            $this->db->prepare("
                UPDATE loans
                SET insurance_remitted = 1,
                    insurance_remitted_date = ?
                WHERE id IN ($updatePlaceholders)
            ")->execute(array_merge([$today], $updateIds));

            if ($ownTransaction) {
                $this->db->commit();
            }

            return [
                'journal_entry_id' => $result['id'],
                'entry_number' => $result['entry_number'],
                'loan_count' => count($loans),
                'total_premium' => $totalPremium,
            ];

        } catch (Throwable $e) {
            if ($ownTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Get remittance history
     */
    public function getRemittanceHistory(): array
    {
        $stmt = $this->db->query("
            SELECT 
                je.id as entry_id,
                je.entry_number,
                je.entry_date,
                je.description,
                COUNT(DISTINCT l.id) as loan_count,
                SUM(l.insurance_premium_amount) as total_premium
            FROM journal_entries je
            JOIN loans l ON l.insurance_remitted_date = je.entry_date
            WHERE je.source_module = 'insurance'
              AND je.source_reference_type = 'remittance'
              AND l.insurance_remitted = 1
            GROUP BY je.id, je.entry_number, je.entry_date, je.description
            ORDER BY je.entry_date DESC
            LIMIT 50
        ");
        return $stmt->fetchAll();
    }

    // ================================================================
    // REPORTING
    // ================================================================

    /**
     * Get overall summary statistics
     */
    public function getOverallSummary(): array
    {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total_insured_loans,
                SUM(insurance_amount) as total_insurance_collected,
                SUM(CASE WHEN insurance_distributed = 1 THEN insurance_amount ELSE 0 END) as total_distributed,
                SUM(CASE WHEN insurance_remitted = 1 THEN insurance_premium_amount ELSE 0 END) as total_remitted,
                SUM(CASE WHEN insurance_distributed = 0 THEN insurance_amount ELSE 0 END) as pending_distribution,
                SUM(CASE WHEN insurance_distributed = 1 AND insurance_remitted = 0 THEN insurance_premium_amount ELSE 0 END) as pending_remittance,
                SUM(insurance_commission_amount) as total_commission_earned
            FROM loans
            WHERE insurance_amount > 0
        ");
        return $stmt->fetch() ?: [];
    }

    /**
     * Get recent activity
     */
    public function getRecentActivity(): array
    {
        $stmt = $this->db->query("
            SELECT 
                l.loan_number,
                m.first_name,
                m.last_name,
                l.insurance_amount,
                l.disbursement_date,
                l.insurance_distributed,
                l.insurance_distributed_date,
                l.insurance_remitted,
                l.insurance_remitted_date
            FROM loans l
            JOIN members m ON m.id = l.member_id
            WHERE l.insurance_amount > 0
            ORDER BY l.disbursement_date DESC
            LIMIT 20
        ");
        return $stmt->fetchAll();
    }
}
