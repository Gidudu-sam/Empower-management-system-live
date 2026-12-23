# Share Accounts System Architecture

## System Overview

```
┌─────────────────────────────────────────────────────────────────────────┐
│                        MEMBER SHARE ACCOUNTS SYSTEM                      │
└─────────────────────────────────────────────────────────────────────────┘

┌──────────────┐         ┌──────────────────┐         ┌─────────────────┐
│   MEMBERS    │────────▶│ MEMBER_SHARE_    │────────▶│   ACCOUNTS      │
│   TABLE      │         │ ACCOUNTS TABLE   │         │   (GL) TABLE    │
└──────────────┘         └──────────────────┘         └─────────────────┘
      │                           │                            │
      │ member_id                 │ account_id                 │
      │                           │                            │
      ▼                           ▼                            ▼
┌──────────────┐         ┌──────────────────┐         ┌─────────────────┐
│ EMP0001      │         │ SHR-000001       │         │ 3010-0001       │
│ John Doe     │         │ Member: 1        │         │ Share Capital:  │
│ Active       │         │ GL: 100          │         │ EMP0001         │
└──────────────┘         │ Status: Active   │         │ Type: Equity    │
                         └──────────────────┘         │ Parent: 3010    │
                                 │                    └─────────────────┘
                                 │
                                 ▼
                         ┌──────────────────┐
                         │ SHARE_           │
                         │ TRANSACTIONS     │
                         │ TABLE            │
                         └──────────────────┘
                         │ Txn 1: +51 shares│
                         │ Txn 2: +10 shares│
                         │ Balance: 61      │
                         └──────────────────┘
```

---

## Database Relationships

```
members (1) ───< (1) member_share_accounts (1) >─── (1) accounts
                              │
                              │
                              < (many) share_transactions
```

### Primary Keys & Foreign Keys

```sql
member_share_accounts
├─ id (PK)
├─ member_id (FK → members.id)         [UNIQUE]
├─ account_id (FK → accounts.id)        [UNIQUE]
├─ account_number (UNIQUE)
└─ status

share_transactions
├─ id (PK)
├─ member_id (FK → members.id)
├─ share_account_id (FK → member_share_accounts.id)
├─ journal_entry_id (FK → journal_entries.id)
└─ ...
```

---

## Data Flow: Creating a Share Account

```
┌────────────────────────────────────────────────────────────────────────┐
│ 1. NEW MEMBER REGISTERED                                               │
└────────────────────────────────────────────────────────────────────────┘
                              │
                              ▼
        ┌────────────────────────────────────────┐
        │  MemberShareAccountService             │
        │  → createForMember($memberId, $userId) │
        └────────────────────────────────────────┘
                              │
                              ▼
        ┌────────────────────────────────────────┐
        │  BEGIN TRANSACTION                     │
        └────────────────────────────────────────┘
                              │
            ┌─────────────────┴─────────────────┐
            ▼                                   ▼
  ┌─────────────────────┐           ┌─────────────────────┐
  │ 2. CREATE GL        │           │ 3. GENERATE         │
  │    ACCOUNT          │           │    ACCOUNT NUMBER   │
  │                     │           │                     │
  │ Code: 3010-0123     │           │ SHR-000123          │
  │ Name: Share Capital:│           │ (using sequence)    │
  │       EMP0123       │           └─────────────────────┘
  │ Parent: 3010        │                     │
  │ Type: Equity        │                     │
  └─────────────────────┘                     │
            │                                 │
            └─────────────────┬───────────────┘
                              ▼
        ┌────────────────────────────────────────┐
        │ 4. INSERT INTO member_share_accounts   │
        │                                        │
        │ member_id = 123                        │
        │ account_id = [new GL account id]       │
        │ account_number = SHR-000123            │
        │ status = active                        │
        └────────────────────────────────────────┘
                              │
                              ▼
        ┌────────────────────────────────────────┐
        │  COMMIT TRANSACTION                    │
        └────────────────────────────────────────┘
                              │
                              ▼
        ┌────────────────────────────────────────┐
        │  RETURN SHARE ACCOUNT DETAILS          │
        └────────────────────────────────────────┘
```

---

## Data Flow: Posting Share Transaction

