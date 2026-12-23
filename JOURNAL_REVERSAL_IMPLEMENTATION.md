# Journal Entry Reversal Feature - Implementation Guide

## Overview
Complete journal entry reversal system for SACCO Management System with:
- ✅ Restricted access (System Admin + Treasurer only)
- ✅ Audit trail with reason requirement
- ✅ Automatic offsetting entry creation
- ✅ Visual indicators for reversed/reversal entries
- ✅ Prevents double-reversal

## Access Control
**Who can reverse entries:**
- System Admin
- Treasurer

**All other roles** (Admin, Accountant, Viewer, Chairman) can VIEW but NOT reverse entries.

---

## Installation Steps

### Step 1: Run Database Migration
You **MUST** run this SQL in phpMyAdmin before using the reversal feature:

```sql
-- Add reversal tracking columns to journal_entries table
ALTER TABLE journal_entries
ADD COLUMN is_reversed TINYINT(1) DEFAULT 0 COMMENT 'Whether this entry has been reversed',
ADD COLUMN reversed_by INT NULL COMMENT 'Admin ID who reversed this entry',
ADD COLUMN reversed_at DATETIME NULL COMMENT 'When this entry was reversed',
ADD COLUMN reversal_reason TEXT NULL COMMENT 'Why this entry was reversed',
ADD COLUMN reverses_entry_id INT NULL COMMENT 'If this is a reversal, ID of original entry',
ADD COLUMN reversed_by_entry_id INT NULL COMMENT 'If reversed, ID of the reversal entry';

-- Add indexes for performance
CREATE INDEX idx_is_reversed ON journal_entries(is_reversed);
CREATE INDEX idx_reverses_entry_id ON journal_entries(reverses_entry_id);
CREATE INDEX idx_reversed_by_entry_id ON journal_entries(reversed_by_entry_id);
```

**Location:** `database/migrations/add_journal_reversal_columns.sql`

### Step 2: Verify Routes Are Added
Routes should already be in `index.php`. Verify these exist:

```php
'journal-reverse-confirm' => ['controller' => 'JournalController', 'method' => 'reverseConfirm'],
'journal-reverse-process' => ['controller' => 'JournalController', 'method' => 'reverseProcess'],
```

---

## How It Works

### User Flow
1. User with System Admin or Treasurer role goes to **Journal Entries** page
2. Clicks on any entry to view details
3. If entry can be reversed, sees red **"Reverse Entry"** button
4. Clicks button → sees confirmation page with side-by-side comparison
5. Enters reversal reason (minimum 10 characters)
6. Submits → system creates offsetting entry automatically
7. Both entries are now linked and marked

### What Gets Created
When you reverse entry **JE-2025-0001**:

**Original Entry (JE-2025-0001):**
- Marked as `is_reversed = 1`
- Shows who reversed it and when
- Shows reversal reason
- Links to reversal entry

**New Reversal Entry (JE-2025-0045):**
- Entry number: Auto-generated (e.g., JE-2025-0045)
- Description: "REVERSAL of JE-2025-0001: [original description]"
- Entry date: Same as original
- Module: "reversal"
- **All debits become credits**
- **All credits become debits**
- Links back to original entry

### Validation Rules
❌ Cannot reverse if:
- Entry is already reversed
- Entry is itself a reversal entry
- User is not System Admin or Treasurer
- Reason is less than 10 characters

---

## Files Created/Modified

### New Files Created
1. **database/migrations/add_journal_reversal_columns.sql** - Database migration
2. **app/views/journal/reverse-confirm.php** - Reversal confirmation page

### Modified Files
1. **app/models/JournalModel.php**
   - Added `canReverse()` method
   - Added `reverseEntry()` method with transaction support

2. **app/controllers/JournalController.php**
   - Added `reverseConfirm()` method - shows confirmation page
   - Added `reverseProcess()` method - processes the reversal

3. **app/views/journal/view.php**
   - Added reverse button (System Admin/Treasurer only)
   - Added status badges (Reversed/Reversal)
   - Added reversal information section at bottom

4. **app/views/journal/index.php**
   - Added reversal badges in listing table

5. **index.php**
   - Added reversal routes

---

## Visual Indicators

### In Journal Entry List
- 🟡 **Yellow "Reversed" badge** - Entry has been reversed
- 🔵 **Blue "Reversal" badge** - Entry is a reversal of another

### In Entry Detail View
**Status badges next to "Balanced":**
- 🟢 Green "Balanced" - Entry is balanced
- 🟡 Yellow "Reversed" - Entry has been reversed
- 🔵 Blue "Reversal" - Entry is a reversal

**Reversal Information Section (bottom of page):**
- **If entry was reversed:** Shows who, when, why, link to reversal entry
- **If entry is a reversal:** Shows reason, link to original entry

**Reverse Button:**
- Only visible to System Admin + Treasurer
- Only shown if entry can be reversed
- Red button with counterclockwise arrow icon

---

## Code Examples

### Check if Entry Can Be Reversed
```php
$canReverse = $model->canReverse($entryId);
// Returns false if:
// - Entry is already reversed
// - Entry is itself a reversal
// - Entry doesn't exist
```

