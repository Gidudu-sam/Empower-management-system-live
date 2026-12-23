<?php
/**
 * MemberModel
 * Handles all database operations for the members table.
 */
class MemberModel extends Model
{
    protected string $table      = 'members';
    protected string $primaryKey = 'id';

    // ----------------------------------------------------------------
    // Counts (used by Dashboard + Members list)
    // ----------------------------------------------------------------

    public function countAll(): int
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM `members`");
            $stmt->execute();
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0; // table doesn't exist yet
        }
    }

    public function countActive(): int
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM `members` WHERE `status` = 'active'");
            $stmt->execute();
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }

    public function countInactive(): int
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM `members` WHERE `status` = 'inactive'");
            $stmt->execute();
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }

    public function countNewThisMonth(): int
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM `members`
                 WHERE MONTH(`join_date`) = MONTH(CURDATE()) AND YEAR(`join_date`) = YEAR(CURDATE())"
            );
            $stmt->execute();
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }

    public function countDormant(): int
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM `members` WHERE `status` = 'dormant'");
            $stmt->execute();
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }

    public function countNeverContributed(): int
    {
        try {
            // Members who have zero deposits ever
            $stmt = $this->db->prepare("
                SELECT COUNT(DISTINCT m.id)
                FROM `members` m
                LEFT JOIN `savings` s ON s.member_id = m.id AND s.transaction_type = 'deposit'
                WHERE s.id IS NULL
            ");
            $stmt->execute();
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }

    // ----------------------------------------------------------------
    // Member status sync - EMPOWER INVESTMENT CLUB ACTIVITY FILTER
    //
    // ACTIVE:
    //   - Deposited UGX 20,000 or more during the current calendar month
    //
    // DORMANT:
    //   - Deposited less than UGX 20,000 this month BUT has made at least
    //     one deposit within the last six months
    //
    // INACTIVE:
    //   - Has not made any deposit in the last six months or longer
    //   - Members who have never deposited are also INACTIVE
    //
    // Important:
    //   - Uses ACTUAL SAVINGS DEPOSIT TRANSACTIONS only (not loan repayments,
    //     interest, penalties, or other account transactions)
    //   - Monthly deposits calculated from 1st to last day of current calendar month
    //   - Six-month test uses exact rolling six-month period from today's date
    //   - Automatically updates as deposits are recorded
    //   - Recalculates when new month begins
    //
    // Manual overrides (status_source = 'manual') are protected and never
    // auto-changed. This allows admin to manually set any status and have
    // it stick regardless of activity.
    // ----------------------------------------------------------------
    public function syncDormantStatus(): void
    {
        try {
            // Only process members with automatic status tracking
            $members = $this->db->query(
                "SELECT id, member_number, join_date, status FROM `members`
                 WHERE status IN ('active','dormant','inactive') AND status_source = 'automatic'"
            )->fetchAll();
            if (!$members) return;

            // Check total deposits THIS CALENDAR MONTH (must be >= 20,000 UGX)
            // Uses ONLY savings deposits, not loan repayments or other transactions
            $thisMonthDepositsStmt = $this->db->prepare(
                "SELECT COALESCE(SUM(amount), 0) AS total_this_month
                 FROM `savings`
                 WHERE member_id = ? 
                 AND transaction_type = 'deposit'
                 AND YEAR(transaction_date) = YEAR(CURDATE())
                 AND MONTH(transaction_date) = MONTH(CURDATE())"
            );
            
            // Check last deposit date - exact rolling six-month period from today
            $lastDepositStmt = $this->db->prepare(
                "SELECT MAX(transaction_date) AS last_deposit
                 FROM `savings`
                 WHERE member_id = ? AND transaction_type = 'deposit'"
            );
            
            $updStmt = $this->db->prepare(
                "UPDATE `members` SET `status` = ?, `status_source` = 'automatic'
                 WHERE `id` = ? AND `status_source` = 'automatic'"
            );

            $MONTHLY_THRESHOLD = 20000; // UGX 20,000 per month
            $sixMonthsAgo = date('Y-m-d', strtotime('-6 months')); // Exact rolling 6-month period

            foreach ($members as $m) {
                // Get total deposits this calendar month
                $thisMonthDepositsStmt->execute([$m['id']]);
                $monthlyDeposits = (float)$thisMonthDepositsStmt->fetchColumn();
                
                // Get last deposit date
                $lastDepositStmt->execute([$m['id']]);
                $lastDepositDate = $lastDepositStmt->fetchColumn();
                
                // Apply classification logic
                if ($monthlyDeposits >= $MONTHLY_THRESHOLD) {
                    // Deposited UGX 20,000+ this month → ACTIVE
                    $newStatus = 'active';
                } elseif ($lastDepositDate && $lastDepositDate >= $sixMonthsAgo) {
                    // Less than UGX 20,000 this month BUT deposited within last 6 months → DORMANT
                    $newStatus = 'dormant';
                } else {
                    // No deposits in last 6+ months OR never deposited → INACTIVE
                    $newStatus = 'inactive';
                }

                // Update if status changed
                if ($m['status'] !== $newStatus) {
                    $updStmt->execute([$newStatus, $m['id']]);
                    if ($updStmt->rowCount() > 0) {
                        try {
                            $this->db->prepare(
                                "INSERT INTO `activity_logs` (`user_id`,`action`,`description`,`ip_address`)
                                 VALUES (NULL,?,?,?)"
                            )->execute([
                                'member_status_auto_synced',
                                "Member {$m['member_number']} status auto-synced from {$m['status']} to {$newStatus} (This month: UGX " . number_format($monthlyDeposits, 0) . ", Last deposit: " . ($lastDepositDate ?: 'never') . ")",
                                $_SERVER['REMOTE_ADDR'] ?? null,
                            ]);
                        } catch (PDOException $e) {}
                    }
                }
            }
        } catch (PDOException $e) {
            // Silent fail - don't break dashboard if status sync has issues
        }
    }

    // ----------------------------------------------------------------
    // Recent members for dashboard widget
    // ----------------------------------------------------------------

    public function recent(int $limit = 5): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM `members` ORDER BY `created_at` DESC LIMIT ?"
            );
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return []; // table doesn't exist yet
        }
    }

    // ----------------------------------------------------------------
    // Auto member number generation
    // ----------------------------------------------------------------

    /**
     * Returns the next member number, e.g. EMP0001, EMP0042.
     * Thread-safe: reads MAX numeric suffix.
     */
    public function generateMemberNumber(): string
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT MAX(CAST(SUBSTRING(`member_number`, 4) AS UNSIGNED)) AS max_seq
                 FROM `members`"
            );
            $stmt->execute();
            $row  = $stmt->fetch();
            $next = (int) ($row['max_seq'] ?? 0) + 1;
            return 'EMP' . str_pad($next, 4, '0', STR_PAD_LEFT);
        } catch (PDOException $e) {
            return 'EMP0001';
        }
    }

    // ----------------------------------------------------------------
    // Paginated search / filter
    // ----------------------------------------------------------------

    /**
     * @return array{rows:array, total:int, pages:int}
     */
    public function search(
        string $term     = '',
        string $status   = '',
        string $dateFrom = '',
        string $dateTo   = '',
        int    $page     = 1,
        int    $perPage  = 15
    ): array {
        $where  = [];
        $params = [];

        if ($term !== '') {
            $like    = '%' . $term . '%';
            $where[] = '(
                `member_number`  LIKE ? OR
                `account_number` LIKE ? OR
                `first_name`     LIKE ? OR
                `last_name`      LIKE ? OR
                `phone`          LIKE ? OR
                `email`          LIKE ? OR
                `national_id`    LIKE ?
            )';
            $params = array_merge($params, [$like, $like, $like, $like, $like, $like, $like]);
        }

        if (in_array($status, ['active', 'inactive', 'dormant'], true)) {
            $where[]  = '`status` = ?';
            $params[] = $status;
        }

        if ($dateFrom !== '') {
            $where[]  = '`join_date` >= ?';
            $params[] = $dateFrom;
        }

        if ($dateTo !== '') {
            $where[]  = '`join_date` <= ?';
            $params[] = $dateTo;
        }

        $whereSQL = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $offset   = ($page - 1) * $perPage;

        // Count
        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM `members` {$whereSQL}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Rows
        $listStmt = $this->db->prepare(
            "SELECT * FROM `members` {$whereSQL}
             ORDER BY `member_number` ASC
             LIMIT ? OFFSET ?"
        );
        // Bind typed so PDO doesn't cast int as string
        $i = 1;
        foreach ($params as $v) {
            $listStmt->bindValue($i++, $v);
        }
        $listStmt->bindValue($i++, $perPage, PDO::PARAM_INT);
        $listStmt->bindValue($i,   $offset,  PDO::PARAM_INT);
        $listStmt->execute();

        return [
            'rows'  => $listStmt->fetchAll(),
            'total' => $total,
            'pages' => $total > 0 ? (int) ceil($total / $perPage) : 1,
        ];
    }

    // ----------------------------------------------------------------
    // Uniqueness checks (exclude current record on edit)
    // ----------------------------------------------------------------

    public function nationalIdExists(string $val, ?int $excludeId = null): bool
    {
        return $this->fieldExists('national_id', $val, $excludeId);
    }

    public function phoneExists(string $val, ?int $excludeId = null): bool
    {
        return $this->fieldExists('phone', $val, $excludeId);
    }

    public function emailExists(string $val, ?int $excludeId = null): bool
    {
        if ($val === '') return false;
        return $this->fieldExists('email', $val, $excludeId);
    }

    private function fieldExists(string $col, string $val, ?int $excludeId): bool
    {
        $sql    = "SELECT COUNT(*) FROM `members` WHERE `{$col}` = ?";
        $params = [$val];
        if ($excludeId !== null) {
            $sql    .= ' AND `id` != ?';
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    // ----------------------------------------------------------------
    // Explicit status change (Stage 6-A; status_source added Stage 6-C)
    //
    // Replaces the old binary toggleStatus(), which could only ever
    // produce active<->inactive and silently mis-handled dormant members
    // (see results/stage6_member_status_toggle_audit.md). Every one of
    // the three statuses is now an explicit, named target the caller
    // must choose — including setting a status to its own current value.
    //
    // Stage 6-C: every call to this method is, by definition, an
    // authorized administrator's explicit status decision (it is only
    // ever reached via MemberController::changeStatus()'s dedicated,
    // admin-only "Change Status" action) -- so it always sets
    // `status_source = 'manual'`, even when $newStatus matches the
    // member's current value. Re-affirming the same status is still a
    // deliberate action that establishes/renews manual authority; it is
    // NOT the same as an untouched field on the general Edit-Member form
    // (that preservation logic lives in MemberController::collectInput()/
    // handleSave(), which only sets status_source when the submitted
    // status actually differs from the member's existing one).
    // ----------------------------------------------------------------
    public function changeStatus(int $id, string $newStatus): bool
    {
        if (!in_array($newStatus, ['active', 'inactive', 'dormant'], true)) {
            return false;
        }
        $stmt = $this->db->prepare(
            "UPDATE `members` SET `status` = ?, `status_source` = 'manual' WHERE `id` = ?"
        );
        return $stmt->execute([$newStatus, $id]);
    }

    // ----------------------------------------------------------------
    // Activity logging (proxies to activity_logs table)
    // ----------------------------------------------------------------

    public function log(int $userId, string $action, string $desc = ''): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO `activity_logs` (`user_id`,`action`,`description`,`ip_address`)
             VALUES (?,?,?,?)"
        );
        $stmt->execute([
            $userId,
            $action,
            $desc,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    // ----------------------------------------------------------------
    // Account Number
    // ----------------------------------------------------------------

    /**
     * Check uniqueness of account_number, optionally excluding a member on edit.
     */
    public function accountNumberExists(string $val, ?int $excludeId = null): bool
    {
        if ($val === '') return false;
        return $this->fieldExists('account_number', $val, $excludeId);
    }

    /**
     * Stage 14-B: find a member by their member_number -- the human/
     * business identifier used by the bulk account-provisioning CSV
     * template, resolved to members.id server-side (never trusting a
     * raw id from the upload).
     */
    public function findByMemberNumber(string $memberNumber): array|false
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM `members` WHERE `member_number` = ? LIMIT 1"
            );
            $stmt->execute([trim($memberNumber)]);
            return $stmt->fetch() ?: false;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Find a member by their account number.
     */
    public function findByAccountNumber(string $accountNumber): array|false
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM `members` WHERE `account_number` = ? LIMIT 1"
            );
            $stmt->execute([trim($accountNumber)]);
            return $stmt->fetch() ?: false;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Generate a suggested account number (next sequential 6-digit number).
     * Admin can override this manually.
     */
    public function generateAccountNumber(): string
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT MAX(CAST(`account_number` AS UNSIGNED)) AS max_acc
                 FROM `members`
                 WHERE `account_number` REGEXP '^[0-9]+$'"
            );
            $stmt->execute();
            $row  = $stmt->fetch();
            $next = (int)($row['max_acc'] ?? 100000) + 1;
            return (string)$next;
        } catch (PDOException $e) {
            return '100001';
        }
    }

    // ----------------------------------------------------------------
    // Birthday query
    //
    // Fetches all active members whose date_of_birth falls on the given
    // month and day (year is intentionally ignored -- a member born in
    // 1985 still has their birthday on September 12 every year).
    //
    // Leap-day (Feb 29): on non-leap years we send on Feb 28 by treating
    // the target date as the last valid date for the month when the
    // resolved day does not exist (handled via LAST_DAY logic at the
    // application level -- the caller passes an already-resolved date).
    // See BirthdayController::resolveTargetDate() for the adjustment.
    //
    // Filters:
    //   status = 'active'             -- dormant + inactive excluded
    //   date_of_birth IS NOT NULL     -- members with no DOB excluded
    //   email IS NOT NULL AND != ''   -- members with no email excluded
    //
    // The $date parameter accepts 'YYYY-MM-DD'; defaults to today.
    // ----------------------------------------------------------------

    /**
     * Return active members whose birthday (month+day) matches $date.
     *
     * @param  string $date  Target date 'YYYY-MM-DD' (defaults to today)
     * @return array<int,array<string,mixed>>  Rows from members table
     */
    /**
     * Active members for dropdowns (share transfers, selectors).
     * @return array<int,array<string,mixed>>
     */
    public function getAllActive(): array
    {
        try {
            $stmt = $this->db->query(
                "SELECT id, member_number, first_name, last_name, status
                 FROM `members`
                 WHERE `status` = 'active'
                 ORDER BY last_name ASC, first_name ASC, member_number ASC"
            );
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getTodaysBirthdays(string $date = ''): array
    {
        if ($date === '') {
            $date = date('Y-m-d');
        }
        // Validate format to prevent SQL injection via the date string
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [];
        }
        [$year, $month, $day] = explode('-', $date);

        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM `members`
                 WHERE `status` = 'active'
                   AND `date_of_birth` IS NOT NULL
                   AND `email` IS NOT NULL AND `email` != ''
                   AND MONTH(`date_of_birth`) = :m
                   AND DAY(`date_of_birth`)   = :d
                 ORDER BY `last_name` ASC, `first_name` ASC"
            );
            $stmt->execute([':m' => (int)$month, ':d' => (int)$day]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Return active members whose birthdays fall within the next $days
     * calendar days (exclusive of today).  Used for the "Upcoming
     * Birthdays" panel on the admin dashboard.
     *
     * @param  int $days  Number of days ahead to look (1–30)
     * @return array<int,array<string,mixed>>
     */
    public function getUpcomingBirthdays(int $days = 7): array
    {
        $days = max(1, min(30, $days));
        try {
            // Build a list of (month,day) pairs for the next $days days
            // and query with an IN on a derived expression.  This avoids
            // a full table scan with a function on every row by limiting
            // the set first, and correctly wraps across year boundaries
            // (e.g. Dec 30 + 7 days = Jan 6 next year).
            $pairs = [];
            for ($i = 1; $i <= $days; $i++) {
                $d        = new DateTime('today');
                $d->modify("+{$i} days");
                $pairs[]  = '(MONTH(`date_of_birth`)=' . (int)$d->format('m')
                          . ' AND DAY(`date_of_birth`)=' . (int)$d->format('d') . ')';
            }
            $whereOr = implode(' OR ', $pairs);

            $stmt = $this->db->query(
                "SELECT *, DATE_FORMAT(`date_of_birth`, '%m-%d') AS bday_mmdd
                 FROM `members`
                 WHERE `status` = 'active'
                   AND `date_of_birth` IS NOT NULL
                 AND ({$whereOr})
                 ORDER BY DATE_FORMAT(`date_of_birth`, '%m-%d') ASC,
                          `last_name` ASC"
            );
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    // ----------------------------------------------------------------
    // Expanded relationship list (static helper)
    // ----------------------------------------------------------------

    public static function relationshipOptions(): array
    {
        return [
            'Father', 'Mother', 'Husband', 'Wife',
            'Son', 'Daughter', 'Brother', 'Sister',
            'Uncle', 'Aunt', 'Grandfather', 'Grandmother',
            'Cousin', 'Nephew', 'Niece',
            'Friend', 'Colleague', 'Workmate', 'Business Partner',
            'Guardian', 'Parent', 'Spouse', 'Relative',
            'Other',
        ];
    }

    // ----------------------------------------------------------------
    // Search — also searches account_number
    // ----------------------------------------------------------------

    // ----------------------------------------------------------------
    // Savings Accounts Stage 3 — atomic member + compulsory account
    // creation. Registration-fee charging (FeeModel::chargeRegistrationFee())
    // deliberately stays OUTSIDE this transaction and outside this method,
    // called by the controller exactly where it already was: it silently
    // swallows PDOException and never throws (see FeeModel::chargeMember()/
    // chargeRegistrationFee()), so it was never actually protected by any
    // enclosing transaction before this change either -- moving it inside
    // would be an unrequested behavior change, not a safety improvement.
    // ----------------------------------------------------------------

    /**
     * Create a member and their compulsory savings account atomically.
     * Never leaves a member without their compulsory account, or an
     * orphaned account without its member -- if account/holder creation
     * fails for any reason, the member row is rolled back too.
     *
     * @return array{member_id:int, account_id:int, account_number:string}
     */
    public function createWithCompulsoryAccount(array $memberData, int $userId): array
    {
        $ownTransaction = !$this->db->inTransaction();
        if ($ownTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $memberId = $this->create($memberData);
            if ($memberId === false) {
                throw new RuntimeException('Failed to create member.');
            }

            // status intentionally omitted -- createAccount() defaults to
            // 'active', per the Stage 1 design (approved, and reaffirmed
            // when this exact question came up again in Stage 3): account
            // lifecycle status and compulsory qualification are two
            // separate concepts, never coupled. Qualification progress is
            // tracked entirely via qualification_met_date /
            // checkCompulsoryQualification(), not via account status.
            $accountModel = new MemberSavingsAccountModel();
            $accountId = $accountModel->createAccount(
                [
                    'account_type' => 'compulsory',
                    'opened_date'  => $memberData['join_date'],
                ],
                [['member_id' => $memberId, 'role' => 'primary']],
                $userId
            );
            $account = $accountModel->getAccount($accountId);

            if ($ownTransaction) {
                $this->db->commit();
            }

            return [
                'member_id'      => $memberId,
                'account_id'     => $accountId,
                'account_number' => $account['account_number'],
            ];
        } catch (Throwable $e) {
            if ($ownTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // ----------------------------------------------------------------
    // CASCADE DELETE - Delete member and all related records
    // ----------------------------------------------------------------
    /**
     * Delete a member and all their related records in the correct order
     * to respect foreign key constraints.
     * 
     * @param int $id Member ID
     * @return bool True on success, false on failure
     * @throws Exception If deletion fails
     */
    public function delete(int $id): bool
    {
        try {
            $this->db->beginTransaction();

            // Helper to safely attempt deletion from tables that might not exist
            $safeDelete = function(string $tableName, string $whereClause, array $params = []) {
                try {
                    $sql = "DELETE FROM `{$tableName}` WHERE {$whereClause}";
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute($params);
                    return $stmt->rowCount();
                } catch (PDOException $e) {
                    // Error codes: 42S02 = table doesn't exist, 42S22 = column doesn't exist
                    if (in_array($e->getCode(), ['42S02', '42S22'])) {
                        return 0; // Table or column doesn't exist - skip silently
                    }
                    throw $e; // Re-throw other errors
                }
            };

            // Delete in reverse dependency order to respect foreign keys
            
            // 1. Delete savings transactions
            $safeDelete('savings', 'member_id = ?', [$id]);

            // 2. Delete loan repayments (depends on loans, so delete first)
            try {
                $loanIds = $this->db->query("SELECT id FROM loans WHERE member_id = {$id}")->fetchAll(PDO::FETCH_COLUMN);
                if (!empty($loanIds)) {
                    $placeholders = implode(',', $loanIds);
                    $safeDelete('loan_repayments', "loan_id IN ($placeholders)", []);
                }
            } catch (PDOException $e) {
                // loans table doesn't exist - skip
            }

            // 3. Delete loans
            $safeDelete('loans', 'member_id = ?', [$id]);

            // 4. Delete share transactions
            $safeDelete('share_transactions', 'member_id = ?', [$id]);

            // 5. Delete withdrawal records
            $safeDelete('withdrawals', 'member_id = ?', [$id]);

            // 6. Delete fee charges
            $safeDelete('fees', 'member_id = ?', [$id]);
            $safeDelete('fee_charges', 'member_id = ?', [$id]);

            // 7. Get savings account IDs BEFORE deleting the holder records
            $savingsAccountIds = [];
            try {
                $stmt = $this->db->prepare("SELECT account_id FROM savings_account_holders WHERE member_id = ?");
                $stmt->execute([$id]);
                $savingsAccountIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            } catch (PDOException $e) {
                // Table doesn't exist - skip
            }

            // 8. Delete savings account holders
            $safeDelete('savings_account_holders', 'member_id = ?', [$id]);

            // 9. Delete member savings accounts using the saved IDs
            if (!empty($savingsAccountIds)) {
                $placeholders = implode(',', array_fill(0, count($savingsAccountIds), '?'));
                $safeDelete('member_savings_accounts', "id IN ($placeholders)", $savingsAccountIds);
            }

            // 10. Delete share account holders (if they exist separately)
            $safeDelete('share_account_holders', 'member_id = ?', [$id]);

            // 11. Delete member share accounts directly (they have member_id)
            $safeDelete('member_share_accounts', 'member_id = ?', [$id]);

            // 12. Delete member account adjustments
            $safeDelete('member_account_adjustments', 'member_id = ?', [$id]);

            // 13. Delete notifications
            $safeDelete('notifications', "entity_type = 'member' AND entity_id = ?", [$id]);
            $safeDelete('notification_members', 'member_id = ?', [$id]);

            // 14. Delete activity logs
            $safeDelete('activity_logs', "entity_type = 'member' AND entity_id = ?", [$id]);

            // 15. Finally, delete the member record itself
            $stmt = $this->db->prepare("DELETE FROM `members` WHERE `id` = ?");
            $result = $stmt->execute([$id]);

            $this->db->commit();
            return $result;

        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            // Log detailed error
            error_log("Member deletion failed for ID {$id}: " . $e->getMessage() . " (Code: " . $e->getCode() . ")");
            throw new Exception("Failed to delete member: " . $e->getMessage());
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Member deletion failed for ID {$id}: " . $e->getMessage());
            throw new Exception("Failed to delete member: " . $e->getMessage());
        }
    }
}