```
┌────────────────────────────────────────────────────────────────────────┐
│ SHARE TRANSACTION (e.g., Retained Withdrawal)                          │
└────────────────────────────────────────────────────────────────────────┘
                              │
                              ▼
        ┌────────────────────────────────────────┐
        │ 1. GET MEMBER'S GL ACCOUNT             │
        │    shareService.getGLAccountId(123)    │
        │    Returns: 456 (accounts.id)          │
        └────────────────────────────────────────┘
                              │
                              ▼
        ┌────────────────────────────────────────┐
        │ 2. CREATE JOURNAL ENTRY                │
        │                                        │
        │ Debit:  Account 17 (Savings)   100,000 │
        │ Credit: Account 456 (Member's          │
        │         Share 3010-0123)       100,000 │
        └────────────────────────────────────────┘
                              │
                              ▼
        ┌────────────────────────────────────────┐
        │ 3. POST TO GENERAL LEDGER              │
        │    journal_entries.id = 789            │
        └────────────────────────────────────────┘
                              │
                              ▼
        ┌────────────────────────────────────────┐
        │ 4. RECORD IN share_transactions        │
        │                                        │
        │ member_id = 123                        │
        │ share_account_id = [from lookup]       │
        │ amount = 100,000                       │
        │ quantity = 5.0000                      │
        │ journal_entry_id = 789                 │
        └────────────────────────────────────────┘
                              │
                              ▼
        ┌────────────────────────────────────────┐
        │ RESULT: Transaction Posted to          │
        │         Member's Specific GL Account   │
        └────────────────────────────────────────┘
```

---

## Chart of Accounts Structure

```
accounts
│
├── 1000 - ASSETS
│   ├── 1010 - Land
│   ├── 1110 - Cash at Hand
│   └── ...
│
├── 2000 - LIABILITIES
│   ├── 2020 - Compulsory Savings
│   │   ├── 2020-0001 - CS: EMP0001 (if using sub-accounts)
│   │   └── ...
│   └── ...
│
├── 3000 - EQUITY
│   ├── 3010 - Shares (Share Capital) ◄── PARENT ACCOUNT
│   │   ├── 3010-0001 - Share Capital: EMP0001 - John Doe
│   │   ├── 3010-0002 - Share Capital: EMP0002 - Jane Smith
│   │   ├── 3010-0003 - Share Capital: EMP0003 - ABC Company
│   │   ├── 3010-0004 - Share Capital: EMP0004 - XYZ Ltd
│   │   └── ... (one per member)
│   │
│   ├── 3020 - Retained Earnings
│   └── ...
│
├── 4000 - INCOME
└── 5000 - EXPENSES
```

---

## Service Layer Architecture

```
┌───────────────────────────────────────────────────────────────────────┐
│                        APPLICATION LAYER                              │
├───────────────────────────────────────────────────────────────────────┤
│  Controllers (MemberController, ShareController, etc.)                │
└───────────────────────────────────────────────────────────────────────┘
                                │
                                ▼
┌───────────────────────────────────────────────────────────────────────┐
│                        SERVICE LAYER                                  │
├───────────────────────────────────────────────────────────────────────┤
│  ┌─────────────────────────────────────────────────────────────────┐ │
│  │  MemberShareAccountService                                      │ │
│  │  ───────────────────────────────────────────────────────────    │ │
│  │  + createForMember($memberId, $createdBy)                       │ │
│  │  + getByMemberId($memberId)                                     │ │
│  │  + getGLAccountId($memberId)         ◄── Used for journal posts│ │
│  │  + getBalance($memberId)                                        │ │
│  │  + updateStatus($memberId, $status)                             │ │
│  │  + memberHasAccount($memberId)                                  │ │
│  │  + createForAllMembers($createdBy)   ◄── Migration helper      │ │
│  └─────────────────────────────────────────────────────────────────┘ │
└───────────────────────────────────────────────────────────────────────┘
                                │
                                ▼
┌───────────────────────────────────────────────────────────────────────┐
│                        MODEL LAYER                                    │
├───────────────────────────────────────────────────────────────────────┤
│  ┌─────────────────────────────────────────────────────────────────┐ │
│  │  MemberShareAccountModel                                        │ │
│  │  ───────────────────────────────────────────────────────────    │ │
│  │  + findById($id)                                                │ │
│  │  + findByMemberId($memberId)                                    │ │
│  │  + findByAccountNumber($accountNumber)                          │ │
│  │  + create($data)                     ◄── Creates GL + msa row  │ │
│  │  + getBalance($shareAccountId)                                  │ │
│  │  + getTransactions($shareAccountId)                             │ │
│  │  + updateStatus($id, $status)                                   │ │
│  └─────────────────────────────────────────────────────────────────┘ │
└───────────────────────────────────────────────────────────────────────┘
                                │
                                ▼
┌───────────────────────────────────────────────────────────────────────┐
│                        DATABASE LAYER                                 │
├───────────────────────────────────────────────────────────────────────┤
│  • members                                                            │
│  • member_share_accounts                                              │
│  • accounts (Chart of Accounts)                                       │
│  • share_transactions                                                 │
│  • journal_entries                                                    │
└───────────────────────────────────────────────────────────────────────┘
```

