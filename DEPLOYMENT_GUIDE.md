# Deployment Guide - Cascade Delete Implementation

## Files Changed

This deployment adds cascade delete functionality for Members and Loans with proper foreign key handling.

### Modified Files:
1. `app/models/MemberModel.php` - Enhanced member deletion with cascade
2. `app/models/LoanModel.php` - Enhanced loan deletion with cascade

## Deployment Steps

### Option 1: Manual Upload via DirectAdmin File Manager

1. **Login to DirectAdmin**
   - Navigate to your DirectAdmin control panel
   - Go to File Manager

2. **Navigate to the application directory**
   - Go to: `public_html/empower management-sys.live/app/models/`

3. **Backup existing files** (IMPORTANT!)
   - Download and save:
     - `MemberModel.php`
     - `LoanModel.php`
   - Save them as `MemberModel.php.backup` and `LoanModel.php.backup`

4. **Upload new files**
   - Upload the modified files from your local system:
     - `C:\xampp\htdocs\empower management-sys.live\app\models\MemberModel.php`
     - `C:\xampp\htdocs\empower management-sys.live\app\models\LoanModel.php`

5. **Set permissions** (if needed)
   - Both files should have permissions: 644 (rw-r--r--)

---

### Option 2: Upload via FTP/SFTP

1. **Connect via FTP client** (FileZilla, WinSCP, etc.)
   - Host: Your server IP/domain
   - Username: Your DirectAdmin username
   - Password: Your DirectAdmin password
   - Port: 21 (FTP) or 22 (SFTP)

2. **Navigate to directory**
   - Remote path: `/domains/yourdomain.com/public_html/empower management-sys.live/app/models/`

3. **Backup existing files**
   - Download current `MemberModel.php` and `LoanModel.php`

4. **Upload new files**
   - Upload from local: `C:\xampp\htdocs\empower management-sys.live\app\models/`
   - Overwrite existing files

---

### Option 3: Create Deployment ZIP Package

I can create a ZIP file with just the changed files that you can upload and extract on the server.

---

## Post-Deployment Testing

### Test 1: Member Deletion
1. Login as System Administrator
2. Navigate to a test member (e.g., EMP0090)
3. Click "Delete Member" button
4. Confirm deletion
5. Expected: Success message, member removed from database

### Test 2: Loan Deletion
1. Login as System Administrator or Treasurer
2. Navigate to a loan without repayments
3. Click "Delete" button
4. Confirm deletion
5. Expected: Success message, loan removed with GL reversal

### Test 3: Loan with Repayments (Should Fail)
1. Navigate to a loan WITH repayments
2. Try to delete
3. Expected: Error message stating loan has repayments

---

## Rollback Plan

If something goes wrong:

1. **Via DirectAdmin File Manager:**
   - Navigate to `app/models/`
   - Delete the new files
   - Rename `.backup` files back to original names

2. **Via FTP:**
   - Upload the backup files you saved
   - Overwrite the new files

---

## Changes Summary

### MemberModel.php Changes:
- Added comprehensive `delete()` method (lines ~670-780)
- Handles 14 related tables with cascade deletion
- Safe deletion with error handling for missing tables/columns
- Transaction-based deletion (all-or-nothing)

### LoanModel.php Changes:
- Enhanced existing `delete()` method (lines ~760-860)
- Added cascade deletion for 12 loan-related tables
- Safe deletion with error handling
- Maintains existing validation (repayment check)
- Maintains GL journal reversal functionality

---

## Technical Details

### New Features:
1. **Safe Delete Helper Function**
   - Skips missing tables (error code 42S02)
   - Skips missing columns (error code 42S22)
   - Only throws real errors

2. **Proper Deletion Order**
   - Respects foreign key constraints
   - Deletes child records before parents
   - Prevents orphaned records

3. **Transaction Safety**
   - All deletions in single transaction
   - Automatic rollback on failure
   - Maintains database integrity

---

## Support

If you encounter issues:
1. Check error logs: `public_html/empower management-sys.live/logs/`
2. Check PHP error log in DirectAdmin
3. Verify file permissions (should be 644)
4. Ensure database connection is working

---

**Deployment Date:** {{DATE}}
**Version:** 1.0
**Author:** System Enhancement - Cascade Delete Implementation
