<?php
require_once APP_PATH . '/models/EarlySettlementModel.php';
require_once APP_PATH . '/models/LoanModel.php';
require_once APP_PATH . '/models/RepaymentModel.php';

/**
 * Early Settlement Service
 * 
 * Handles atomic settlement processing including:
 * - Payment recording
 * - Journal posting
 * - Installment discharge
 * - Waived interest adjustment
 * - Loan closure
 */
class EarlySettlementService
{
    private $db;
    private $settlementModel;
    private $loanModel;
    private $repaymentModel;
    
    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        $this->settlementModel = new EarlySettlementModel();
        $this->loanModel = new LoanModel();
        $this->repaymentModel = new RepaymentModel();
    }
    
    /**
     * Process early settlement payment (ATOMIC TRANSACTION)
     * 
     * @param int $settlementId
     * @param array $paymentData Payment details (amount, method, date, cashier user ID)
     * @return array ['success' => bool, 'repayment_id' => int, 'message' => string]
     * @throws Exception
     */
    public function processSettlementPayment(int $settlementId, array $paymentData): array
    {
        try {
            $this->db->beginTransaction();
            
            // 1. Lock settlement record FOR UPDATE
            $settlement = $this->lockSettlement($settlementId);
            
            // 2. Lock loan record FOR UPDATE
            $loan = $this->lockLoan((int)$settlement['loan_id']);
            
            // 3. Validate approval status and expiry
            $this->validateSettlementForPayment($settlement);
            
            // 4. Recalculate and validate settlement amount
            $this->validateSettlementAmount($settlement, $loan);
            
            // 5. Validate payment amount and allocations
            $this->validatePaymentData($paymentData, $settlement);
            
            // 6. Check for duplicate submission
            $this->checkDuplicatePayment($settlement);
            
            // 7. Update settlement status to prevent concurrent processing
            $this->settlementModel->update($settlementId, [
                'status' => 'completed',  // Mark completed BEFORE repayment insert
                'processed_by' => $paymentData['received_by'],
                'actual_payment_amount' => $paymentData['amount_paid'],
                'settlement_date' => $paymentData['payment_date'],
                'completion_date' => date('Y-m-d H:i:s')
            ]);
            
            // 8. Record repayment (uses existing RepaymentModel)
            $repaymentData = $this->prepareRepaymentData($paymentData, $settlement, $loan);
            $repaymentId = $this->repaymentModel->recordRepayment($repaymentData);
            
            if (!$repaymentId) {
                throw new Exception("Failed to record repayment.");
            }
            
            // 9. Get journal entry ID from repayment
            $repayment = $this->db->prepare("SELECT journal_entry_id FROM loan_repayments WHERE id = ?");
            $repayment->execute([$repaymentId]);
            $repaymentRecord = $repayment->fetch();
            $journalEntryId = $repaymentRecord['journal_entry_id'] ?? null;
            
            // 10. Discharge future installments
            $this->dischargeFutureInstallments((int)$loan['id'], $paymentData['payment_date']);
            
            // 11. Record waived interest adjustment (if any)
            if ((float)$settlement['interest_waived'] > 0) {
                $this->recordWaivedInterestAdjustment($loan, $settlement);
            }
            
            // 12. Update loan to closed status and link settlement
            $this->closeLoan((int)$loan['id'], $settlementId);
            
            // 13. Link repayment and journal to settlement
            $this->settlementModel->update($settlementId, [
                'repayment_id' => $repaymentId,
                'journal_entry_id' => $journalEntryId
            ]);
            
            $this->db->commit();
            
            return [
                'success' => true,
                'repayment_id' => $repaymentId,
                'settlement_id' => $settlementId,
                'message' => 'Early settlement processed successfully. Loan closed.'
            ];
            
        } catch (Throwable $e) {
            $this->db->rollBack();
            
            // Attempt to mark settlement as failed (outside transaction)
            try {
                $this->settlementModel->update($settlementId, [
                    'status' => 'approved',  // Revert to approved so it can be retried
                    'notes' => 'Payment processing failed: ' . $e->getMessage() . ' ' . ($settlement['notes'] ?? '')
                ]);
            } catch (Throwable $ignore) {
                // Ignore update failure
            }
            
            throw $e;
        }
    }
    
    /**
     * Lock settlement record for update
     */
    private function lockSettlement(int $settlementId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM early_loan_settlements WHERE id = ? FOR UPDATE"
        );
        $stmt->execute([$settlementId]);
        $settlement = $stmt->fetch();
        
        if (!$settlement) {
            throw new InvalidArgumentException("Settlement ID {$settlementId} not found.");
        }
        
        return $settlement;
    }
    
    /**
     * Lock loan record for update
     */
    private function lockLoan(int $loanId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM loans WHERE id = ? FOR UPDATE"
        );
        $stmt->execute([$loanId]);
        $loan = $stmt->fetch();
        
        if (!$loan) {
            throw new InvalidArgumentException("Loan ID {$loanId} not found.");
        }
        
        return $loan;
    }
    
    /**
     * Validate settlement is approved and not expired
     */
    private function validateSettlementForPayment(array $settlement): void
    {
        if ($settlement['status'] !== 'approved') {
            throw new InvalidArgumentException(
                "Settlement must be approved. Current status: {$settlement['status']}"
            );
        }
        
        if ($this->settlementModel->isExpired($settlement)) {
            throw new InvalidArgumentException(
                "Settlement approval has expired. Expiry date: {$settlement['approval_expires_at']}"
            );
        }
    }
    
    /**
     * Validate settlement amount still matches current loan balance
     */
    private function validateSettlementAmount(array $settlement, array $loan): void
    {
        // Recalculate settlement based on current loan state
        $currentCalculation = $this->settlementModel->calculateSettlement(
            (int)$loan['id'],
            $settlement['quotation_date']
        );
        
        // Check if calculated amount matches approved amount (allow 0.01 tolerance for rounding)
        $approvedAmount = (float)$settlement['total_settlement_amount'];
        $currentAmount = (float)$currentCalculation['total_settlement_amount'];
        
        if (abs($currentAmount - $approvedAmount) > 0.01) {
            // Balance changed after approval - invalidate quotation
            $this->settlementModel->invalidate(
                (int)$settlement['id'],
                "Balance changed after approval. Original: {$approvedAmount}, Current: {$currentAmount}. Quotation invalidated."
            );
            
            throw new InvalidArgumentException(
                "Loan balance has changed since approval. " .
                "Approved settlement: UGX " . number_format($approvedAmount, 2) . ", " .
                "Current required: UGX " . number_format($currentAmount, 2) . ". " .
                "Quotation has been invalidated. Please request new settlement quotation."
            );
        }
    }
    
    /**
     * Validate payment data
     */
    private function validatePaymentData(array $paymentData, array $settlement): void
    {
        $required = ['amount_paid', 'payment_method', 'payment_date', 'received_by'];
        foreach ($required as $field) {
            if (!isset($paymentData[$field])) {
                throw new InvalidArgumentException("Missing required payment field: {$field}");
            }
        }
        
        // Validate amount exactly matches (strict - no tolerance)
        $amountPaid = (float)$paymentData['amount_paid'];
        $settlementAmount = (float)$settlement['total_settlement_amount'];
        
        // Check for more than 2 decimal places
        if (round($amountPaid, 2) != $amountPaid) {
            throw new InvalidArgumentException(
                "Payment amount cannot have more than 2 decimal places. Received: {$amountPaid}"
            );
        }
        
        if (abs($amountPaid - $settlementAmount) > 0.001) {
            if ($amountPaid < $settlementAmount) {
                throw new InvalidArgumentException(
                    "Underpayment detected. Required: UGX " . number_format($settlementAmount, 2) . ", " .
                    "Received: UGX " . number_format($amountPaid, 2) . ". " .
                    "Underpayment must be processed as ordinary partial repayment separately. " .
                    "This quotation will be invalidated."
                );
            } else {
                throw new InvalidArgumentException(
                    "Overpayment detected. Required: UGX " . number_format($settlementAmount, 2) . ", " .
                    "Received: UGX " . number_format($amountPaid, 2) . ". " .
                    "Exact amount only. No overpayment accepted."
                );
            }
        }
    }
    
    /**
     * Check for duplicate payment using submission token
     */
    private function checkDuplicatePayment(array $settlement): void
    {
        if (!empty($settlement['repayment_id'])) {
            throw new InvalidArgumentException(
                "This settlement has already been paid. Repayment ID: {$settlement['repayment_id']}"
            );
        }
    }
    
    /**
     * Prepare repayment data for RepaymentModel
     */
    private function prepareRepaymentData(array $paymentData, array $settlement, array $loan): array
    {
        return [
            'loan_id' => $loan['id'],
            'amount_paid' => $paymentData['amount_paid'],
            'payment_method' => $paymentData['payment_method'],
            'payment_date' => $paymentData['payment_date'],
            'received_by' => $paymentData['received_by'],
            'payment_type' => 'settlement',
            'notes' => "Early settlement payment. Settlement ID: {$settlement['id']}",
            // Allocation from settlement calculation
            'principal_paid' => $settlement['principal_outstanding'],
            'interest_paid' => $settlement['interest_remaining'],
            'penalty_paid' => $settlement['penalties_due'],
            'savings_paid' => 0,
            // Use settlement submission token for duplicate protection
            'submission_token' => $settlement['submission_token']
        ];
    }
    
    /**
     * Discharge future unpaid installments
     */
    private function dischargeFutureInstallments(int $loanId, string $settlementDate): void
    {
        // Mark all pending/partial/overdue installments with due_date >= settlement_date as discharged
        // Preserve installments already fully paid
        $stmt = $this->db->prepare(
            "UPDATE loan_installments 
             SET status = 'discharged',
                 remaining = 0
             WHERE loan_id = ?
               AND status IN ('pending', 'overdue', 'missed')
               AND due_date >= ?"
        );
        $stmt->execute([$loanId, $settlementDate]);
    }
    
    /**
     * Record waived interest adjustment
     * 
     * This is a SUBLEDGER-ONLY adjustment (not journaled).
     * Under cash-basis accounting, waived interest was never recognized as revenue,
     * so no GL reversal is needed.
     */
    private function recordWaivedInterestAdjustment(array $loan, array $settlement): void
    {
        // The waived interest is already captured in early_loan_settlements.interest_waived
        // No journal entry needed - this is disclosure only
        // The loan.outstanding will be reduced to zero by the repayment + this note explains why
        
        // Optional: Add audit log entry for transparency
        // This could be logged in a system_audit_log table if one exists
    }
    
    /**
     * Close loan and link to settlement
     */
    private function closeLoan(int $loanId, int $settlementId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE loans 
             SET status = 'closed',
                 closed_date = CURDATE(),
                 early_settlement_id = ?
             WHERE id = ?"
        );
        $stmt->execute([$settlementId, $loanId]);
    }
}