---

## Journal Entry Flow

### Example: Member Retains 100,000 as Shares

```
Step 1: Lookup
══════════════════════════════════════════════════════════════
Member: EMP0001 (ID: 1)
Share Account: SHR-000001
GL Account: 3010-0001 (ID: 100)


Step 2: Create Journal Entry
══════════════════════════════════════════════════════════════
Entry Number: JE00123
Entry Date: 2026-10-15

Lines:
┌─────────────┬──────────┬─────────┬────────────────────────┐
│ Account     │ Debit    │ Credit  │ Description            │
├─────────────┼──────────┼─────────┼────────────────────────┤
│ 2020        │ 100,000  │    0    │ Compulsory Savings     │
│ Compulsory  │          │         │ (withdrawn 50%)        │
│ Savings     │          │         │                        │
├─────────────┼──────────┼─────────┼────────────────────────┤
│ 3010-0001   │    0     │ 100,000 │ Share Capital          │
│ Share       │          │         │ EMP0001 - John Doe     │
│ Capital     │          │         │ (retained 50%)         │
└─────────────┴──────────┴─────────┴────────────────────────┘
Total:         100,000     100,000   ✓ Balanced


Step 3: Post to General Ledger
══════════════════════════════════════════════════════════════
Account 2020 (Compulsory Savings):
  Balance Before:  500,000
  Debit:           100,000
  Balance After:   400,000

Account 3010-0001 (EMP0001 Shares):
  Balance Before:  1,000,000
  Credit:            100,000
  Balance After:   1,100,000


Step 4: Record Share Transaction
══════════════════════════════════════════════════════════════
INSERT INTO share_transactions:
  member_id: 1
  share_account_id: [SHR-000001's ID]
  transaction_type: 'retained_withdrawal'
  amount: 100,000
  quantity: 5.0000 (100,000 ÷ 20,000 per share)
  share_value: 20,000
  journal_entry_id: [JE00123's ID]


Result
══════════════════════════════════════════════════════════════
✓ Transaction posted to member's specific GL account
✓ Both GL and share_transactions updated
✓ Audit trail complete with journal entry link
✓ Member's share balance updated
```

---

## Balance Calculation

```
Member Share Balance Calculation
═══════════════════════════════════════════════════════════════

For Member EMP0001:

share_transactions WHERE member_id = 1 OR share_account_id = [account id]
┌────┬─────────────────────┬────────┬──────────┬──────────┐
│ ID │ Transaction Type    │ Sign   │ Quantity │  Amount  │
├────┼─────────────────────┼────────┼──────────┼──────────┤
│  1 │ opening_retained    │   +    │  51.0000 │1,020,000 │
│  2 │ retained_withdrawal │   +    │   5.0000 │  100,000 │
│  3 │ direct_purchase     │   +    │  10.0000 │  200,000 │
│  4 │ transfer_out        │   -    │   2.0000 │   40,000 │
└────┴─────────────────────┴────────┴──────────┴──────────┘

Calculation:
  Opening:            51.0000 shares  (1,020,000)
  + Retained:          5.0000 shares  (  100,000)
  + Purchase:         10.0000 shares  (  200,000)
  - Transfer Out:      2.0000 shares  (   40,000)
  ═══════════════════════════════════════════════
  Total Balance:      64.0000 shares  (1,280,000)

This matches:
  GL Account 3010-0001 Credit Balance: 1,280,000 ✓
```

