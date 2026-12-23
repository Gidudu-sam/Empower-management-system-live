===============================================================================
FIX LOAN LNS-000059 - STEP BY STEP INSTRUCTIONS
===============================================================================

ISSUE: Last installment had interest forgiven due to early payment
       Client paid only 400,000 UGX principal (no interest)

SOLUTION: Run these 9 SQL files in order

===============================================================================
STEPS TO FOLLOW:
===============================================================================

1. Open phpMyAdmin
2. Select "empowermanage_new" database
3. Click SQL tab
4. Open and copy each file below IN ORDER
5. Paste into phpMyAdmin SQL box
6. Click "Go" button
7. Review the results
8. Move to next step

===============================================================================
FILE ORDER:
===============================================================================

STEP 1: step1_set_loan_id.sql
        - Sets up the loan ID variable
        - You should see: Loan ID Found (a number)

STEP 2: step2_view_current_data.sql
        - Shows current repayment data BEFORE changes
        - Check: Oct 6 payment shows 347,826 principal, 52,174 interest

STEP 3: step3_create_backup.sql
        - Creates safety backup
        - You should see: "Backup created successfully"

STEP 4: step4_update_repayment.sql
        - **THE MAIN FIX** - Updates the repayment record
        - You should see: "Rows Updated: 1"

STEP 5: step5_verify_repayment_update.sql
        - Verify the fix worked
        - Check: Oct 6 payment now shows 400,000 principal, 0 interest

STEP 6: step6_update_installment.sql
        - Updates the installment schedule to match
        - You should see: "Installments Updated: 1"

STEP 7: step7_view_installments.sql
        - View all 3 installments
        - Check: All 3 marked as "paid"

STEP 8: step8_update_loan_status.sql
        - Marks loan as completed
        - You should see: "Loans Updated: 1"

STEP 9: step9_final_verification.sql
        - Final summary and verification
        - Check: Status = completed, Outstanding = 0

===============================================================================
WHAT TO CHECK IN FINAL RESULTS:
===============================================================================

- Loan Status: "completed"
- Outstanding Balance: 0.00
- Total Principal Paid: 1,200,000.00 (400,000 x 3)
- Total Interest Paid: 120,000.00 (60,000 x 2, third installment = 0)
- Total Amount Paid: 1,320,000.00

===============================================================================
IF SOMETHING GOES WRONG:
===============================================================================

The backup table "loan_repayments_backup_20261107" contains the original data.
Contact your database administrator to restore from backup if needed.

===============================================================================
