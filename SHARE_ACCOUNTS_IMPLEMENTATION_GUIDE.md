# Share Accounts Implementation Guide

## Overview

This system now supports **individual member share accounts** in the Chart of Accounts. Each member has their own GL sub-account under the main Shares (Share Capital) account.

## What Changed?

### Before:
```
All shares posted to: Account 24 (3010 - Shares)
```

### After:
```
Each member has their own account:
- Member EMP0001 → Account 3010-0001 (SHR-000001)
- Member EMP0002 → Account 3010-0002 (SHR-000002)
- Member EMP0003 → Account 3010-0003 (SHR-000003)
```

---

## Database Structure

### New Table: `member_share_accounts`

| Column | Type | Description |
|--------|------|-------------|
| id | INT | Primary key |
| member_id | INT | Links to members table |
| account_id | INT | Links to accounts table (GL account) |
| account_number | VARCHAR(20) | Unique account number (SHR-######) |
| status | ENUM | 'active', 'closed', 'dormant' |
| opened_date | DATE | Date account was opened |
| closed_date | DATE | Date account was closed (if applicable) |

### Updated Table: `share_transactions`

**New column added:**
- `share_account_id` - Links to `member_share_accounts.id`

### New GL Accounts in `accounts` Table

For each member, a new account is created:
- **Code**: `3010-XXXX` (where XXXX is the member ID padded to 4 digits)
- **Name**: `Share Capital: [MEMBER_NUMBER] - [MEMBER_NAME]`
- **Parent**: Account 24 (3010 - Shares)
- **Type**: Equity

---

## Running the Migration

### Step 1: Backup Database
```bash
# IMPORTANT: Backup your database first!
mysqldump -u root empower_live > backup_before_share_migration.sql
```

### Step 2: Run Migration Script
```bash
cd database/migrations
php run_share_accounts_migration.php
```

### Step 3: Verify Results

The script will show:
- Number of share accounts created
- Number of GL accounts created
- Number of transactions linked
- Sample accounts

---

## Code Integration

### 1. Creating Share Accounts for New Members

When a new member is registered, automatically create their share account:

```php
// In MemberController.php or wherever members are created

require_once 'app/services/MemberShareAccountService.php';

$shareAccountService = new MemberShareAccountService();

// After member is created
$memberId = 123; // The new member's ID
$createdBy = $_SESSION['user_id']; // Current user

try {
    $shareAccount = $shareAccountService->createForMember($memberId, $createdBy);
    
    echo "Share account created: {$shareAccount['account_number']}";
    echo "GL Account: {$shareAccount['gl_account_code']}";
    
} catch (Exception $e) {
    // Handle error - maybe member already has account
    error_log("Failed to create share account: " . $e->getMessage());
}
```

### 2. Getting Member's Share GL Account for Journal Posting

When posting shares to the journal, use the member's specific account:

```php
// OLD WAY (before this update):
$shareAccountId = 24; // Everyone posts to 3010

// NEW WAY (member-specific account):
$shareAccountService = new MemberShareAccountService();
$shareGLAccountId = $shareAccountService->getGLAccountId($memberId);

if (!$shareGLAccountId) {
    // Member doesn't have share account, create it
    $shareAccount = $shareAccountService->createForMember($memberId, $userId);
    $shareGLAccountId = $shareAccount['account_id'];
}

// Now post to member-specific account
$journalEntry = [
    'debit_account' => 17, // Compulsory Savings
    'credit_account' => $shareGLAccountId, // Member's specific share account
    'amount' => 100000,
    // ... other fields
];
```

### 3. Example: Updating Share Transaction Posting

Find where shares are currently posted (likely in WithdrawalModel, ShareModel, or similar):

```php
// BEFORE:
public function postShareRetention($memberId, $amount) {
    // ... code ...
    
    $journalEntry = [
        ['account_id' => 17, 'debit' => $amount, 'credit' => 0],
        ['account_id' => 24, 'credit' => $amount, 'debit' => 0] // OLD: All to 3010
    ];
    
    // ... post journal entry ...
}

// AFTER:
public function postShareRetention($memberId, $amount) {
    // ... code ...
    
    // Get member's specific share GL account
    $shareAccountService = new MemberShareAccountService();
    $memberShareAccountId = $shareAccountService->getGLAccountId($memberId);
    
    if (!$memberShareAccountId) {
        throw new RuntimeException("Member share account not found");
    }
    
    $journalEntry = [
        ['account_id' => 17, 'debit' => $amount, 'credit' => 0],
        ['account_id' => $memberShareAccountId, 'credit' => $amount, 'debit' => 0] // NEW: Member-specific
    ];
    
    // ... post journal entry ...
}
```

### 4. Creating Share Transaction with Account Link

When creating records in `share_transactions`:

```php
// Get the member's share account ID (not GL account, but member_share_accounts.id)
$shareAccountService = new MemberShareAccountService();
$shareAccount = $shareAccountService->getByMemberId($memberId);

if (!$shareAccount) {
    throw new RuntimeException("Member does not have a share account");
}

// Insert into share_transactions
$stmt = $pdo->prepare("
    INSERT INTO share_transactions (
        member_id,
        share_account_id,  -- NEW: Link to member_share_accounts
        transaction_type,
        transaction_date,
        quantity,
        share_value,
        amount,
        journal_entry_id,
        processed_by
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->execute([
    $memberId,
    $shareAccount['id'], // member_share_accounts.id
    'retained_withdrawal',
    date('Y-m-d'),
    $quantity,
    $shareValue,
    $amount,
    $journalEntryId,
    $userId
]);
```

---

## Reports & Views

### Chart of Accounts Display

The Chart of Accounts should now show:

```
3010 - Shares (Share Capital)              [PARENT]
  ├── 3010-0001 - Share Capital: EMP0001 - John Doe
  ├── 3010-0002 - Share Capital: EMP0002 - Jane Smith
  ├── 3010-0003 - Share Capital: EMP0003 - ABC Company
  └── ...
```

### Trial Balance

**Option 1: Show All Individual Accounts**
```
3010-0001  Share Capital: EMP0001        1,020,000.00
3010-0002  Share Capital: EMP0002          276,000.00
3010-0003  Share Capital: EMP0003        1,187,700.00
-------------------------------------------
Total Share Capital                       2,483,700.00
```

**Option 2: Show Rolled Up with Drill-Down**
```
3010       Shares (Share Capital)         2,483,700.00  [+ Expand]
```

### Member Profile/Statement

Display the member's share account information:

```php
$shareAccountService = new MemberShareAccountService();
$shareAccount = $shareAccountService->getAccountDetails($memberId);

if ($shareAccount) {
    echo "Share Account Number: {$shareAccount['account_number']}\n";
    echo "GL Account: {$shareAccount['gl_account_code']}\n";
    echo "Current Balance: Shs " . number_format($shareAccount['balance'], 2) . "\n";
    echo "Total Shares: {$shareAccount['quantity']}\n";
    echo "Status: {$shareAccount['status']}\n";
}
```

---

## API Reference

### MemberShareAccountService Methods

#### createForMember($memberId, $createdBy, $openedDate = null)
Creates a share account for a member (creates both GL account and member_share_accounts entry)

**Returns:** Array with account details including `account_id`, `account_number`, `gl_account_code`

#### getByMemberId($memberId)
Gets share account details for a member

**Returns:** Array or null

#### getGLAccountId($memberId)
Gets the GL account ID (accounts.id) for journal posting

**Returns:** Integer or null

#### getBalance($memberId)
Gets current share balance for a member

**Returns:** Float

#### getAccountDetails($memberId)
Gets complete account details including balance and transaction count

**Returns:** Array or null

#### updateStatus($memberId, $status, $closedBy = null, $closedReason = null)
Updates share account status (also updates linked GL account)

**Parameters:**
- `$status`: 'active', 'closed', or 'dormant'
- `$closedBy`: User ID if closing
- `$closedReason`: Reason text if closing

#### memberHasAccount($memberId)
Checks if member has a share account

**Returns:** Boolean

#### createForAllMembers($createdBy)
Bulk creates share accounts for all members who don't have one (migration helper)

**Returns:** Array with statistics

---

## Common Tasks

### Task 1: Check if Member Has Share Account

```php
$shareAccountService = new MemberShareAccountService();

if ($shareAccountService->memberHasAccount($memberId)) {
    echo "Member has share account";
} else {
    echo "No share account - create one";
}
```

### Task 2: Get Share Account for Display

```php
$shareAccount = $shareAccountService->getAccountDetails($memberId);

if ($shareAccount) {
    echo "Account: {$shareAccount['account_number']}";
    echo "Balance: Shs " . number_format($shareAccount['balance'], 2);
    echo "GL Code: {$shareAccount['gl_account_code']}";
}
```

### Task 3: Post Share Transaction

```php
// 1. Get member's GL account for posting
$glAccountId = $shareAccountService->getGLAccountId($memberId);

// 2. Create journal entry with member-specific account
$journalEntry = [
    ['account_id' => 17, 'debit' => 100000, 'credit' => 0],
    ['account_id' => $glAccountId, 'debit' => 0, 'credit' => 100000]
];

// 3. Post to journal (your existing journal posting code)
$journalEntryId = $journalService->post($journalEntry);

// 4. Record in share_transactions
$shareAccount = $shareAccountService->getByMemberId($memberId);

$stmt = $pdo->prepare("
    INSERT INTO share_transactions 
    (member_id, share_account_id, transaction_type, amount, journal_entry_id, ...) 
    VALUES (?, ?, ?, ?, ?, ...)
");
$stmt->execute([
    $memberId,
    $shareAccount['id'],
    'retained_withdrawal',
    100000,
    $journalEntryId,
    // ... other fields
]);
```

### Task 4: Close Member's Share Account

```php
$shareAccountService->updateStatus(
    $memberId,
    'closed',
    $_SESSION['user_id'],
    'Member resigned from SACCO'
);
```

---

## Testing Checklist

After implementing, test these scenarios:

- [ ] New member registration auto-creates share account
- [ ] Share account appears in Chart of Accounts
- [ ] Share transaction posts to correct member-specific account
- [ ] Member profile shows their share account number
- [ ] Trial Balance shows individual or rolled-up share accounts
- [ ] Share account status changes when member status changes
- [ ] Can query share balance by member
- [ ] Journal entries reference correct GL account
- [ ] Reports show proper ownership breakdown

---

## Troubleshooting

### "Member already has a share account"
This is normal. The system prevents duplicate accounts. Use `getByMemberId()` to retrieve existing account.

### "Share account not found"
Member doesn't have a share account yet. Call `createForMember()` to create one.

### "Foreign key constraint fails"
Make sure the migration ran successfully. Check that `member_share_accounts` table exists and has proper foreign keys.

### GL Account not showing in Chart of Accounts
Check that:
1. Account was created with `parent_id = 24`
2. Account is active (`is_active = 1`)
3. Account code follows pattern `3010-XXXX`

---

## Future Enhancements

Consider adding:

1. **Share Transfer Between Members**
   - Transfer shares from one member to another
   - Post: Debit Member A's 3010-XXXX, Credit Member B's 3010-YYYY

2. **Share Redemption**
   - Member cashes out shares
   - Post: Debit 3010-XXXX, Credit Cash

3. **Dividend Distribution**
   - Automatically post dividends to member share accounts
   - Calculate based on share ownership percentage

4. **Share Certificates**
   - Generate PDF certificates showing account number and share count

5. **Share Capital Reports**
   - Ownership percentage report
   - Top shareholders report
   - Share movement report

---

## Support

If you encounter issues:

1. Check the migration output for errors
2. Verify database structure matches expected schema
3. Test with a single member first
4. Check application logs for errors

For questions, refer to:
- `SHARES_LEDGER_INTEGRATION_PROPOSAL.md` - Original design document
- `MemberShareAccountService.php` - Service layer code
- `MemberShareAccountModel.php` - Data access code

---

## Summary

✅ Each member now has their own share sub-account in the GL  
✅ Shares show up properly in Chart of Accounts  
✅ Reports can break down ownership by member  
✅ Audit trail is clear and transparent  
✅ System follows proper accounting standards  

The share capital tracking system is now fully integrated with the accounting ledger!
