<?php

/**
 * MemberShareAccountService
 * 
 * Service layer for managing member share accounts and their integration
 * with the GL Chart of Accounts
 */
class MemberShareAccountService
{
    private MemberShareAccountModel $shareAccountModel;
    private PDO $pdo;

    public function __construct()
    {
        $this->shareAccountModel = new MemberShareAccountModel();
        $db = Database::getInstance();
        $this->pdo = $db->getConnection();
    }

    /**
     * Create share account for a new member
     * This should be called automatically when a member is registered
     * 
     * @param int $memberId The member ID
     * @param int $createdBy User ID creating the account
     * @param string|null $openedDate Date to use as opened date (default: today)
     * @return array The created share account
     * @throws RuntimeException if creation fails
     */
    public function createForMember(int $memberId, int $createdBy, ?string $openedDate = null): array
    {
        // Check if member already has a share account
        $existing = $this->shareAccountModel->findByMemberId($memberId);
        if ($existing) {
            return $existing; // Already exists, return it
        }

        // Get member status to set account status
        $stmt = $this->pdo->prepare("SELECT status, join_date FROM members WHERE id = ?");
        $stmt->execute([$memberId]);
        $member = $stmt->fetch();
        
        if (!$member) {
            throw new RuntimeException("Member not found: $memberId");
        }

        $data = [
            'member_id' => $memberId,
            'opened_date' => $openedDate ?? $member['join_date'] ?? date('Y-m-d'),
            'created_by' => $createdBy,
            'status' => $member['status'] ?? 'active'
        ];

        $accountId = $this->shareAccountModel->create($data);
        
        // Return the created account
        $account = $this->shareAccountModel->findById($accountId);
        
        if (!$account) {
            throw new RuntimeException("Failed to retrieve created share account");
        }

        return $account;
    }

    /**
     * Get share account for a member (with GL account details)
     * 
     * @param int $memberId
     * @return array|null
     */
    public function getByMemberId(int $memberId): ?array
    {
        return $this->shareAccountModel->findByMemberId($memberId);
    }

    /**
     * Get share account by account number
     * 
     * @param string $accountNumber e.g., SHR-000001
     * @return array|null
     */
    public function getByAccountNumber(string $accountNumber): ?array
    {
        return $this->shareAccountModel->findByAccountNumber($accountNumber);
    }

    /**
     * Get the GL account ID for a member's shares
     * This is used when posting journal entries
     * 
     * @param int $memberId
     * @return int|null The accounts.id for this member's share GL account
     */
    public function getGLAccountId(int $memberId): ?int
    {
        $account = $this->shareAccountModel->findByMemberId($memberId);
        return $account ? (int)$account['account_id'] : null;
    }

    /**
     * Get share balance for a member
     * 
     * @param int $memberId
     * @return float
     */
    public function getBalance(int $memberId): float
    {
        return $this->shareAccountModel->getBalanceByMemberId($memberId);
    }

    /**
     * Get share account details with balance and transaction count
     * 
     * @param int $memberId
     * @return array|null
     */
    public function getAccountDetails(int $memberId): ?array
    {
        $account = $this->shareAccountModel->findByMemberId($memberId);
        
        if (!$account) {
            return null;
        }

        // Add balance and transaction count
        $account['balance'] = $this->shareAccountModel->getBalance((int)$account['id']);
        $account['transaction_count'] = $this->shareAccountModel->getTransactionCount((int)$account['id']);
        
        return $account;
    }

    /**
     * Update share account status
     * Also updates the linked GL account status
     * 
     * @param int $memberId
     * @param string $status 'active', 'closed', 'dormant'
     * @param int|null $closedBy User ID if closing
     * @param string|null $closedReason Reason for closing
     * @return bool
     */
    public function updateStatus(int $memberId, string $status, ?int $closedBy = null, ?string $closedReason = null): bool
    {
        $account = $this->shareAccountModel->findByMemberId($memberId);
        
        if (!$account) {
            throw new RuntimeException("Share account not found for member: $memberId");
        }

        $this->pdo->beginTransaction();
        
        try {
            $closedDate = $status === 'closed' ? date('Y-m-d') : null;
            
            // Update member_share_accounts
            $stmt = $this->pdo->prepare("
                UPDATE member_share_accounts 
                SET status = ?,
                    closed_date = ?,
                    closed_by = ?,
                    closed_reason = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $status,
                $closedDate,
                $closedBy,
                $closedReason,
                $account['id']
            ]);
            
            // Update linked GL account status
            $isActive = $status === 'active' ? 1 : 0;
            $stmt = $this->pdo->prepare("
                UPDATE accounts 
                SET is_active = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$isActive, $account['account_id']]);
            
            $this->pdo->commit();
            return true;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw new RuntimeException("Failed to update share account status: " . $e->getMessage());
        }
    }

    /**
     * Check if member has a share account
     * 
     * @param int $memberId
     * @return bool
     */
    public function memberHasAccount(int $memberId): bool
    {
        return $this->shareAccountModel->memberHasAccount($memberId);
    }

    /**
     * Get all share accounts with pagination
     * 
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getAll(int $limit = 50, int $offset = 0): array
    {
        return $this->shareAccountModel->getAllWithBalances($limit, $offset);
    }

    /**
     * Get total count of share accounts
     * 
     * @return int
     */
    public function getTotalCount(): int
    {
        return $this->shareAccountModel->getTotalCount();
    }

    /**
     * Create share accounts for all existing members who don't have one
     * This is used during migration/setup
     * 
     * @param int $createdBy User ID performing the bulk creation
     * @return array Statistics about the creation process
     */
    public function createForAllMembers(int $createdBy): array
    {
        $stmt = $this->pdo->query("
            SELECT m.id, m.join_date, m.status
            FROM members m
            LEFT JOIN member_share_accounts msa ON msa.member_id = m.id
            WHERE msa.id IS NULL
            ORDER BY m.id
        ");
        
        $members = $stmt->fetchAll();
        $created = 0;
        $failed = 0;
        $errors = [];
        
        foreach ($members as $member) {
            try {
                $this->createForMember(
                    (int)$member['id'],
                    $createdBy,
                    $member['join_date']
                );
                $created++;
            } catch (Exception $e) {
                $failed++;
                $errors[] = "Member {$member['id']}: {$e->getMessage()}";
            }
        }
        
        return [
            'total_members' => count($members),
            'created' => $created,
            'failed' => $failed,
            'errors' => $errors
        ];
    }
}