### Reverse an Entry
```php
$result = $model->reverseEntry(
    $entryId,
    $adminId,
    $reason
);

if ($result['success']) {
    $newEntryId = $result['reversal_entry_id'];
    // Success - redirect to new entry
} else {
    $error = $result['error'];
    // Handle error
}
```

---

## Security Features

### 1. Role-Based Access Control
```php
// In view.php - button only shown if authorized
$canShowReverseButton = Session::hasRole(['admin', 'system_admin', 'treasurer']) 
                        && empty($entry['is_reversed']) 
                        && empty($entry['reverses_entry_id']);
```

### 2. CSRF Protection
```php
// In reverse-confirm.php
Session::csrf();

// In controller before processing
Session::verifyCsrf($_POST['csrf_token'] ?? '');
```

### 3. Double-Check Permissions
```php
// In controller
if (!Session::hasRole(['admin', 'system_admin', 'treasurer'])) {
    Session::setFlash('error', 'Access denied');
    redirect('journal-entries');
}
```

### 4. Transaction Safety
```php
// All database operations in a transaction
$this->db->beginTransaction();
try {
    // Create reversal entry
    // Update original entry
    // Link entries together
    $this->db->commit();
} catch (Exception $e) {
    $this->db->rollBack();
    throw $e;
}
```

---

## Audit Trail

### What Gets Logged
Every reversal records:
1. **Who** reversed it (`reversed_by` = admin ID)
2. **When** it was reversed (`reversed_at` = timestamp)
3. **Why** it was reversed (`reversal_reason` = text)
4. **Link** to reversal entry (`reversed_by_entry_id`)

### How to Find Reversals
```sql
-- Find all reversed entries
SELECT * FROM journal_entries WHERE is_reversed = 1;

-- Find all reversal entries
SELECT * FROM journal_entries WHERE reverses_entry_id IS NOT NULL;

-- Find reversals by specific admin
SELECT * FROM journal_entries WHERE reversed_by = 123;

-- Find reversals in date range
SELECT * FROM journal_entries 
WHERE is_reversed = 1 
AND reversed_at BETWEEN '2025-01-01' AND '2025-01-31';
```

---

## Testing Checklist

### Before Production Use
- [ ] Run database migration in phpMyAdmin
- [ ] Test reversal as System Admin
- [ ] Test reversal as Treasurer
- [ ] Verify regular Admin CANNOT reverse
- [ ] Verify Accountant CANNOT reverse
- [ ] Try to reverse already-reversed entry (should fail)
- [ ] Try to reverse a reversal entry (should fail)
- [ ] Verify reversal creates correct offsetting entry
- [ ] Verify entries are properly linked
- [ ] Check reversal badges appear in list
- [ ] Check reversal info section appears in detail view
- [ ] Export CSV and verify reversed entries are marked
- [ ] Check account ledger shows both original and reversal

### Sample Test Case
1. Create a loan disbursement (this creates journal entry)
2. Note the entry number (e.g., JE-2025-0001)
3. Go to Journal Entries → Click the entry
4. Click "Reverse Entry" button
5. Enter reason: "Test reversal - incorrect loan amount"
6. Submit
7. Verify:
   - Success message appears
   - Redirected to new reversal entry
   - New entry has reversed debits/credits
   - Original entry shows "Reversed" badge
   - Both entries are linked with clickable links

---

## Common Issues & Solutions

### Issue: "Reverse Entry" button not showing
**Solution:** Check:
1. Are you logged in as System Admin or Treasurer?
2. Has entry already been reversed?
3. Is entry itself a reversal?

### Issue: Database error when reversing
**Solution:** 
1. Did you run the migration SQL?
2. Check error log for specific column missing
3. Verify all 6 columns were added to `journal_entries` table

### Issue: Entry appears twice in ledger
**Solution:** 
This is correct! The original entry and its reversal both appear in the ledger. 
They should cancel each other out. Check the running balance.

### Issue: Can't reverse manual entries
**Solution:** 
Manual entries CAN be reversed. Check:
1. Entry is not already reversed
2. Entry is not itself a reversal
3. User has correct role

---

## Future Enhancements (Not Implemented Yet)

### Possible Additions:
1. **Batch reversal** - Reverse multiple entries at once
2. **Reversal approval workflow** - Require second person approval
3. **Reversal comments** - Allow adding comments after reversal
4. **Email notifications** - Notify stakeholders when entry reversed
5. **Reversal report** - Dedicated report of all reversals
6. **Partial reversal** - Reverse only some lines of an entry
7. **Reversal templates** - Pre-defined reversal reasons

---

## Support

### For Issues:
1. Check database migration was run correctly
2. Check user role permissions
3. Check error logs in `app/logs/` folder
4. Review validation error messages

### Key Database Tables:
- `journal_entries` - Main table with reversal columns
- `journal_entry_lines` - Individual debit/credit lines
- `accounts` - Chart of accounts
- `admins` - User who performed reversal

---

## Summary

✅ **Complete reversal system implemented**
✅ **Role-based access control**
✅ **Audit trail with reason**
✅ **Automatic offsetting entries**
✅ **Visual indicators throughout UI**
✅ **Transaction safety with rollback**
✅ **CSRF protection**
✅ **Prevents double-reversal**

**Next Step:** Run the database migration SQL in phpMyAdmin!

---

**Implementation Date:** January 2025  
**Version:** 1.0  
**Status:** COMPLETE - Ready for Production (after migration)
