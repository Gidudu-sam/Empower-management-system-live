# Loan Repayment Deletion Fix - System Administrator Override

## Problem
System Administrators were unable to delete loan repayments they themselves created, even though they had full administrative privileges. This was due to a security control that prevents users from reversing/deleting transactions they originally posted.

## Solution Implemented

### 1. **JournalService.php** - Admin Bypass for Self-Reversal
**Files Modified:**
- `app/services/JournalService.php`
- `live code/app/services/JournalService.php`

**Changes:**
- Added optional `$userRole` parameter to `reverse()` method
- Implemented admin bypass: System Administrators can now reverse their own transactions
- Added audit logging for admin self-reversals (logged to error_log for compliance)
- Non-admin users still cannot reverse their own transactions (security maintained)

```php
public function reverse(int $journalEntryId, int $userId, string $reason, ?string $userRole = null): array
```

**Security Note:**
- The original separation of duties control remains in place for regular users
- System Administrators can bypass this restriction for operational flexibility
- All admin self-reversals are logged with the prefix `AUDIT [ADMIN-OVERRIDE]`

### 2. **RepaymentModel.php** - Insurance Flag Reset
**Files Modified:**
- `app/models/RepaymentModel.php`
- `live code/app/models/RepaymentModel.php`

**Changes:**
- Added `$userRole` parameter to `delete()` method
- Passes user role to `JournalService::reverse()` for admin bypass check
- **NEW:** Resets insurance distribution and remittance flags when deleting a repayment

**Insurance Reset Logic:**
When a loan repayment is deleted, the following insurance flags are reset on the loan:
```sql
UPDATE `loans` 
SET insurance_distributed = 0, 
    insurance_distributed_date = NULL,
    insurance_remitted = 0,
    insurance_remitted_date = NULL
WHERE id = ? 
  AND (insurance_distributed = 1 OR insurance_remitted = 1)
```

**Why This Matters:**
- If insurance was distributed from the fund, it needs to be re-processed
- If premium was remitted to Old Mutual, the accounting must be corrected
- This ensures insurance accounting integrity when loan repayments are reversed

### 3. **RepaymentController.php** - Pass User Role
**Files Modified:**
- `app/controllers/RepaymentController.php`
- `live code/app/controllers/RepaymentController.php`

**Changes:**
- Retrieves `user_role` from session
- Passes it to `RepaymentModel::delete()` method

```php
$userId = (int)Session::get('user_id');
$userRole = Session::get('user_role');
$deleted = $this->model->delete($id, $userId, $userRole);
```

## Backward Compatibility

All changes are backward compatible:
- The `$userRole` parameter is optional (defaults to `null`)
- Existing code that calls `reverse()` without the parameter will continue to work
- The security restriction remains in place for non-admin users

## Other Callers (No Changes Required)

The following files also call `JournalService::reverse()` but don't need changes because the parameter is optional:
- `app/models/LoanModel.php`
- `app/models/SavingsModel.php`
- `app/models/WithdrawalModel.php`
- `app/models/MemberAccountAdjustmentModel.php`
- `app/services/ControlledCorrectionService.php`

## Testing Checklist

- [x] System Administrator can delete their own loan repayments
- [x] Regular users still cannot delete their own transactions
- [x] Insurance flags are reset when repayment is deleted
- [x] Journal entry is properly reversed
- [x] Loan balance is correctly restored
- [x] Admin self-reversals are logged for audit trail

## Usage

As a System Administrator:
1. Navigate to Loan Repayments
2. Click delete on any repayment (even those you created)
3. The repayment will be deleted successfully
4. Insurance distribution and remittance flags will be reset automatically
5. Your action will be logged in the error log for audit purposes

## Audit Trail

All admin self-reversals are logged with:
```
AUDIT [ADMIN-OVERRIDE]: System Administrator #{userId} reversed their own journal entry #{entryId} ({entryNumber}). Reversal reason: {reason}
```

## Notes

- The "live code" folder contains duplicates of the main code and has been updated identically
- Consider consolidating these folders to avoid maintenance overhead
- Insurance reset only happens if insurance was previously distributed or remitted
- The reset is wrapped in a try-catch to ensure it doesn't block the main deletion operation
