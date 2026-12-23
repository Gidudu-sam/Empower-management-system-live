<?php
require_once CORE_PATH . '/Model.php';
require_once APP_PATH . '/models/LoanModel.php';
require_once APP_PATH . '/models/RepaymentModel.php';

/**
 * Early Loan Settlement Model
 * 
 * Handles early loan settlement calculations, approvals, and processing.
 * Uses cash-basis accounting: waived interest is never journaled (never recognized as revenue).
 */
class EarlySettlementModel extends Model
{
    protected string $table = 'early_loan_settlements';
    
    /**
     * Calculate early settlement quotation
     * 
     * @param int $loanId
     * @param string $settlementDate (Y-m-d format)
     * @return array Settlement calculation details
     * @throws InvalidArgumentException
     */
    public function calculateSettlement(int $loanId, string $settlementDate): array
    {
        $loanModel = new LoanModel();
        $loan = $loanModel->find($loanId);
        
        if (!$loan) {
            throw new InvalidArgumentException("Loan ID {$loanId} not found.");
        }
        
        // Allow settlement for active, overdue, and defaulted loans
        $allowedStatuses = ['active', 'overdue', 'defaulted'];
        if (!in_array($loan['status'], $allowedStatuses)) {
            throw new InvalidArgumentException("Loan must be active, overdue, or defaulted to request early settlement. Current status: {$loan['status']}");
        }
        
        if (empty($loan['disbursement_date'])) {
            throw new InvalidArgumentException("Loan has no disbursement date. Cannot calculate settlement.");
        }
        
        // 1. Calculate months active (inclusive calendar boundaries)
        $monthsActive = $this->calculateMonthsActive($loan['disbursement_date'], $settlementDate);
        
        // Cap at contractual term (settlement at or after maturity charges full interest)
        $loanTermMonths = (int)$loan['loan_period_months'];
        $monthsActive = min($monthsActive, $loanTermMonths);
        
        // 2. Get principal and interest paid from actual repayment records
        $repaymentTotals = $this->getRepaymentTotals($loanId);
        $principalPaid = (float)$repaymentTotals['principal_paid'];
        $interestPaid = (float)$repaymentTotals['interest_paid'];
        
        // 3. Calculate principal outstanding
        $originalPrincipal = (float)$loan['loan_amount'];
        $principalOutstanding = round($originalPrincipal - $principalPaid, 2);
        
        if ($principalOutstanding < 0) {
            throw new InvalidArgumentException("Principal outstanding is negative. This indicates a data integrity issue.");
        }
        
        // 4. Calculate interest due for period (simple interest on original principal)
        $totalContractualInterest = (float)$loan['interest_amount'];
        $monthlyInterest = $loanTermMonths > 0 ? $totalContractualInterest / $loanTermMonths : 0;
        $interestDue = round($monthlyInterest * $monthsActive, 2);
        
        // 5. Calculate interest remaining
        $interestRemaining = max(0, round($interestDue - $interestPaid, 2));
        
        // 6. Calculate waived interest (future months not charged)
        $monthsRemaining = $loanTermMonths - $monthsActive;
        $interestWaived = round($monthlyInterest * $monthsRemaining, 2);
        
        // 7. Get outstanding penalties
        $repaymentModel = new RepaymentModel();
        $penaltiesOutstanding = $repaymentModel->getOutstandingPenalty($loanId);
        
        // 8. Total settlement amount
        $totalSettlement = $principalOutstanding + $interestRemaining + $penaltiesOutstanding;
        
        return [
            'loan_id' => $loanId,
            'member_id' => (int)$loan['member_id'],
            'quotation_date' => $settlementDate,
            'months_active' => $monthsActive,
            'original_principal' => $originalPrincipal,
            'total_contractual_interest' => $totalContractualInterest,
            'principal_outstanding' => $principalOutstanding,
            'interest_due_for_period' => $interestDue,
            'interest_already_paid' => $interestPaid,
            'interest_remaining' => $interestRemaining,
            'interest_waived' => $interestWaived,
            'penalties_due' => $penaltiesOutstanding,
            'total_settlement_amount' => $totalSettlement,
            'allocation' => [
                'principal_paid' => $principalOutstanding,
                'interest_paid' => $interestRemaining,
                'penalty_paid' => $penaltiesOutstanding,
                'savings_paid' => 0
            ]
        ];
    }
    
    /**
     * Calculate months active using inclusive calendar boundaries
     * 
     * @param string $disbursementDate
     * @param string $settlementDate
     * @return int Months active (minimum 1)
     */
    private function calculateMonthsActive(string $disbursementDate, string $settlementDate): int
    {
        $startDate = new DateTime($disbursementDate);
        $endDate = new DateTime($settlementDate);
        
        $startYear = (int)$startDate->format('Y');
        $startMonth = (int)$startDate->format('n');
        $endYear = (int)$endDate->format('Y');
        $endMonth = (int)$endDate->format('n');
        
        $months = (($endYear - $startYear) * 12) + ($endMonth - $startMonth) + 1;
        
        return max(1, $months); // Minimum 1 month
    }
    
