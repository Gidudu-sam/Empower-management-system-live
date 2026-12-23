<?php
/**
 * ReportModel — Comprehensive Reports & Analytics
 */
class ReportModel extends Model
{
    protected string $table      = 'members';
    protected string $primaryKey = 'id';

    // ================================================================
    // DASHBOARD SUMMARY STATS
    // ================================================================

    public function getDashboardStats(): array
    {
        try {
            $stats = [];

            // Members
            $stats['total_members']    = (int)$this->db->query("SELECT COUNT(*) FROM members")->fetchColumn();
            $stats['active_members']   = (int)$this->db->query("SELECT COUNT(*) FROM members WHERE status='active'")->fetchColumn();
            // Stage: was previously (total - active), which silently folded
            // dormant members into "inactive" -- a real member with
            // status='dormant' was being mislabeled. Counted explicitly now.
            $stats['inactive_members'] = (int)$this->db->query("SELECT COUNT(*) FROM members WHERE status='inactive'")->fetchColumn();
            $stats['dormant_members']  = (int)$this->db->query("SELECT COUNT(*) FROM members WHERE status='dormant'")->fetchColumn();

            // Savings
            $stats['total_savings'] = (float)$this->db->query("SELECT COALESCE(SUM(COALESCE(credit,0)-COALESCE(debit,0)),0) FROM savings")->fetchColumn();
            $stats['month_savings'] = (float)$this->db->query(
                "SELECT COALESCE(SUM(COALESCE(credit,0)-COALESCE(debit,0)),0) FROM savings
                 WHERE MONTH(transaction_date)=MONTH(CURDATE()) AND YEAR(transaction_date)=YEAR(CURDATE())"
            )->fetchColumn();

            // Shares: was reading only withdrawals.retained_amount, blind to
            // share_transactions -- the exact gap Stage 4-A already fixed
            // for getShareReport() (Reports > Shares), just never applied
            // here too, so the Dashboard and the Shares page could show two
            // different totals for the same club-wide figure. Reuses the
            // same proven ShareModel::totalShareCapital() merge, unchanged.
            $stats['total_shares'] = (new ShareModel())->totalShareCapital();

            // Loans
            $stats['active_loans'] = (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status IN('active','overdue')")->fetchColumn();
            $stats['outstanding_balance'] = (float)$this->db->query("SELECT COALESCE(SUM(outstanding),0) FROM loans WHERE status IN('active','overdue')")->fetchColumn();

            // Withdrawals
            $stats['total_withdrawals'] = (float)$this->db->query("SELECT COALESCE(SUM(withdrawal_amount),0) FROM withdrawals")->fetchColumn();

            // Interest earned
            // Stage 8: excludes loans not yet disbursed (draft/pending_approval/rejected)
            // -- an undisbursed loan's projected interest must not appear as "earned".
            $stats['total_interest'] = (float)$this->db->query("SELECT COALESCE(SUM(interest_amount),0) FROM loans WHERE status NOT IN ('draft','pending_approval','rejected')")->fetchColumn();

            // Cash collected today (savings + repayments)
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(COALESCE(credit,0)-COALESCE(debit,0)),0) FROM savings WHERE transaction_date = CURDATE()"
            );
            $stmt->execute();
            $todaySavings = (float)$stmt->fetchColumn();

            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(amount_paid),0) FROM loan_repayments WHERE payment_date = CURDATE()"
            );
            $stmt->execute();
            $todayRepayments = (float)$stmt->fetchColumn();

            $stats['cash_today'] = $todaySavings + $todayRepayments;

            return $stats;
        } catch (PDOException $e) {
            return [
                'total_members' => 0, 'active_members' => 0, 'inactive_members' => 0, 'dormant_members' => 0,
                'total_savings' => 0, 'month_savings' => 0, 'total_shares' => 0, 'active_loans' => 0,
                'outstanding_balance' => 0, 'total_withdrawals' => 0,
                'total_interest' => 0, 'cash_today' => 0,
            ];
        }
    }

    // ================================================================
    // MEMBER REPORTS
    // ================================================================

    public function getMemberReport(string $filter = 'all'): array
    {
        try {
            $report = [];
            $report['total']    = (int)$this->db->query("SELECT COUNT(*) FROM members")->fetchColumn();
            $report['active']   = (int)$this->db->query("SELECT COUNT(*) FROM members WHERE status='active'")->fetchColumn();
            $report['inactive'] = (int)$this->db->query("SELECT COUNT(*) FROM members WHERE status='inactive'")->fetchColumn();
            $report['dormant']  = (int)$this->db->query("SELECT COUNT(*) FROM members WHERE status='dormant'")->fetchColumn();

            // New members this month
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM members
                 WHERE MONTH(join_date)=MONTH(CURDATE()) AND YEAR(join_date)=YEAR(CURDATE())"
            );
            $stmt->execute();
            $report['new_this_month'] = (int)$stmt->fetchColumn();

            // Members who have never saved
            $report['never_saved'] = (int)$this->db->query(
                "SELECT COUNT(*) FROM members m
                 WHERE NOT EXISTS (SELECT 1 FROM savings s WHERE s.member_id = m.id)"
            )->fetchColumn();

            // Members with active loans
            $report['with_active_loans'] = (int)$this->db->query(
                "SELECT COUNT(DISTINCT member_id) FROM loans WHERE status IN('active','overdue')"
            )->fetchColumn();

            // Members with outstanding loans
            $report['with_outstanding'] = (int)$this->db->query(
                "SELECT COUNT(DISTINCT member_id) FROM loans WHERE outstanding > 0 AND status IN('active','overdue')"
            )->fetchColumn();

            // Members eligible for annual withdrawal (active members with savings)
            $report['eligible_withdrawal'] = (int)$this->db->query(
                "SELECT COUNT(*) FROM members m
                 WHERE m.status='active'
                 AND EXISTS (SELECT 1 FROM savings s WHERE s.member_id = m.id)
                 AND NOT EXISTS (
                     SELECT 1 FROM withdrawals w
                     WHERE w.member_id = m.id AND w.financial_year = YEAR(CURDATE())
                 )"
            )->fetchColumn();

            // Build filtered member list query based on filter parameter
            $baseQuery = "SELECT m.*,
                        COALESCE((SELECT SUM(COALESCE(s.credit,0)-COALESCE(s.debit,0)) FROM savings s WHERE s.member_id=m.id),0) AS total_savings,
                        (SELECT COUNT(*) FROM loans l WHERE l.member_id=m.id AND l.status IN('active','overdue')) AS active_loans
                 FROM members m";
            
            switch ($filter) {
                case 'never_saved':
                    $baseQuery .= " WHERE NOT EXISTS (SELECT 1 FROM savings s WHERE s.member_id = m.id)";
                    break;
                case 'new_this_month':
                    $baseQuery .= " WHERE MONTH(m.join_date)=MONTH(CURDATE()) AND YEAR(m.join_date)=YEAR(CURDATE())";
                    break;
                case 'active':
                    $baseQuery .= " WHERE m.status='active'";
                    break;
                case 'inactive':
                    $baseQuery .= " WHERE m.status='inactive'";
                    break;
                case 'dormant':
                    $baseQuery .= " WHERE m.status='dormant'";
                    break;
                case 'with_loans':
                    $baseQuery .= " WHERE EXISTS (SELECT 1 FROM loans l WHERE l.member_id=m.id AND l.status IN('active','overdue'))";
                    break;
                case 'eligible_withdrawal':
                    $baseQuery .= " WHERE m.status='active'
                                    AND EXISTS (SELECT 1 FROM savings s WHERE s.member_id = m.id)
                                    AND NOT EXISTS (SELECT 1 FROM withdrawals w WHERE w.member_id = m.id AND w.financial_year = YEAR(CURDATE()))";
                    break;
                case 'all':
                default:
                    // No filter, show all
                    break;
            }
            
            $baseQuery .= " ORDER BY m.member_number ASC";

            // Member list with details
            $report['members'] = $this->db->query($baseQuery)->fetchAll();

            return $report;
        } catch (PDOException $e) {
            return ['total'=>0,'active'=>0,'inactive'=>0,'dormant'=>0,'new_this_month'=>0,
                    'never_saved'=>0,'with_active_loans'=>0,'with_outstanding'=>0,
                    'eligible_withdrawal'=>0,'members'=>[]];
        }
    }

    // ================================================================
    // FEES REPORTS
    // ================================================================

    public function getFeesReport(string $filter = 'all'): array
    {
        try {
            $report = [];
            
            // Get the three main fee types
            $registrationFee = $this->db->query("SELECT * FROM fees WHERE frequency='one_time' AND is_active=1 LIMIT 1")->fetch();
            $subscriptionFee = $this->db->query("SELECT * FROM fees WHERE frequency='annual' AND is_active=1 LIMIT 1")->fetch();
            $loanProcessingFee = $this->db->query("SELECT * FROM fees WHERE frequency='per_loan' AND is_active=1 LIMIT 1")->fetch();
            
            // Registration Fee Statistics
            if ($registrationFee) {
                $report['registration_fee_id'] = (int)$registrationFee['id'];
                $report['registration_fee_amount'] = (float)$registrationFee['amount'];
                $report['registration_total_members'] = (int)$this->db->query("SELECT COUNT(*) FROM members")->fetchColumn();
                
                $stmt = $this->db->prepare("SELECT COUNT(DISTINCT member_id) FROM member_fees WHERE fee_id=? AND status='paid'");
                $stmt->execute([(int)$registrationFee['id']]);
                $report['registration_paid'] = (int)$stmt->fetchColumn();
                
                $stmt = $this->db->prepare("SELECT COUNT(DISTINCT member_id) FROM member_fees WHERE fee_id=? AND status='pending'");
                $stmt->execute([(int)$registrationFee['id']]);
                $report['registration_pending'] = (int)$stmt->fetchColumn();
                
                $report['registration_not_charged'] = $report['registration_total_members'] - $report['registration_paid'] - $report['registration_pending'];
                
                $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount),0) FROM member_fees WHERE fee_id=? AND status='paid'");
                $stmt->execute([(int)$registrationFee['id']]);
                $report['registration_total_collected'] = (float)$stmt->fetchColumn();
                
                $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount),0) FROM member_fees WHERE fee_id=? AND status='pending'");
                $stmt->execute([(int)$registrationFee['id']]);
                $report['registration_total_pending'] = (float)$stmt->fetchColumn();
            } else {
                $report['registration_fee_id'] = 0;
                $report['registration_fee_amount'] = 0;
                $report['registration_total_members'] = 0;
                $report['registration_paid'] = 0;
                $report['registration_pending'] = 0;
                $report['registration_not_charged'] = 0;
                $report['registration_total_collected'] = 0;
                $report['registration_total_pending'] = 0;
            }
            
            // Subscription Fee Statistics (current financial year)
            $activeFy = (new FinancialYearModel())->findWhere(['status' => 'active']);
            $fyId = $activeFy ? (int)$activeFy['id'] : null;
            
            if ($subscriptionFee && $fyId) {
                $report['subscription_fee_id'] = (int)$subscriptionFee['id'];
                $report['subscription_fee_amount'] = (float)$subscriptionFee['amount'];
                $report['subscription_financial_year'] = $activeFy['year'] ?? date('Y');
                $report['subscription_total_members'] = (int)$this->db->query("SELECT COUNT(*) FROM members WHERE status='active'")->fetchColumn();
                
                $stmt = $this->db->prepare("SELECT COUNT(DISTINCT member_id) FROM member_fees WHERE fee_id=? AND financial_year_id=? AND status='paid'");
                $stmt->execute([(int)$subscriptionFee['id'], $fyId]);
                $report['subscription_paid'] = (int)$stmt->fetchColumn();
                
                $stmt = $this->db->prepare("SELECT COUNT(DISTINCT member_id) FROM member_fees WHERE fee_id=? AND financial_year_id=? AND status='pending'");
                $stmt->execute([(int)$subscriptionFee['id'], $fyId]);
                $report['subscription_pending'] = (int)$stmt->fetchColumn();
                
                $report['subscription_not_charged'] = $report['subscription_total_members'] - $report['subscription_paid'] - $report['subscription_pending'];
                
                $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount),0) FROM member_fees WHERE fee_id=? AND financial_year_id=? AND status='paid'");
                $stmt->execute([(int)$subscriptionFee['id'], $fyId]);
                $report['subscription_total_collected'] = (float)$stmt->fetchColumn();
                
                $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount),0) FROM member_fees WHERE fee_id=? AND financial_year_id=? AND status='pending'");
                $stmt->execute([(int)$subscriptionFee['id'], $fyId]);
                $report['subscription_total_pending'] = (float)$stmt->fetchColumn();
            } else {
                $report['subscription_fee_id'] = 0;
                $report['subscription_fee_amount'] = 0;
                $report['subscription_financial_year'] = date('Y');
                $report['subscription_total_members'] = 0;
                $report['subscription_paid'] = 0;
                $report['subscription_pending'] = 0;
                $report['subscription_not_charged'] = 0;
                $report['subscription_total_collected'] = 0;
                $report['subscription_total_pending'] = 0;
            }
            
            // Loan Processing Fee Statistics (all time)
            if ($loanProcessingFee) {
                $report['loan_processing_fee_id'] = (int)$loanProcessingFee['id'];
                $report['loan_processing_fee_config'] = $loanProcessingFee['fee_type'] === 'percentage' 
                    ? ((float)$loanProcessingFee['amount'] . '%') 
                    : ('UGX ' . number_format($loanProcessingFee['amount']));
                
                $report['loan_processing_total_loans'] = (int)$this->db->query(
                    "SELECT COUNT(*) FROM loans WHERE status NOT IN ('draft','pending_approval','rejected')"
                )->fetchColumn();
                
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM member_fees WHERE fee_id=? AND status='paid'");
                $stmt->execute([(int)$loanProcessingFee['id']]);
                $report['loan_processing_paid'] = (int)$stmt->fetchColumn();
                
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM member_fees WHERE fee_id=? AND status='pending'");
                $stmt->execute([(int)$loanProcessingFee['id']]);
                $report['loan_processing_pending'] = (int)$stmt->fetchColumn();
                
                $report['loan_processing_not_charged'] = $report['loan_processing_total_loans'] - $report['loan_processing_paid'] - $report['loan_processing_pending'];
                
                $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount),0) FROM member_fees WHERE fee_id=? AND status='paid'");
                $stmt->execute([(int)$loanProcessingFee['id']]);
                $report['loan_processing_total_collected'] = (float)$stmt->fetchColumn();
                
                $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount),0) FROM member_fees WHERE fee_id=? AND status='pending'");
                $stmt->execute([(int)$loanProcessingFee['id']]);
                $report['loan_processing_total_pending'] = (float)$stmt->fetchColumn();
            } else {
                $report['loan_processing_fee_id'] = 0;
                $report['loan_processing_fee_config'] = 'Not configured';
                $report['loan_processing_total_loans'] = 0;
                $report['loan_processing_paid'] = 0;
                $report['loan_processing_pending'] = 0;
                $report['loan_processing_not_charged'] = 0;
                $report['loan_processing_total_collected'] = 0;
                $report['loan_processing_total_pending'] = 0;
            }
            
            // Overall totals
            $report['total_collected'] = $report['registration_total_collected'] + $report['subscription_total_collected'] + $report['loan_processing_total_collected'];
            $report['total_pending'] = $report['registration_total_pending'] + $report['subscription_total_pending'] + $report['loan_processing_total_pending'];
            
            // Get filtered member list based on filter parameter
            $report['members'] = $this->getFeeMembers($filter, $registrationFee, $subscriptionFee, $loanProcessingFee, $fyId);
            
            return $report;
        } catch (PDOException $e) {
            return [
                'registration_fee_id' => 0, 'registration_fee_amount' => 0, 'registration_total_members' => 0,
                'registration_paid' => 0, 'registration_pending' => 0, 'registration_not_charged' => 0,
                'registration_total_collected' => 0, 'registration_total_pending' => 0,
                'subscription_fee_id' => 0, 'subscription_fee_amount' => 0, 'subscription_financial_year' => date('Y'),
                'subscription_total_members' => 0, 'subscription_paid' => 0, 'subscription_pending' => 0,
                'subscription_not_charged' => 0, 'subscription_total_collected' => 0, 'subscription_total_pending' => 0,
                'loan_processing_fee_id' => 0, 'loan_processing_fee_config' => 'Not configured',
                'loan_processing_total_loans' => 0, 'loan_processing_paid' => 0, 'loan_processing_pending' => 0,
                'loan_processing_not_charged' => 0, 'loan_processing_total_collected' => 0, 'loan_processing_total_pending' => 0,
                'total_collected' => 0, 'total_pending' => 0, 'members' => [],
            ];
        }
    }

    /**
     * Get list of members based on fee payment filter
     */
    private function getFeeMembers(string $filter, $registrationFee, $subscriptionFee, $loanProcessingFee, $fyId): array
    {
        try {
            $query = '';
            $params = [];
            
            switch ($filter) {
                case 'registration_paid':
                    if (!$registrationFee) return [];
                    $query = "SELECT DISTINCT m.*, mf.amount as fee_amount, mf.paid_date
                              FROM members m
                              JOIN member_fees mf ON mf.member_id = m.id
                              WHERE mf.fee_id = ? AND mf.status = 'paid'
                              ORDER BY m.member_number";
                    $params = [(int)$registrationFee['id']];
                    break;
                    
                case 'registration_pending':
                    if (!$registrationFee) return [];
                    $query = "SELECT DISTINCT m.*, mf.amount as fee_amount, mf.charged_date
                              FROM members m
                              JOIN member_fees mf ON mf.member_id = m.id
                              WHERE mf.fee_id = ? AND mf.status = 'pending'
                              ORDER BY m.member_number";
                    $params = [(int)$registrationFee['id']];
                    break;
                    
                case 'registration_not_charged':
                    if (!$registrationFee) return [];
                    $query = "SELECT m.*, NULL as fee_amount, NULL as charged_date
                              FROM members m
                              WHERE NOT EXISTS (
                                  SELECT 1 FROM member_fees mf 
                                  WHERE mf.member_id = m.id AND mf.fee_id = ?
                              )
                              ORDER BY m.member_number";
                    $params = [(int)$registrationFee['id']];
                    break;
                    
                case 'subscription_paid':
                    if (!$subscriptionFee || !$fyId) return [];
                    $query = "SELECT DISTINCT m.*, mf.amount as fee_amount, mf.paid_date
                              FROM members m
                              JOIN member_fees mf ON mf.member_id = m.id
                              WHERE mf.fee_id = ? AND mf.financial_year_id = ? AND mf.status = 'paid'
                              ORDER BY m.member_number";
                    $params = [(int)$subscriptionFee['id'], $fyId];
                    break;
                    
                case 'subscription_pending':
                    if (!$subscriptionFee || !$fyId) return [];
                    $query = "SELECT DISTINCT m.*, mf.amount as fee_amount, mf.charged_date
                              FROM members m
                              JOIN member_fees mf ON mf.member_id = m.id
                              WHERE mf.fee_id = ? AND mf.financial_year_id = ? AND mf.status = 'pending'
                              ORDER BY m.member_number";
                    $params = [(int)$subscriptionFee['id'], $fyId];
                    break;
                    
                case 'subscription_not_charged':
                    if (!$subscriptionFee || !$fyId) return [];
                    $query = "SELECT m.*, NULL as fee_amount, NULL as charged_date
                              FROM members m
                              WHERE m.status = 'active'
                              AND NOT EXISTS (
                                  SELECT 1 FROM member_fees mf 
                                  WHERE mf.member_id = m.id 
                                  AND mf.fee_id = ? 
                                  AND mf.financial_year_id = ?
                              )
                              ORDER BY m.member_number";
                    $params = [(int)$subscriptionFee['id'], $fyId];
                    break;
                    
                case 'loan_processing_paid':
                    if (!$loanProcessingFee) return [];
                    $query = "SELECT DISTINCT m.*, mf.amount as fee_amount, mf.paid_date, l.loan_number
                              FROM members m
                              JOIN member_fees mf ON mf.member_id = m.id
                              LEFT JOIN loans l ON l.id = mf.loan_id
                              WHERE mf.fee_id = ? AND mf.status = 'paid'
                              ORDER BY m.member_number";
                    $params = [(int)$loanProcessingFee['id']];
                    break;
                    
                case 'loan_processing_pending':
                    if (!$loanProcessingFee) return [];
                    $query = "SELECT DISTINCT m.*, mf.amount as fee_amount, mf.charged_date, l.loan_number
                              FROM members m
                              JOIN member_fees mf ON mf.member_id = m.id
                              LEFT JOIN loans l ON l.id = mf.loan_id
                              WHERE mf.fee_id = ? AND mf.status = 'pending'
                              ORDER BY m.member_number";
                    $params = [(int)$loanProcessingFee['id']];
                    break;
                    
                case 'all':
                default:
                    return [];
            }
            
            if (empty($query)) return [];
            
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            return [];
        }
    }

    // ================================================================
    // LOANS DUE THIS WEEK REPORT
    // ================================================================

    public function getLoansDeThisWeek(): array
    {
        try {
            $report = [];
            
            // Get installments due this week
            $query = "
                SELECT 
                    li.id AS installment_id,
                    l.loan_number,
                    l.id AS loan_id,
                    l.loan_amount,
                    l.outstanding AS loan_outstanding,
                    l.member_id,
                    m.member_number,
                    m.first_name,
                    m.last_name,
                    CONCAT(m.first_name, ' ', m.last_name) AS member_name,
                    m.phone,
                    m.email,
                    li.installment_no AS installment_number,
                    li.due_date,
                    li.principal_due AS principal_amount,
                    li.interest_due AS interest_amount,
                    li.amount_due AS total_due,
                    li.amount_paid,
                    li.remaining,
                    li.status,
                    li.paid_date,
                    DATEDIFF(li.due_date, CURDATE()) AS days_until_due,
                    CASE 
                        WHEN DATEDIFF(li.due_date, CURDATE()) < 0 THEN 'Overdue'
                        WHEN DATEDIFF(li.due_date, CURDATE()) = 0 THEN 'Due Today'
                        WHEN DATEDIFF(li.due_date, CURDATE()) = 1 THEN 'Due Tomorrow'
                        WHEN DATEDIFF(li.due_date, CURDATE()) <= 7 THEN CONCAT('Due in ', DATEDIFF(li.due_date, CURDATE()), ' days')
                        ELSE 'Future'
                    END AS urgency_label,
                    DAYNAME(li.due_date) AS day_name
                FROM loan_installments li
                JOIN loans l ON l.id = li.loan_id
                JOIN members m ON m.id = l.member_id
                WHERE li.due_date >= CURDATE()
                  AND DATEDIFF(li.due_date, CURDATE()) <= 7
                  AND li.status IN ('pending', 'partial', 'overdue')
                  AND li.remaining > 0
                ORDER BY li.due_date ASC, m.first_name ASC
            ";
            
            $stmt = $this->db->query($query);
            $installments = $stmt->fetchAll();
            
            $report['installments'] = $installments;
            
            // Calculate summary from results
            $totalLoans = [];
            $totalMembers = [];
            $totalPrincipal = 0;
            $totalInterest = 0;
            $totalAmount = 0;
            $dueToday = 0;
            $dueTomorrow = 0;
            $overdue = 0;
            
            foreach ($installments as $inst) {
                $totalLoans[$inst['loan_id']] = true;
                $totalMembers[$inst['member_id']] = true;
                $totalPrincipal += (float)$inst['principal_amount'];
                $totalInterest += (float)$inst['interest_amount'];
                $totalAmount += (float)$inst['total_due'];
                
                $daysUntil = (int)$inst['days_until_due'];
                if ($daysUntil < 0) $overdue++;
                elseif ($daysUntil == 0) $dueToday++;
                elseif ($daysUntil == 1) $dueTomorrow++;
            }
            
            $report['summary'] = [
                'total_loans' => count($totalLoans),
                'total_installments' => count($installments),
                'unique_members' => count($totalMembers),
                'total_principal_due' => $totalPrincipal,
                'total_interest_due' => $totalInterest,
                'total_amount_due' => $totalAmount,
                'due_today' => $dueToday,
                'due_tomorrow' => $dueTomorrow,
                'overdue_count' => $overdue,
            ];
            
            // Get breakdown by day
            $byDay = [];
            foreach ($installments as $inst) {
                $date = $inst['due_date'];
                if (!isset($byDay[$date])) {
                    $byDay[$date] = [
                        'due_date' => $date,
                        'day_name' => $inst['day_name'],
                        'installments_count' => 0,
                        'loans_count' => 0,
                        'total_due' => 0,
                        'loans' => [],
                    ];
                }
                $byDay[$date]['installments_count']++;
                $byDay[$date]['loans'][$inst['loan_id']] = true;
                $byDay[$date]['total_due'] += (float)$inst['total_due'];
            }
            
            // Calculate unique loans per day
            foreach ($byDay as &$day) {
                $day['loans_count'] = count($day['loans']);
                unset($day['loans']);
            }
            
            $report['by_day'] = array_values($byDay);
            
            return $report;
            
        } catch (PDOException $e) {
            error_log("getLoansDeThisWeek error: " . $e->getMessage());
            return [
                'installments' => [],
                'summary' => [
                    'total_loans' => 0,
                    'total_installments' => 0,
                    'unique_members' => 0,
                    'total_principal_due' => 0,
                    'total_interest_due' => 0,
                    'total_amount_due' => 0,
                    'due_today' => 0,
                    'due_tomorrow' => 0,
                    'overdue_count' => 0,
                ],
                'by_day' => [],
            ];
        }
    }

    // ================================================================
    // SAVINGS REPORTS
    // ================================================================

    public function getSavingsReport(string $type = 'monthly', string $dateFrom = '', string $dateTo = '', int $year = 0, int $month = 0): array
    {
        try {
            $where = [];
            $params = [];

            if (!$year) $year = (int)date('Y');
            if (!$month) $month = (int)date('n');

            switch ($type) {
                case 'daily':
                    $date = $dateFrom ?: date('Y-m-d');
                    $where[] = 's.transaction_date = ?';
                    $params[] = $date;
                    break;
                case 'weekly':
                    $from = $dateFrom ?: date('Y-m-d', strtotime('monday this week'));
                    $to   = $dateTo ?: date('Y-m-d', strtotime('sunday this week'));
                    $where[] = 's.transaction_date BETWEEN ? AND ?';
                    $params[] = $from;
                    $params[] = $to;
                    break;
                case 'monthly':
                    $where[] = 'MONTH(s.transaction_date) = ? AND YEAR(s.transaction_date) = ?';
                    $params[] = $month;
                    $params[] = $year;
                    break;
                case 'annual':
                    $where[] = 'YEAR(s.transaction_date) = ?';
                    $params[] = $year;
                    break;
                case 'financial_year':
                    $where[] = 's.financial_year = ?';
                    $params[] = (string)$year;
                    break;
                case 'custom':
                    if ($dateFrom) { $where[] = 's.transaction_date >= ?'; $params[] = $dateFrom; }
                    if ($dateTo)   { $where[] = 's.transaction_date <= ?'; $params[] = $dateTo; }
                    break;
            }

            $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

            // Summary stats
            $sumStmt = $this->db->prepare(
                "SELECT COUNT(*) AS total_deposits,
                        COALESCE(SUM(COALESCE(s.credit,0)-COALESCE(s.debit,0)),0) AS total_amount,
                        COALESCE(AVG(COALESCE(s.credit,0)-COALESCE(s.debit,0)),0) AS avg_deposit,
                        COALESCE(MAX(COALESCE(s.credit,0)-COALESCE(s.debit,0)),0) AS highest_deposit,
                        COALESCE(MIN(COALESCE(s.credit,0)-COALESCE(s.debit,0)),0) AS lowest_deposit,
                        COUNT(DISTINCT s.member_id) AS members_saved
                 FROM savings s {$whereSQL}"
            );
            $sumStmt->execute($params);
            $summary = $sumStmt->fetch();

            // Total active members (for "did not save" calc)
            $totalActive = (int)$this->db->query("SELECT COUNT(*) FROM members WHERE status='active'")->fetchColumn();
            $summary['members_not_saved'] = $totalActive - (int)$summary['members_saved'];

            // Detailed records
            $listStmt = $this->db->prepare(
                "SELECT s.*, (COALESCE(s.credit,0)-COALESCE(s.debit,0)) AS amount,
                        m.first_name, m.last_name, m.member_number
                 FROM savings s
                 JOIN members m ON m.id = s.member_id
                 {$whereSQL}
                 ORDER BY s.transaction_date DESC, s.id DESC"
            );
            $listStmt->execute($params);
            $summary['records'] = $listStmt->fetchAll();

            return $summary;
        } catch (PDOException $e) {
            return ['total_deposits'=>0,'total_amount'=>0,'avg_deposit'=>0,
                    'highest_deposit'=>0,'lowest_deposit'=>0,'members_saved'=>0,
                    'members_not_saved'=>0,'records'=>[]];
        }
    }

    /**
     * Get list of members who didn't save in the given period.
     * Returns: member details with phone, WhatsApp-ready number, last saved date.
     */
    public function getMembersWhoDidntSave(string $type = 'monthly', string $dateFrom = '', string $dateTo = '', int $year = 0, int $month = 0): array
    {
        try {
            $where = [];
            $params = [];

            if (!$year) $year = (int)date('Y');
            if (!$month) $month = (int)date('n');

            // Build date range based on report type
            switch ($type) {
                case 'daily':
                    $date = $dateFrom ?: date('Y-m-d');
                    $where[] = 's.transaction_date = ?';
                    $params[] = $date;
                    break;
                case 'weekly':
                    $from = $dateFrom ?: date('Y-m-d', strtotime('monday this week'));
                    $to   = $dateTo ?: date('Y-m-d', strtotime('sunday this week'));
                    $where[] = 's.transaction_date BETWEEN ? AND ?';
                    $params[] = $from;
                    $params[] = $to;
                    break;
                case 'monthly':
                    $where[] = 'MONTH(s.transaction_date) = ? AND YEAR(s.transaction_date) = ?';
                    $params[] = $month;
                    $params[] = $year;
                    break;
                case 'annual':
                    $where[] = 'YEAR(s.transaction_date) = ?';
                    $params[] = $year;
                    break;
                case 'financial_year':
                    $where[] = 's.financial_year = ?';
                    $params[] = (string)$year;
                    break;
                case 'custom':
                    if ($dateFrom) { $where[] = 's.transaction_date >= ?'; $params[] = $dateFrom; }
                    if ($dateTo)   { $where[] = 's.transaction_date <= ?'; $params[] = $dateTo; }
                    break;
            }

            $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

            // Get members who saved in this period
            $savedStmt = $this->db->prepare(
                "SELECT DISTINCT s.member_id FROM savings s {$whereSQL}"
            );
            $savedStmt->execute($params);
            $savedMemberIds = $savedStmt->fetchAll(PDO::FETCH_COLUMN);

            error_log("getMembersWhoDidntSave: Found " . count($savedMemberIds) . " members who saved");
            error_log("getMembersWhoDidntSave: Date filter: " . $whereSQL);
            error_log("getMembersWhoDidntSave: Params: " . json_encode($params));

            // Get active members who did NOT save
            if (!empty($savedMemberIds)) {
                $placeholders = str_repeat('?,', count($savedMemberIds) - 1) . '?';
                $notInSQL = "AND m.id NOT IN ($placeholders)";
                $queryParams = $savedMemberIds;
            } else {
                // No one saved, so get all active members
                $notInSQL = '';
                $queryParams = [];
            }

            $query = "SELECT m.id, m.member_number, m.first_name, m.last_name, 
                             m.phone, m.email,
                             (SELECT MAX(s.transaction_date) 
                              FROM savings s 
                              WHERE s.member_id = m.id) AS last_saved_date
                      FROM members m
                      WHERE m.status = 'active' {$notInSQL}
                      ORDER BY m.first_name, m.last_name";

            $stmt = $this->db->prepare($query);
            $stmt->execute($queryParams);
            $nonSavers = $stmt->fetchAll();

            error_log("getMembersWhoDidntSave: Found " . count($nonSavers) . " members who didn't save");

            // Format phone numbers for WhatsApp (remove spaces, ensure + prefix)
            foreach ($nonSavers as &$member) {
                $phone = $member['phone'];
                $phone = preg_replace('/[^0-9+]/', '', $phone);
                if ($phone && substr($phone, 0, 1) !== '+') {
                    $phone = '+256' . ltrim($phone, '0'); // Default to Uganda country code
                }
                $member['whatsapp_number'] = $phone;
            }

            return $nonSavers;
        } catch (PDOException $e) {
            error_log("getMembersWhoDidntSave error: " . $e->getMessage());
            return [];
        }
    }

    // ================================================================
    // LOAN REPORTS
    // ================================================================

    public function getLoanReport(string $dateFrom = '', string $dateTo = ''): array
    {
        try {
            $where = [];
            $params = [];

            if ($dateFrom) { $where[] = 'l.issue_date >= ?'; $params[] = $dateFrom; }
            if ($dateTo)   { $where[] = 'l.issue_date <= ?'; $params[] = $dateTo; }

            $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

            $report = [];

            // All-time stats. Stage 8: "issued"/"loaned" mean actually
            // disbursed -- excludes draft/pending_approval/rejected loans
            // that have never had money move.
            $report['total_issued'] = (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status NOT IN ('draft','pending_approval','rejected')")->fetchColumn();
            $report['total_amount_loaned'] = (float)$this->db->query("SELECT COALESCE(SUM(loan_amount),0) FROM loans WHERE status NOT IN ('draft','pending_approval','rejected')")->fetchColumn();
            $report['active_loans'] = (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status='active'")->fetchColumn();
            $report['completed_loans'] = (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status='completed'")->fetchColumn();
            $report['overdue_loans'] = (int)$this->db->query(
                "SELECT COUNT(*) FROM loans WHERE status='overdue' OR (status='active' AND due_date < CURDATE())"
            )->fetchColumn();
            $report['outstanding_balance'] = (float)$this->db->query(
                "SELECT COALESCE(SUM(outstanding),0) FROM loans WHERE status IN('active','overdue')"
            )->fetchColumn();
            $report['total_repayments'] = (float)$this->db->query(
                "SELECT COALESCE(SUM(amount_paid),0) FROM loan_repayments"
            )->fetchColumn();
            $report['total_interest'] = (float)$this->db->query(
                "SELECT COALESCE(SUM(interest_amount),0) FROM loans WHERE status NOT IN ('draft','pending_approval','rejected')"
            )->fetchColumn();
            $report['avg_loan_amount'] = (float)$this->db->query(
                "SELECT COALESCE(AVG(loan_amount),0) FROM loans WHERE status NOT IN ('draft','pending_approval','rejected')"
            )->fetchColumn();
            $report['largest_loan'] = (float)$this->db->query(
                "SELECT COALESCE(MAX(loan_amount),0) FROM loans WHERE status NOT IN ('draft','pending_approval','rejected')"
            )->fetchColumn();

            // Enhanced Analytics - Principal vs Interest Breakdown
            $report['interest_recovered'] = (float)$this->db->query(
                "SELECT COALESCE(SUM(interest_paid),0) FROM loan_repayments"
            )->fetchColumn();
            $report['principal_recovered'] = $report['total_repayments'] - $report['interest_recovered'];
            
            $report['total_principal_outstanding'] = (float)$this->db->query(
                "SELECT COALESCE(SUM(loan_amount - amount_paid),0) FROM loans WHERE status IN('active','overdue')"
            )->fetchColumn();
            $report['total_interest_outstanding'] = (float)$this->db->query(
                "SELECT COALESCE(SUM(interest_amount - (SELECT COALESCE(SUM(interest_paid),0) FROM loan_repayments WHERE loan_id = loans.id)),0) 
                 FROM loans WHERE status IN('active','overdue')"
            )->fetchColumn();

            // Recovery rate
            $report['recovery_rate'] = $report['total_amount_loaned'] > 0 
                ? ($report['total_repayments'] / $report['total_amount_loaned']) * 100 
                : 0;

            // NEW: Defaulters Analysis (loans overdue by more than 30 days)
            $defaultQuery = $this->db->query(
                "SELECT 
                    COUNT(*) as defaulter_count,
                    COALESCE(SUM(outstanding),0) as total_defaulted_amount,
                    COALESCE(SUM(loan_amount - amount_paid),0) as defaulted_principal,
                    COALESCE(SUM(interest_amount - (SELECT COALESCE(SUM(interest_paid),0) FROM loan_repayments WHERE loan_id = loans.id)),0) as defaulted_interest
                 FROM loans 
                 WHERE status='overdue' AND DATEDIFF(CURDATE(), due_date) > 30"
            );
            $defaultData = $defaultQuery->fetch();
            $report['defaulter_count'] = (int)$defaultData['defaulter_count'];
            $report['total_defaulted_amount'] = (float)$defaultData['total_defaulted_amount'];
            $report['defaulted_principal'] = (float)$defaultData['defaulted_principal'];
            $report['defaulted_interest'] = (float)$defaultData['defaulted_interest'];

            // NEW: Detailed Defaulters List with Member Info
            $report['defaulters_list'] = $this->db->query(
                "SELECT 
                    m.id,
                    m.member_number,
                    m.first_name,
                    m.last_name,
                    m.phone,
                    m.email,
                    COUNT(l.id) as overdue_loans,
                    COALESCE(SUM(l.outstanding),0) as total_overdue,
                    COALESCE(SUM(l.loan_amount - l.amount_paid),0) as principal_overdue,
                    COALESCE(SUM(l.interest_amount - (SELECT COALESCE(SUM(interest_paid),0) FROM loan_repayments WHERE loan_id = l.id)),0) as interest_overdue,
                    MAX(DATEDIFF(CURDATE(), l.due_date)) as max_days_overdue
                 FROM members m
                 JOIN loans l ON l.member_id = m.id
                 WHERE l.status = 'overdue' 
                   AND l.outstanding > 0 
                   AND DATEDIFF(CURDATE(), l.due_date) > 30
                 GROUP BY m.id, m.member_number, m.first_name, m.last_name, m.phone, m.email
                 ORDER BY total_overdue DESC"
            )->fetchAll();

            // NEW: Portfolio Health Score (0-100)
            // Factors: Recovery rate (40%), Active loans ratio (30%), Overdue ratio (30%)
            $activeRatio = $report['total_issued'] > 0 
                ? ($report['active_loans'] / $report['total_issued']) * 100 
                : 0;
            $overdueRatio = $report['total_issued'] > 0 
                ? ($report['overdue_loans'] / $report['total_issued']) * 100 
                : 0;
            
            $recoveryScore = min(100, $report['recovery_rate']) * 0.4;
            $activeScore = min(100, $activeRatio) * 0.3;
            $overdueScore = (100 - min(100, $overdueRatio)) * 0.3;
            
            $report['health_score'] = round($recoveryScore + $activeScore + $overdueScore, 1);

            // PAR 30/60/90 (Portfolio at Risk)
            $totalOutstanding = $report['outstanding_balance'] > 0 ? $report['outstanding_balance'] : 1;
            
            $par30Amount = (float)$this->db->query(
                "SELECT COALESCE(SUM(outstanding),0) FROM loans 
                 WHERE status IN('active','overdue') AND DATEDIFF(CURDATE(), due_date) > 30"
            )->fetchColumn();
            $report['par30'] = ($par30Amount / $totalOutstanding) * 100;
            
            $par60Amount = (float)$this->db->query(
                "SELECT COALESCE(SUM(outstanding),0) FROM loans 
                 WHERE status IN('active','overdue') AND DATEDIFF(CURDATE(), due_date) > 60"
            )->fetchColumn();
            $report['par60'] = ($par60Amount / $totalOutstanding) * 100;
            
            $par90Amount = (float)$this->db->query(
                "SELECT COALESCE(SUM(outstanding),0) FROM loans 
                 WHERE status IN('active','overdue') AND DATEDIFF(CURDATE(), due_date) > 90"
            )->fetchColumn();
            $report['par90'] = ($par90Amount / $totalOutstanding) * 100;

            // Delinquency Aging Breakdown
            $report['delinquency_aging'] = [
                'current' => (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status='active' AND due_date >= CURDATE()")->fetchColumn(),
                'days_1_30' => (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status IN('active','overdue') AND DATEDIFF(CURDATE(), due_date) BETWEEN 1 AND 30")->fetchColumn(),
                'days_31_60' => (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status IN('active','overdue') AND DATEDIFF(CURDATE(), due_date) BETWEEN 31 AND 60")->fetchColumn(),
                'days_61_90' => (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status IN('active','overdue') AND DATEDIFF(CURDATE(), due_date) BETWEEN 61 AND 90")->fetchColumn(),
                'days_90_plus' => (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status='overdue' AND DATEDIFF(CURDATE(), due_date) > 90")->fetchColumn(),
            ];

            // Expected vs Actual Collections This Month
            $report['expected_this_month'] = (float)$this->db->query(
                "SELECT COALESCE(SUM(outstanding),0) FROM loans 
                 WHERE status IN('active','overdue') AND MONTH(due_date) = MONTH(CURDATE()) AND YEAR(due_date) = YEAR(CURDATE())"
            )->fetchColumn();
            $report['actual_this_month'] = (float)$this->db->query(
                "SELECT COALESCE(SUM(amount_paid),0) FROM loan_repayments 
                 WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())"
            )->fetchColumn();

            // Best Payers (Top 10 by total repaid)
            $report['best_payers'] = $this->db->query(
                "SELECT m.id, 
                        m.first_name, 
                        m.last_name, 
                        m.member_number,
                        m.phone,
                        m.email,
                        CONCAT(m.first_name, ' ', m.last_name) as name,
                        COALESCE(SUM(r.amount_paid),0) as total_paid,
                        COUNT(DISTINCT r.loan_id) as total_loans,
                        COUNT(DISTINCT r.loan_id) as loans_count
                 FROM members m
                 JOIN loan_repayments r ON r.member_id = m.id
                 GROUP BY m.id, m.first_name, m.last_name, m.member_number, m.phone, m.email
                 ORDER BY total_paid DESC
                 LIMIT 10"
            )->fetchAll();

            // Worst Payers (Top 10 by overdue amount)
            $report['worst_payers'] = $this->db->query(
                "SELECT m.id, 
                        m.first_name, 
                        m.last_name, 
                        m.member_number,
                        m.phone,
                        m.email,
                        CONCAT(m.first_name, ' ', m.last_name) as name,
                        COALESCE(SUM(l.outstanding),0) as total_overdue,
                        COALESCE(SUM(l.outstanding),0) as amount,
                        COUNT(l.id) as overdue_loans_count,
                        COUNT(l.id) as overdue_loans,
                        MAX(DATEDIFF(CURDATE(), l.due_date)) as max_days_overdue,
                        MAX(DATEDIFF(CURDATE(), l.due_date)) as days
                 FROM members m
                 JOIN loans l ON l.member_id = m.id
                 WHERE l.status = 'overdue' AND l.outstanding > 0
                 GROUP BY m.id, m.first_name, m.last_name, m.member_number, m.phone, m.email
                 ORDER BY total_overdue DESC
                 LIMIT 10"
            )->fetchAll();

            // Overdue Loans Detailed
            $report['overdue_loans'] = $this->db->query(
                "SELECT l.*, 
                        m.first_name, 
                        m.last_name, 
                        m.member_number,
                        m.phone,
                        m.email,
                        CONCAT(m.first_name, ' ', m.last_name) as member_name,
                        DATEDIFF(CURDATE(), l.due_date) AS days_overdue,
                        0 as overdue_amount,
                        0 as overdue_installments,
                        l.issue_date as first_overdue_date
                 FROM loans l
                 JOIN members m ON m.id = l.member_id
                 WHERE l.status = 'overdue' AND l.outstanding > 0
                 ORDER BY days_overdue DESC"
            )->fetchAll();

            // Loan Cohort Analysis
            $report['cohort_analysis'] = $this->db->query(
                "SELECT 
                    DATE_FORMAT(issue_date, '%Y-%m') as cohort_month,
                    DATE_FORMAT(issue_date, '%b %Y') as cohort_label,
                    COUNT(*) as total_loans,
                    SUM(loan_amount) as total_disbursed,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
                    SUM(CASE WHEN status IN ('active','overdue') THEN 1 ELSE 0 END) as active_count,
                    SUM(CASE WHEN status = 'completed' THEN loan_amount ELSE 0 END) as completed_amount,
                    ROUND(AVG(CASE WHEN status = 'completed' THEN DATEDIFF(
                        (SELECT MAX(payment_date) FROM loan_repayments WHERE loan_id = loans.id),
                        issue_date
                    ) END), 0) as avg_days_to_complete
                 FROM loans
                 WHERE status NOT IN ('draft','pending_approval','rejected')
                 GROUP BY cohort_month, cohort_label
                 ORDER BY cohort_month DESC
                 LIMIT 12"
            )->fetchAll();

            // Monthly recovery trend (last 6 months)
            $report['recovery_trend'] = $this->db->query(
                "SELECT 
                    DATE_FORMAT(payment_date, '%Y-%m') as month_key,
                    DATE_FORMAT(payment_date, '%b %Y') as month_label,
                    SUM(amount_paid) as total_collected,
                    SUM(interest_paid) as interest_collected,
                    SUM(amount_paid - interest_paid) as principal_collected
                 FROM loan_repayments
                 WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                 GROUP BY month_key, month_label
                 ORDER BY month_key ASC"
            )->fetchAll();

            // Filtered loan list
            $listStmt = $this->db->prepare(
                "SELECT l.*, m.first_name, m.last_name, m.member_number,
                        DATEDIFF(l.due_date, CURDATE()) AS days_remaining
                 FROM loans l
                 JOIN members m ON m.id = l.member_id
                 {$whereSQL}
                 ORDER BY l.issue_date DESC"
            );
            $listStmt->execute($params);
            $report['loans'] = $listStmt->fetchAll();

            return $report;
        } catch (PDOException $e) {
            return ['total_issued'=>0,'total_amount_loaned'=>0,'active_loans'=>0,
                    'completed_loans'=>0,'overdue_loans'=>0,'outstanding_balance'=>0,
                    'total_repayments'=>0,'total_interest'=>0,'avg_loan_amount'=>0,
                    'largest_loan'=>0,'loans'=>[]];
        }
    }

    public function getLoanAgingReport(): array
    {
        $empty = fn() => ['count' => 0, 'amount' => 0.0, 'loans' => []];
        $buckets = [
            'current'      => $empty(),
            'days_1_30'    => $empty(),
            'days_31_60'   => $empty(),
            'days_61_90'   => $empty(),
            'days_90_plus' => $empty(),
        ];

        try {
            $loans = $this->db->query(
                "SELECT l.*, m.first_name, m.last_name, m.member_number,
                        DATEDIFF(CURDATE(), l.due_date) AS days_overdue
                 FROM loans l
                 JOIN members m ON m.id = l.member_id
                 WHERE l.status IN ('active','overdue') AND l.outstanding > 0
                 ORDER BY l.due_date ASC"
            )->fetchAll();

            $totalCount = 0;
            $totalAmount = 0.0;

            foreach ($loans as $l) {
                $days = (int)$l['days_overdue'];
                if ($days <= 0)       { $key = 'current'; }
                elseif ($days <= 30)  { $key = 'days_1_30'; }
                elseif ($days <= 60)  { $key = 'days_31_60'; }
                elseif ($days <= 90)  { $key = 'days_61_90'; }
                else                  { $key = 'days_90_plus'; }

                $buckets[$key]['count']++;
                $buckets[$key]['amount'] += (float)$l['outstanding'];
                $buckets[$key]['loans'][] = $l;

                $totalCount++;
                $totalAmount += (float)$l['outstanding'];
            }

            $buckets['total_count'] = $totalCount;
            $buckets['total_amount'] = $totalAmount;

            return $buckets;
        } catch (PDOException $e) {
            $buckets['total_count'] = 0;
            $buckets['total_amount'] = 0.0;
            return $buckets;
        }
    }

    // ================================================================
    // LOAN REPAYMENT REPORTS
    // ================================================================

    public function getRepaymentReport(string $type = 'monthly', string $dateFrom = '', string $dateTo = '', int $year = 0, int $month = 0): array
    {
        try {
            $where = [];
            $params = [];

            if (!$year) $year = (int)date('Y');
            if (!$month) $month = (int)date('n');

            switch ($type) {
                case 'daily':
                    $date = $dateFrom ?: date('Y-m-d');
                    $where[] = 'r.payment_date = ?';
                    $params[] = $date;
                    break;
                case 'weekly':
                    $from = $dateFrom ?: date('Y-m-d', strtotime('monday this week'));
                    $to   = $dateTo ?: date('Y-m-d', strtotime('sunday this week'));
                    $where[] = 'r.payment_date BETWEEN ? AND ?';
                    $params[] = $from;
                    $params[] = $to;
                    break;
                case 'monthly':
                    $where[] = 'MONTH(r.payment_date) = ? AND YEAR(r.payment_date) = ?';
                    $params[] = $month;
                    $params[] = $year;
                    break;
                case 'custom':
                    if ($dateFrom) { $where[] = 'r.payment_date >= ?'; $params[] = $dateFrom; }
                    if ($dateTo)   { $where[] = 'r.payment_date <= ?'; $params[] = $dateTo; }
                    break;
            }

            $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

            // Summary
            $sumStmt = $this->db->prepare(
                "SELECT COUNT(*) AS total_payments,
                        COALESCE(SUM(r.amount_paid),0) AS total_repaid,
                        COUNT(DISTINCT r.member_id) AS members_paid
                 FROM loan_repayments r {$whereSQL}"
            );
            $sumStmt->execute($params);
            $summary = $sumStmt->fetch();

            // Interest earned from loans that had repayments in this period
            $intStmt = $this->db->prepare(
                "SELECT COALESCE(SUM(l.interest_amount),0)
                 FROM loans l
                 WHERE l.id IN (SELECT DISTINCT r.loan_id FROM loan_repayments r {$whereSQL})"
            );
            $intStmt->execute($params);
            $summary['interest_earned'] = (float)$intStmt->fetchColumn();

            // Detailed records
            $listStmt = $this->db->prepare(
                "SELECT r.*, l.loan_number, l.outstanding AS loan_outstanding,
                        m.first_name, m.last_name, m.member_number
                 FROM loan_repayments r
                 JOIN loans l ON l.id = r.loan_id
                 JOIN members m ON m.id = r.member_id
                 {$whereSQL}
                 ORDER BY r.payment_date DESC, r.id DESC"
            );
            $listStmt->execute($params);
            $summary['records'] = $listStmt->fetchAll();

            return $summary;
        } catch (PDOException $e) {
            return ['total_payments'=>0,'total_repaid'=>0,'members_paid'=>0,
                    'interest_earned'=>0,'records'=>[]];
        }
    }

    // ================================================================
    // SHARE REPORTS
    // ================================================================

    /**
     * Stage 4-A: previously read only `withdrawals.retained_amount`, blind
     * to `share_transactions` entirely -- meaning it silently omitted every
     * Stage 3 historical entry (and would have omitted a future Stage 4
     * current transaction too). Fixed by delegating the aggregate
     * calculations to ShareModel's already-proven, already-tested
     * withdrawals+share_transactions merge (ShareModel::totalShareCapital()/
     * shareholderCount()/topShareholders()) rather than re-deriving the
     * same merge/exclusion SQL a second time here. ShareModel's own
     * unmirroredWithdrawalWhere() is what prevents a Stage 2 retained-
     * withdrawal mirror from being counted once from `withdrawals` and
     * again from `share_transactions` -- unchanged, reused exactly as-is.
     * Return shape (keys, 'total_shares' field name, row order) is
     * unchanged from before this fix, so reports/shares.php needs no edit.
     */
    public function getShareReport(): array
    {
        try {
            $shareModel = new ShareModel();
            $shareValue = (float)(new SettingsModel())->get('share_value', '20000');

            $report = [];
            $report['total_share_capital'] = $shareModel->totalShareCapital();
            $report['total_shareholders'] = $shareModel->shareholderCount();

            $report['avg_shares'] = $report['total_shareholders'] > 0
                ? round($report['total_share_capital'] / $report['total_shareholders'], 2)
                : 0;

            // Top shareholders -- ShareModel::topShareholders() already
            // returns id/first_name/last_name/member_number/total_capital/
            // total_quantity, merged across both sources; remapped to
            // 'total_shares' here only to preserve the exact field name the
            // existing, unmodified reports/shares.php view already expects.
            $report['top_shareholders'] = array_map(
                fn(array $row) => [
                    'first_name'    => $row['first_name'],
                    'last_name'     => $row['last_name'],
                    'member_number' => $row['member_number'],
                    'total_shares'  => (float)$row['total_capital'],
                ],
                $shareModel->topShareholders($shareValue, 20)
            );

            return $report;
        } catch (PDOException $e) {
            return ['total_share_capital'=>0,'total_shareholders'=>0,'avg_shares'=>0,'top_shareholders'=>[]];
        }
    }

    // ================================================================
    // WITHDRAWAL REPORTS
    // ================================================================

    public function getWithdrawalReport(int $year = 0): array
    {
        try {
            if (!$year) $year = (int)date('Y');

            $report = [];

            $stmt = $this->db->prepare(
                "SELECT w.*, m.first_name, m.last_name, m.member_number
                 FROM withdrawals w
                 JOIN members m ON m.id = w.member_id
                 WHERE w.financial_year = ?
                 ORDER BY w.withdrawal_date DESC"
            );
            $stmt->execute([$year]);
            $report['withdrawals'] = $stmt->fetchAll();

            // Totals for the year
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) AS total_count,
                        COALESCE(SUM(withdrawal_amount),0) AS total_withdrawn,
                        COALESCE(SUM(retained_amount),0) AS total_retained
                 FROM withdrawals WHERE financial_year = ?"
            );
            $stmt->execute([$year]);
            $totals = $stmt->fetch();
            $report['total_count']     = (int)$totals['total_count'];
            $report['total_withdrawn'] = (float)$totals['total_withdrawn'];
            $report['total_retained']  = (float)$totals['total_retained'];

            // Members who have not yet made their ANNUAL COMPULSORY
            // withdrawal this year. Type-scoped (Stage 17 Part E) -- a
            // voluntary withdrawal (which may legitimately repeat multiple
            // times a year) must not exclude a member from this list; the
            // report's intent is specifically about the annual entitlement.
            $stmt = $this->db->prepare(
                "SELECT m.first_name, m.last_name, m.member_number,
                        COALESCE((SELECT SUM(COALESCE(s.credit,0)-COALESCE(s.debit,0)) FROM savings s WHERE s.member_id=m.id),0) AS total_savings
                 FROM members m
                 WHERE m.status='active'
                 AND NOT EXISTS (SELECT 1 FROM withdrawals w WHERE w.member_id=m.id AND w.financial_year=? AND w.withdrawal_type='annual_compulsory')
                 ORDER BY m.member_number"
            );
            $stmt->execute([$year]);
            $report['not_withdrawn'] = $stmt->fetchAll();

            // Available years
            $report['years'] = $this->db->query(
                "SELECT DISTINCT financial_year FROM withdrawals ORDER BY financial_year DESC"
            )->fetchAll(PDO::FETCH_COLUMN);

            return $report;
        } catch (PDOException $e) {
            return ['withdrawals'=>[],'total_count'=>0,'total_withdrawn'=>0,
                    'total_retained'=>0,'not_withdrawn'=>[],'years'=>[]];
        }
    }

    // ================================================================
    // FINANCIAL SUMMARY
    // ================================================================

    /**
     * Financial Summary for report-financial (ReportController::financial).
     * Callers: ReportController::financial. Share capital uses ShareModel
     * (share_transactions + unmirrored withdrawals.retained_amount), same as
     * Dashboard / getShareReport. User: fix report-financial zeros when data exists.
     */
    public function getFinancialSummary(): array
    {
        try {
            $report = [];
            $report['total_savings'] = (float)$this->db->query("SELECT COALESCE(SUM(COALESCE(credit,0)-COALESCE(debit,0)),0) FROM savings")->fetchColumn();
            // Was withdrawals.retained_amount only — same Stage 4-A gap already
            // fixed for Dashboard and Reports > Shares. Share capital now lives
            // primarily in share_transactions (historical + IV transfers + purchases);
            // ShareModel::totalShareCapital() merges those with any unmirrored
            // retained withdrawals so this page stays in sync automatically.
            $report['total_share_capital'] = (new ShareModel())->totalShareCapital();
            $report['total_loans_issued'] = (float)$this->db->query("SELECT COALESCE(SUM(loan_amount),0) FROM loans WHERE status NOT IN ('draft','pending_approval','rejected')")->fetchColumn();
            $report['outstanding_balance'] = (float)$this->db->query("SELECT COALESCE(SUM(outstanding),0) FROM loans WHERE status IN('active','overdue')")->fetchColumn();
            $report['interest_earned'] = (float)$this->db->query("SELECT COALESCE(SUM(interest_amount),0) FROM loans WHERE status NOT IN ('draft','pending_approval','rejected')")->fetchColumn();
            $report['withdrawals_paid'] = (float)$this->db->query("SELECT COALESCE(SUM(withdrawal_amount),0) FROM withdrawals")->fetchColumn();

            // Net Club Position = Savings + Shares + Outstanding Loans + Interest - Withdrawals
            $report['net_position'] = $report['total_savings'] + $report['total_share_capital']
                                    + $report['outstanding_balance'] + $report['interest_earned']
                                    - $report['withdrawals_paid'];

            // Monthly trends (last 12 months)
            $report['monthly_savings'] = $this->db->query(
                "SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS month,
                        SUM(COALESCE(credit,0)-COALESCE(debit,0)) AS total
                 FROM savings
                 WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                 GROUP BY month ORDER BY month ASC"
            )->fetchAll();

            $report['monthly_loans'] = $this->db->query(
                "SELECT DATE_FORMAT(issue_date, '%Y-%m') AS month,
                        COUNT(*) AS count, SUM(loan_amount) AS total
                 FROM loans
                 WHERE issue_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                   AND status NOT IN ('draft','pending_approval','rejected')
                 GROUP BY month ORDER BY month ASC"
            )->fetchAll();

            $report['monthly_repayments'] = $this->db->query(
                "SELECT DATE_FORMAT(payment_date, '%Y-%m') AS month,
                        SUM(amount_paid) AS total
                 FROM loan_repayments
                 WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                 GROUP BY month ORDER BY month ASC"
            )->fetchAll();

            // Member growth (last 12 months)
            $report['monthly_members'] = $this->db->query(
                "SELECT DATE_FORMAT(join_date, '%Y-%m') AS month,
                        COUNT(*) AS new_members
                 FROM members
                 WHERE join_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                 GROUP BY month ORDER BY month ASC"
            )->fetchAll();

            return $report;
        } catch (PDOException $e) {
            return ['total_savings'=>0,'total_share_capital'=>0,'total_loans_issued'=>0,
                    'outstanding_balance'=>0,'interest_earned'=>0,'withdrawals_paid'=>0,
                    'net_position'=>0,'monthly_savings'=>[],'monthly_loans'=>[],
                    'monthly_repayments'=>[],'monthly_members'=>[]];
        }
    }

    // ================================================================
    // CHART DATA
    // ================================================================

    public function getChartData(): array
    {
        try {
            $data = [];

            // Savings growth (last 12 months)
            $data['savings_growth'] = $this->db->query(
                "SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS month,
                        DATE_FORMAT(transaction_date, '%b %Y') AS label,
                        SUM(COALESCE(credit,0)-COALESCE(debit,0)) AS total
                 FROM savings
                 WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                 GROUP BY month, label ORDER BY month ASC"
            )->fetchAll();

            // Loan issuance (last 12 months)
            $data['loan_issuance'] = $this->db->query(
                "SELECT DATE_FORMAT(issue_date, '%Y-%m') AS month,
                        DATE_FORMAT(issue_date, '%b %Y') AS label,
                        COUNT(*) AS count, SUM(loan_amount) AS total
                 FROM loans
                 WHERE issue_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                 GROUP BY month, label ORDER BY month ASC"
            )->fetchAll();

            // Loan repayments (last 12 months)
            $data['repayments'] = $this->db->query(
                "SELECT DATE_FORMAT(payment_date, '%Y-%m') AS month,
                        DATE_FORMAT(payment_date, '%b %Y') AS label,
                        SUM(amount_paid) AS total
                 FROM loan_repayments
                 WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                 GROUP BY month, label ORDER BY month ASC"
            )->fetchAll();

            // Member growth (last 12 months)
            $data['member_growth'] = $this->db->query(
                "SELECT DATE_FORMAT(join_date, '%Y-%m') AS month,
                        DATE_FORMAT(join_date, '%b %Y') AS label,
                        COUNT(*) AS new_members
                 FROM members
                 WHERE join_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                 GROUP BY month, label ORDER BY month ASC"
            )->fetchAll();

            return $data;
        } catch (PDOException $e) {
            return ['savings_growth'=>[],'loan_issuance'=>[],'repayments'=>[],'member_growth'=>[]];
        }
    }

    // ================================================================
    // ACTIVITY LOG
    // ================================================================

    public function log(int $userId, string $action, string $desc = ''): void
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO `activity_logs`(`user_id`,`action`,`description`,`ip_address`)
                 VALUES (?,?,?,?)"
            );
            $stmt->execute([$userId, $action, $desc, $_SERVER['REMOTE_ADDR'] ?? null]);
        } catch (PDOException $e) {}
    }
}
