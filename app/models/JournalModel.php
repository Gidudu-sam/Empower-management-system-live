<?php
/**
 * JournalModel
 * Data access for journal entries viewing and reporting
 */

require_once CORE_PATH . '/Model.php';

class JournalModel extends Model
{
    protected string $table = 'journal_entries';
    protected string $primaryKey = 'id';

    /**
     * Get journal entries with filters and pagination
     */
    public function getJournalEntries(array $filters): array
    {
        $where = ['1=1'];
        $params = [];

        // Date range filter
        if (!empty($filters['date_from'])) {
            $where[] = 'je.entry_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'je.entry_date <= ?';
            $params[] = $filters['date_to'];
        }

        // Module filter
        if (!empty($filters['module'])) {
            $where[] = 'je.source_module = ?';
            $params[] = $filters['module'];
        }

        // Account filter
        if (!empty($filters['account_id'])) {
            $where[] = 'EXISTS (SELECT 1 FROM journal_lines jl WHERE jl.journal_entry_id = je.id AND jl.account_id = ?)';
            $params[] = $filters['account_id'];
        }

        // Search filter
        if (!empty($filters['search'])) {
            $where[] = '(je.entry_number LIKE ? OR je.description LIKE ?)';
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
        }

        $whereClause = implode(' AND ', $where);

        // Count total
        $countStmt = $this->db->prepare("
            SELECT COUNT(*) as total
            FROM journal_entries je
            WHERE $whereClause
        ");
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        // Calculate pagination
        $page = max(1, $filters['page']);
        $perPage = $filters['per_page'];
        $totalPages = ceil($total / $perPage);
        $offset = ($page - 1) * $perPage;

        // Get entries
        $stmt = $this->db->prepare("
            SELECT 
                je.*,
                (SELECT SUM(debit) FROM journal_lines WHERE journal_entry_id = je.id) as total_debits,
                (SELECT SUM(credit) FROM journal_lines WHERE journal_entry_id = je.id) as total_credits,
                (SELECT SUM(debit) FROM journal_lines WHERE journal_entry_id = je.id) as total_amount
            FROM journal_entries je
            WHERE $whereClause
            ORDER BY je.entry_date DESC, je.id DESC
            LIMIT $perPage OFFSET $offset
        ");
        $stmt->execute($params);
        $entries = $stmt->fetchAll();

        return [
            'entries' => $entries,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_prev' => $page > 1,
                'has_next' => $page < $totalPages,
            ]
        ];
    }

    /**
     * Get single journal entry
     */
    public function getEntry(int $entryId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT je.*
            FROM journal_entries je
            WHERE je.id = ?
        ");
        $stmt->execute([$entryId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Get journal entry lines
     */
    public function getEntryLines(int $entryId): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                jl.*,
                a.id as account_id,
                a.name as account_name,
                a.code as account_code
            FROM journal_lines jl
            JOIN accounts a ON a.id = jl.account_id
            WHERE jl.journal_entry_id = ?
            ORDER BY jl.id
        ");
        $stmt->execute([$entryId]);
        $lines = $stmt->fetchAll();
        
        // Add account_number for each line
        foreach ($lines as &$line) {
            $line['account_number'] = $line['account_code'] ?? $line['account_id']; // Use code or ID as account number
        }
        
        return $lines;
    }

    /**
     * Get account details
     */
    public function getAccount(int $accountId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT id, name as account_name, code as account_code
            FROM accounts 
            WHERE id = ?
        ");
        $stmt->execute([$accountId]);
        $result = $stmt->fetch();
        
        if ($result) {
            $result['account_number'] = $result['account_code'] ?? $result['id']; // Use code or ID as account number
        }
        
        return $result ?: null;
    }

    /**
     * Get account transactions
     */
    public function getAccountTransactions(int $accountId, array $filters): array
    {
        $where = ['jl.account_id = ?'];
        $params = [$accountId];

        if (!empty($filters['date_from'])) {
            $where[] = 'je.entry_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'je.entry_date <= ?';
            $params[] = $filters['date_to'];
        }

        $whereClause = implode(' AND ', $where);

        $stmt = $this->db->prepare("
            SELECT 
                je.entry_date,
                je.entry_number,
                je.description,
                je.source_module,
                je.source_reference_type,
                je.source_reference_id,
                jl.debit,
                jl.credit,
                jl.description as line_description,
                je.id as entry_id
            FROM journal_lines jl
            JOIN journal_entries je ON je.id = jl.journal_entry_id
            WHERE $whereClause
            ORDER BY je.entry_date ASC, je.id ASC, jl.id ASC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get account balance before a specific date
     */
    public function getAccountBalanceBeforeDate(int $accountId, string $date): float
    {
        $stmt = $this->db->prepare("
            SELECT 
                COALESCE(SUM(jl.credit), 0) - COALESCE(SUM(jl.debit), 0) as balance
            FROM journal_lines jl
            JOIN journal_entries je ON je.id = jl.journal_entry_id
            WHERE jl.account_id = ? AND je.entry_date < ?
        ");
        $stmt->execute([$accountId, $date]);
        return (float)$stmt->fetchColumn();
    }

    /**
     * Get all modules for filter dropdown
     */
    public function getModules(): array
    {
        $stmt = $this->db->query("
            SELECT DISTINCT source_module
            FROM journal_entries
            WHERE source_module IS NOT NULL AND source_module != ''
            ORDER BY source_module
        ");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Get all accounts for filter dropdown
     */
    public function getAccounts(): array
    {
        try {
            // Query accounts table - use 'name' column
            $stmt = $this->db->query("SELECT id, code, name FROM accounts ORDER BY code");
        } catch (Exception $e) {
            return [];
        }
        
        $accounts = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $accounts[] = [
                'id' => $row['id'],
                'account_number' => $row['code'] ?? $row['id'],
                'account_name' => $row['name']
            ];
        }
        return $accounts;
    }

    /**
     * Quick search for autocomplete
     */
    public function quickSearch(string $query): array
    {
        $search = '%' . $query . '%';
        
        $stmt = $this->db->prepare("
            SELECT 
                je.id,
                je.entry_number,
                je.entry_date,
                je.description,
                je.source_module
            FROM journal_entries je
            WHERE je.entry_number LIKE ? OR je.description LIKE ?
            ORDER BY je.entry_date DESC
            LIMIT 10
        ");
        $stmt->execute([$search, $search]);
        return $stmt->fetchAll();
    }

    /**
     * Get summary statistics
     */
    public function getSummaryStats(array $filters): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['date_from'])) {
            $where[] = 'je.entry_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'je.entry_date <= ?';
            $params[] = $filters['date_to'];
        }

        $whereClause = implode(' AND ', $where);

        $stmt = $this->db->prepare("
            SELECT 
                COUNT(DISTINCT je.id) as total_entries,
                SUM(jl.debit) as total_debits,
                SUM(jl.credit) as total_credits,
                COUNT(DISTINCT jl.account_id) as accounts_affected
            FROM journal_entries je
            JOIN journal_lines jl ON jl.journal_entry_id = je.id
            WHERE $whereClause
        ");
        $stmt->execute($params);
        return $stmt->fetch() ?: [];
    }

    /**
     * Check if entry can be reversed
     */
    public function canReverse(int $entryId): array
    {
        $entry = $this->getEntry($entryId);
        
        if (!$entry) {
            return ['can_reverse' => false, 'reason' => 'Entry not found'];
        }

        // Check if already reversed
        if (!empty($entry['is_reversed'])) {
            return ['can_reverse' => false, 'reason' => 'Entry already reversed'];
        }

        // Check if this IS a reversal (can't reverse a reversal)
        if (!empty($entry['reverses_entry_id'])) {
            return ['can_reverse' => false, 'reason' => 'Cannot reverse a reversal entry'];
        }

        return ['can_reverse' => true, 'reason' => ''];
    }

    /**
     * Reverse a journal entry
     */
    public function reverseEntry(int $entryId, int $userId, string $reason): array
    {
        // Start transaction
        $ownTransaction = !$this->db->inTransaction();
        if ($ownTransaction) {
            $this->db->beginTransaction();
        }

        try {
            // Validate
            $canReverse = $this->canReverse($entryId);
            if (!$canReverse['can_reverse']) {
                throw new Exception($canReverse['reason']);
            }

            // Get original entry
            $original = $this->getEntry($entryId);
            $originalLines = $this->getEntryLines($entryId);

            if (empty($original) || empty($originalLines)) {
                throw new Exception('Original entry or lines not found');
            }

            // Set reversal date to today
            $today = date('Y-m-d');
            
            // Try to get accounting period if tables exist
            $financialYearId = null;
            $accountingPeriodId = null;
            
            try {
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
                
                if ($period) {
                    $financialYearId = $period['financial_year_id'] ?? null;
                    $accountingPeriodId = $period['period_id'] ?? null;
                }
            } catch (Exception $e) {
                // Tables don't exist, use NULL values
                $financialYearId = null;
                $accountingPeriodId = null;
            }

            // Create reversal entry
            $reversalDescription = 'Reversal of ' . $original['entry_number'] . ' — ' . $reason;
            
            $insertEntry = $this->db->prepare("
                INSERT INTO journal_entries (
                    entry_date,
                    description,
                    source_module,
                    source_reference_type,
                    source_reference_id,
                    financial_year_id,
                    accounting_period_id,
                    created_by,
                    reverses_entry_id
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $insertEntry->execute([
                $today,
                $reversalDescription,
                'reversal',
                'journal_entry',
                $entryId,
                $financialYearId,
                $accountingPeriodId,
                $userId,
                $entryId
            ]);

            $reversalEntryId = $this->db->lastInsertId();

            // Get the entry number that was auto-generated
            $entryNumStmt = $this->db->prepare("SELECT entry_number FROM journal_entries WHERE id = ?");
            $entryNumStmt->execute([$reversalEntryId]);
            $reversalEntryNumber = $entryNumStmt->fetchColumn();

            // Create reversed lines (swap debits and credits)
            $insertLine = $this->db->prepare("
                INSERT INTO journal_lines (
                    journal_entry_id,
                    account_id,
                    debit,
                    credit,
                    description
                ) VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($originalLines as $line) {
                // Swap debit and credit
                $insertLine->execute([
                    $reversalEntryId,
                    $line['account_id'],
                    $line['credit'], // Original credit becomes debit
                    $line['debit'],  // Original debit becomes credit
                    'Reversal: ' . ($line['description'] ?? '')
                ]);
            }

            // Mark original as reversed
            $updateOriginal = $this->db->prepare("
                UPDATE journal_entries
                SET is_reversed = 1,
                    reversed_by = ?,
                    reversed_at = NOW(),
                    reversal_reason = ?,
                    reversed_by_entry_id = ?
                WHERE id = ?
            ");
            $updateOriginal->execute([$userId, $reason, $reversalEntryId, $entryId]);

            if ($ownTransaction) {
                $this->db->commit();
            }

            return [
                'success' => true,
                'reversal_entry_id' => $reversalEntryId,
                'reversal_entry_number' => $reversalEntryNumber,
                'original_entry_number' => $original['entry_number']
            ];

        } catch (Exception $e) {
            if ($ownTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