---

## Reports Integration

### Trial Balance (by Account)

```
                    EMPOWER SACCO
                   TRIAL BALANCE
                 As of 2026-10-15

Account Code    Account Name                      Debit      Credit
────────────────────────────────────────────────────────────────────
...
3010           Shares (Share Capital)                      [Parent]
 3010-0001     Share Capital: EMP0001                   1,280,000
 3010-0002     Share Capital: EMP0002                     276,000
 3010-0003     Share Capital: EMP0003                   1,187,700
 3010-0004     Share Capital: EMP0004                   1,000,000
 ...           [all other members]
────────────────────────────────────────────────────────────────────
               Total Share Capital                     52,000,000
...
```

### Share Capital by Member Report

```
                    EMPOWER SACCO
              SHARE CAPITAL BY MEMBER
                 As of 2026-10-15

Member No  Member Name          GL Account   Shares    Amount
──────────────────────────────────────────────────────────────
EMP0001    John Doe             3010-0001    64.0000   1,280,000
EMP0002    Jane Smith           3010-0002    13.8000     276,000
EMP0003    ABC Company          3010-0003    59.3850   1,187,700
EMP0004    XYZ Ltd              3010-0004    50.0000   1,000,000
...
──────────────────────────────────────────────────────────────
Total                                      2,600.0000  52,000,000

Share Value: Shs 20,000 per share
Total Members: 163
Average Holding: 15.95 shares per member
```

---

## Migration Process Diagram

```
                  MIGRATION WORKFLOW
═══════════════════════════════════════════════════════════

┌─────────────────────────────────────────────────────────┐
│ BEFORE MIGRATION                                        │
├─────────────────────────────────────────────────────────┤
│                                                         │
│ members              share_transactions                 │
│ ┌─────┐              ┌──────────────┐                  │
│ │ 1   │──────────────│ member_id: 1 │                  │
│ │ 2   │              │ amount: 1000 │                  │
│ │ 3   │              └──────────────┘                  │
│ └─────┘                                                 │
│                                                         │
│ All post to: Account 24 (3010 - Shares)                │
└─────────────────────────────────────────────────────────┘
                        │
                        ▼
         ┌──────────────────────────────┐
         │  RUN MIGRATION SCRIPT        │
         │  php run_share_accounts_     │
         │       migration.php          │
         └──────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────┐
│ AFTER MIGRATION                                         │
├─────────────────────────────────────────────────────────┤
│                                                         │
│ members              member_share_accounts              │
│ ┌─────┐              ┌───────────────────┐             │
│ │ 1   │──────────────│ member_id: 1      │             │
│ │ 2   │              │ account_id: 100   │             │
│ │ 3   │              │ account_no: SHR-1 │             │
│ └─────┘              └───────────────────┘             │
│                               │                         │
│                               ▼                         │
│                      accounts (GL)                      │
│                      ┌───────────────────┐             │
│                      │ 100: 3010-0001    │             │
│                      │ Name: Share       │             │
│                      │ Capital: EMP0001  │             │
│                      │ Parent: 24 (3010) │             │
│                      └───────────────────┘             │
│                               ▲                         │
│                               │                         │
│ share_transactions            │                         │
│ ┌──────────────────┐          │                         │
│ │ member_id: 1     │──────────┘                         │
│ │ share_account_id │  (links both)                      │
│ │ amount: 1000     │                                    │
│ └──────────────────┘                                    │
│                                                         │
│ Now posts to: Account 100 (3010-0001)                  │
│               Member-specific!                          │
└─────────────────────────────────────────────────────────┘
```

---

## Summary

This architecture provides:

✅ **One-to-One Relationships**
   - 1 Member → 1 Share Account → 1 GL Account

✅ **Data Integrity**
   - Foreign key constraints
   - Unique constraints on account numbers
   - Transaction-safe operations

✅ **Transparency**
   - Each member's shares visible in GL
   - Clear ownership in Chart of Accounts
   - Proper audit trail through journal entries

✅ **Scalability**
   - Service layer for business logic
   - Model layer for data access
   - Clean separation of concerns

✅ **Integration**
   - Links to existing journal entries
   - Works with existing reporting
   - Backward compatible with share_transactions