    /**
     * Get principal and interest paid from actual repayment records
     * 
     * IMPORTANT: Do not read total_principal_paid/total_interest_paid from loans table
     * as these columns are not maintained by current code.
     * 
     * @param int $loanId
     * @return array ['principal_paid' => float, 'interest_paid' => float]
     */
    private function getRepaymentTotals(int $loanId): array
    {
        $stmt = $this->db->prepare(
            "SELECT 
                COALESCE(SUM(principal_paid), 0) as principal_paid,
                COALESCE(SUM(interest_paid), 0) as interest_paid
             FROM loan_repayments
             WHERE loan_id = ?"
        );
        $stmt->execute([$loanId]);
        $result = $stmt->fetch();
        
        return [
            'principal_paid' => (float)$result['principal_paid'],
            'interest_paid' => (float)$result['interest_paid']
        ];
    }
    
    /**
     * Create settlement request (draft or pending approval)
     * 
     * @param array $data Settlement calculation + workflow data
     * @return int Settlement ID
     */
    public function create(array $data): int
    {
        $required = ['loan_id', 'member_id', 'quotation_date', 'months_active', 
                     'original_principal', 'total_contractual_interest',
                     'principal_outstanding', 'interest_due_for_period',
                     'interest_already_paid', 'interest_remaining', 'interest_waived',
                     'penalties_due', 'total_settlement_amount', 'initiated_by'];
        
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                throw new InvalidArgumentException("Missing required field: {$field}");
            }
        }
        
        // Generate submission token for duplicate protection
        if (empty($data['submission_token'])) {
            $data['submission_token'] = bin2hex(random_bytes(16));
        }
        
        $stmt = $this->db->prepare(
            "INSERT INTO early_loan_settlements (
                loan_id, member_id, quotation_date, settlement_date, months_active,
                original_principal, total_contractual_interest,
                principal_outstanding, interest_due_for_period, interest_already_paid,
                interest_remaining, interest_waived, penalties_due,
                total_settlement_amount, actual_payment_amount,
                status, initiated_by, approved_by, rejected_by, processed_by,
                approval_date, approval_expires_at, rejection_date, rejection_reason,
                completion_date, repayment_id, journal_entry_id, submission_token, notes
            ) VALUES (
                ?, ?, ?, ?, ?,
                ?, ?,
                ?, ?, ?,
                ?, ?, ?,
                ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?, ?
            )"
        );
        
        $stmt->execute([
            $data['loan_id'],
            $data['member_id'],
            $data['quotation_date'],
            $data['settlement_date'] ?? null,
            $data['months_active'],
            $data['original_principal'],
            $data['total_contractual_interest'],
            $data['principal_outstanding'],
            $data['interest_due_for_period'],
            $data['interest_already_paid'],
            $data['interest_remaining'],
            $data['interest_waived'],
            $data['penalties_due'],
            $data['total_settlement_amount'],
            $data['actual_payment_amount'] ?? null,
            $data['status'] ?? 'draft',
            $data['initiated_by'],
            $data['approved_by'] ?? null,
            $data['rejected_by'] ?? null,
            $data['processed_by'] ?? null,
            $data['approval_date'] ?? null,
            $data['approval_expires_at'] ?? null,
            $data['rejection_date'] ?? null,
            $data['rejection_reason'] ?? null,
            $data['completion_date'] ?? null,
            $data['repayment_id'] ?? null,
            $data['journal_entry_id'] ?? null,
            $data['submission_token'],
            $data['notes'] ?? null
        ]);
        
        return (int)$this->db->lastInsertId();
    }
    
    /**
     * Submit settlement for treasurer approval
     * 
     * @param int $settlementId
     * @return bool
     */
    public function submitForApproval(int $settlementId): bool
    {
        $settlement = $this->find($settlementId);
        if (!$settlement) {
            throw new InvalidArgumentException("Settlement ID {$settlementId} not found.");
        }
        
        if ($settlement['status'] !== 'draft') {
            throw new InvalidArgumentException("Settlement must be in draft status to submit. Current status: {$settlement['status']}");
        }
        
        return $this->update($settlementId, [
            'status' => 'pending_approval'
        ]);
    }
    
    /**
     * Approve settlement (Treasurer only)
     * 
     * @param int $settlementId
     * @param int $treasurerUserId
     * @return bool
     * @throws InvalidArgumentException
     */
    public function approve(int $settlementId, int $treasurerUserId): bool
    {
        $settlement = $this->find($settlementId);
        if (!$settlement) {
            throw new InvalidArgumentException("Settlement ID {$settlementId} not found.");
        }
        
        if ($settlement['status'] !== 'pending_approval') {
            throw new InvalidArgumentException("Settlement must be pending approval. Current status: {$settlement['status']}");
        }
        
        // Prevent self-approval
        if ((int)$settlement['initiated_by'] === $treasurerUserId) {
            throw new InvalidArgumentException("You cannot approve your own settlement request.");
        }
        
        // Calculate expiry (3 calendar days from now, Africa/Nairobi timezone)
        $now = new DateTime('now', new DateTimeZone('Africa/Nairobi'));
        $expiresAt = (clone $now)->modify('+3 days')->format('Y-m-d 23:59:59');
        
        return $this->update($settlementId, [
            'status' => 'approved',
            'approved_by' => $treasurerUserId,
            'approval_date' => $now->format('Y-m-d H:i:s'),
            'approval_expires_at' => $expiresAt
        ]);
    }
    
    /**
     * Reject settlement (Treasurer only)
     * 
     * @param int $settlementId
     * @param int $treasurerUserId
     * @param string $reason
     * @return bool
     */
    public function reject(int $settlementId, int $treasurerUserId, string $reason): bool
    {
        $settlement = $this->find($settlementId);
        if (!$settlement) {
            throw new InvalidArgumentException("Settlement ID {$settlementId} not found.");
        }
        
        if ($settlement['status'] !== 'pending_approval') {
            throw new InvalidArgumentException("Settlement must be pending approval. Current status: {$settlement['status']}");
        }
        
        $now = new DateTime('now', new DateTimeZone('Africa/Nairobi'));
        
        return $this->update($settlementId, [
            'status' => 'rejected',
            'rejected_by' => $treasurerUserId,
            'rejection_date' => $now->format('Y-m-d H:i:s'),
            'rejection_reason' => $reason
        ]);
    }
    
    /**
     * Check if approved settlement has expired
     * 
     * @param array $settlement
     * @return bool
     */
    public function isExpired(array $settlement): bool
    {
        if ($settlement['status'] !== 'approved') {
            return false;
        }
        
        if (empty($settlement['approval_expires_at'])) {
            return false;
        }
        
        $now = new DateTime('now', new DateTimeZone('Africa/Nairobi'));
        $expiresAt = new DateTime($settlement['approval_expires_at'], new DateTimeZone('Africa/Nairobi'));
        
        return $now > $expiresAt;
    }
    
    /**
     * Invalidate quotation (due to balance change or underpayment)
     * 
     * @param int $settlementId
     * @param string $reason
     * @return bool
     */
    public function invalidate(int $settlementId, string $reason = ''): bool
    {
        return $this->update($settlementId, [
            'status' => 'quotation_invalidated',
            'notes' => ($reason ?: 'Quotation invalidated.') . ' ' . (string)($this->find($settlementId)['notes'] ?? '')
        ]);
    }
    
    /**
     * Get pending approvals for Treasurer
     * 
     * @return array
     */
    public function getPendingApprovals(): array
    {
        $stmt = $this->db->prepare(
            "SELECT els.*, 
                    l.loan_number, l.loan_amount, l.interest_rate, l.loan_period_months,
                    m.first_name, m.last_name, m.member_number,
                    u.full_name as initiated_by_name
             FROM early_loan_settlements els
             JOIN loans l ON l.id = els.loan_id
             JOIN members m ON m.id = els.member_id
             JOIN users u ON u.id = els.initiated_by
             WHERE els.status = 'pending_approval'
             ORDER BY els.created_at ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get approved settlements ready for payment
     * 
     * @return array
     */
    public function getApprovedForPayment(): array
    {
        $stmt = $this->db->prepare(
            "SELECT els.*, 
                    l.loan_number, l.loan_amount, l.interest_rate, l.loan_period_months,
                    m.first_name, m.last_name, m.member_number,
                    u.full_name as approved_by_name
             FROM early_loan_settlements els
             JOIN loans l ON l.id = els.loan_id
             JOIN members m ON m.id = els.member_id
             LEFT JOIN users u ON u.id = els.approved_by
             WHERE els.status = 'approved'
             ORDER BY els.approval_expires_at ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get settlement history for a loan
     * 
     * @param int $loanId
     * @return array
     */
    public function getByLoanId(int $loanId): array
    {
        $stmt = $this->db->prepare(
            "SELECT els.*,
                    ui.full_name as initiated_by_name,
                    ua.full_name as approved_by_name,
                    ur.full_name as rejected_by_name,
                    up.full_name as processed_by_name
             FROM early_loan_settlements els
             LEFT JOIN users ui ON ui.id = els.initiated_by
             LEFT JOIN users ua ON ua.id = els.approved_by
             LEFT JOIN users ur ON ur.id = els.rejected_by
             LEFT JOIN users up ON up.id = els.processed_by
             WHERE els.loan_id = ?
             ORDER BY els.created_at DESC"
        );
        $stmt->execute([$loanId]);
        return $stmt->fetchAll();
    }
}
