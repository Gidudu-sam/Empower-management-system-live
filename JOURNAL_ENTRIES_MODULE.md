# 📒 Journal Entries Module - Complete Documentation

## 🎉 Overview

A comprehensive Journal Entries viewing and tracing system that provides complete transparency into all accounting transactions in your SACCO.

**Problem Solved**: You can now easily see ALL journal entries, trace every transaction from source to GL, view account ledgers with running balances, and quickly investigate any discrepancy.

---

## ✨ Features

### 1. **Journal Entries List**
- View all journal entries in chronological order
- Filter by date range, module, account
- Search by entry number or description
- Color-coded by transaction type (loans, insurance, savings, reversals, manual)
- Pagination for large datasets
- Export to CSV

### 2. **Detailed Entry View**
- Complete T-account display (debits on left, credits on right)
- Shows balanced/unbalanced status
- Links to source transactions (loans, members, etc.)
- Created by information
- Drill-down to individual accounts

### 3. **Account Ledger**
- View all transactions for any account
- Running balance after each transaction
- Opening and closing balances
- Filter by date range
- Export ledger to CSV

### 4. **Easy Tracing**
- Click any entry → see complete details
- Click any account → see account ledger
- Click entry number → view full entry
- Color-coded transaction types
- Module badges (loans, insurance, savings, etc.)

---

## 📂 Files Created

### **Controllers:**
- `app/controllers/JournalController.php` - Main controller handling all journal views

### **Models:**
- `app/models/JournalModel.php` - Data access layer for journal queries

### **Views:**
- `app/views/journal/index.php` - Journal entries listing page
- `app/views/journal/view.php` - Detailed entry view with T-accounts
- `app/views/journal/account-ledger.php` - Account ledger with running balance

### **Routes Added (index.php):**
```php
'journal-entries'            => ['JournalController', 'index'],
'journal-view'               => ['JournalController', 'view'],
'journal-account-ledger'     => ['JournalController', 'accountLedger'],
'journal-export-csv'         => ['JournalController', 'exportCsv'],
'journal-export-ledger-csv'  => ['JournalController', 'exportLedgerCsv'],
'journal-quick-search'       => ['JournalController', 'quickSearch'],
```

### **Navigation Updated:**
- Added "Journal Entries" link in Accounting → Accounting Records section
- Visible to: Admin, Treasurer, Accountant, Viewer, Chairman

---

## 🚀 How to Use

### **Accessing Journal Entries**

1. **Login** as Admin, Treasurer, Accountant, Viewer, or Chairman
2. Navigate to **Accounting** in the sidebar
3. Click **Journal Entries** under "Accounting Records"

### **Viewing Entries**

**Main Listing:**
```
- Filter by date range (defaults to current month)
- Filter by module (loans, insurance, savings, etc.)
- Filter by specific account
- Search by entry number or description
- Click any row to view details
```

**Entry Details:**
```
- See complete T-account view
- Debit accounts on left, Credit accounts on right
- Verify entry is balanced
- Click account names to see their ledger
- View source transaction links
```

**Account Ledger:**
```
- Select an account from dropdown or click from entry
- View opening balance
- See all transactions with running balance
- View closing balance
- Export to CSV
```

---

## 📊 Use Cases

### **1. Insurance Investigation (Your Case)**

```
Problem: 
- GL Insurance Fund: 860,000
- Pending Distribution: 780,000
- Difference: 80,000

Solution:
1. Go to Journal Entries
2. Filter by Account: "2070 - Insurance Fund"
3. See ALL transactions affecting this account
4. Found: LNS-000045 had 80,000 incorrectly charged
5. Traced through entry details
6. Created reversal entry
7. Verified in account ledger
```

### **2. Loan Disbursement Tracing**

```
Scenario: Verify a loan was properly recorded

Steps:
1. Go to Journal Entries
2. Filter by Module: "loans"
3. Search for loan number: "LNS-000073"
4. Click entry to see:
   - DR Cash: 2,000,000
   - CR Loan Portfolio: 1,920,000
   - CR Insurance Fund: 80,000
5. Click Insurance Fund → see ledger
6. Verify balance increased
```

### **3. Month-End Reconciliation**

```
Scenario: Reconcile all accounts for the month

Steps:
1. Set date range: Nov 1 - Nov 30
2. Export all entries to CSV
3. For each account:
   - View account ledger
   - Verify opening balance
   - Review all transactions
   - Confirm closing balance
4. Export ledger CSVs for records
```

### **4. Audit Trail**

```
Scenario: Auditor wants to see transaction history

Steps:
1. Go to Journal Entries
2. Set date range for audit period
3. Filter by module if needed
4. Show auditor:
   - Complete entry list
   - Detailed T-accounts
   - Account ledgers
   - Export CSVs for their files
```

---

## 🎨 Visual Guide

### **Main Journal Entries Page**

```
╔════════════════════════════════════════════════════════════════╗
║  JOURNAL ENTRIES                              [Export CSV]     ║
╠════════════════════════════════════════════════════════════════╣
║  Filters:                                                      ║
║  From: [2026-12-01] To: [2026-12-31]                          ║
║  Module: [All ▼] Account: [All ▼]                             ║
║  Search: [                        ] [Filter] [Clear]          ║
╠════════════════════════════════════════════════════════════════╣
║ Date     │ Entry #   │ Description      │ Module │ Amount     ║
║──────────┼───────────┼──────────────────┼────────┼────────────║
║ 07 Dec 26│ JE-REV-   │ Remove Insurance │ 🔴 Rev │ 80,000     ║
║ 20 Nov 26│ JE02541   │ Reversal 071     │ 🔴 Rev │ 280,000    ║
║ 18 Nov 26│ JE02539   │ Loan Disb.       │ 🔵 Loan│ 80,000     ║
╚════════════════════════════════════════════════════════════════╝
```

### **Entry Detail View**

```
╔════════════════════════════════════════════════════════════════╗
║  Journal Entry: JE-REV-                                        ║
║  Remove incorrect Insurance charge - LNS-000045                ║
╠════════════════════════════════╦═══════════════════════════════╣
║          DEBITS                ║           CREDITS             ║
╠════════════════════════════════╬═══════════════════════════════╣
║ 2070 - Insurance Fund          ║ 1110 - Cash at Hand           ║
║ Shs 80,000.00                  ║ Shs 80,000.00                 ║
║ [View Ledger →]                ║ [View Ledger →]               ║
╠════════════════════════════════╩═══════════════════════════════╣
║ Total Debits: 80,000  │  Total Credits: 80,000  ✅ BALANCED   ║
╚════════════════════════════════════════════════════════════════╝
```

### **Account Ledger**

```
╔════════════════════════════════════════════════════════════════╗
║  Account: 2070 - Insurance Fund                                ║
║  Period: 01 Nov 2026 to 30 Nov 2026                           ║
╠════════════════════════════════════════════════════════════════╣
║  Opening Balance: Shs 0  │  Closing: Shs 780,000             ║
╠════════════════════════════════════════════════════════════════╣
║ Date     │Entry#│Description  │ Debit  │ Credit │ Balance    ║
║──────────┼──────┼─────────────┼────────┼────────┼────────────║
║          │      │Opening      │        │        │ 0          ║
║ 04 Nov   │JE2534│LNS-000068   │        │ 96,000 │ 96,000     ║
║ 06 Nov   │JE2535│LNS-000069   │        │ 44,000 │ 140,000    ║
║ 11 Nov   │JE2533│LNS-000067   │        │280,000 │ 420,000    ║
║          │      │Closing      │        │        │ 780,000    ║
╚════════════════════════════════════════════════════════════════╝
```

---

## 🎯 Color Coding

| Color | Module | Meaning |
|-------|--------|---------|
| 🔵 Blue | loans | Loan-related transactions |
| 🟢 Green | insurance | Insurance distribution/remittance |
| 🔵 Light Blue | savings | Savings deposits/withdrawals |
| 🔴 Red | reversal | Reversals and corrections |
| 🟡 Yellow | manual | Manual journal entries |
| ⚫ Gray | other | Other transaction types |

---

## 🔐 Permissions

### **Who Can Access:**

| Role | Access Level |
|------|--------------|
| **Admin** | ✅ Full access (view all, export) |
| **Treasurer** | ✅ Full access (view all, export) |
| **Accountant** | ✅ Full access (view all, export) |
| **Viewer** | ✅ View only (all entries, export) |
| **Chairman** | ✅ View only (all entries, export) |
| **Other Roles** | ❌ No access |

### **Backend Security:**
Every page independently checks permissions in `JournalController::__construct()`:
```php
Session::requireAuth();
if (!Session::hasRole(['admin', 'treasurer', 'accountant', 'viewer', 'chairman'])) {
    // Access denied
}
```

---

## 📤 Export Features

### **Export All Entries (CSV)**
1. Apply desired filters
2. Click "Export CSV" button
3. Downloads: `journal_entries_2026-12-07.csv`
4. Contains: Date, Entry #, Description, Module, Amount

### **Export Account Ledger (CSV)**
1. View account ledger
2. Click "Export CSV" button
3. Downloads: `ledger_2070_2026-12-07.csv`
4. Contains: Date, Entry #, Description, Debit, Credit, Balance

**Use Cases:**
- Month-end reports
- Audit documentation
- Excel analysis
- External accounting software import

---

## 🔧 Technical Details

### **Database Tables Used:**
- `journal_entries` - Main journal entry records
- `journal_lines` - Individual debit/credit lines
- `accounts` - Chart of accounts
- `admins` - User information
- `financial_years` - Financial year context
- `accounting_periods` - Period context

### **Key Queries:**

**Get Entry with Lines:**
```sql
SELECT je.*, jl.*, a.account_name
FROM journal_entries je
JOIN journal_lines jl ON jl.journal_entry_id = je.id
JOIN accounts a ON a.id = jl.account_id
WHERE je.id = ?
```

**Account Ledger with Running Balance:**
```sql
SELECT je.entry_date, je.entry_number, 
       jl.debit, jl.credit,
       jl.description
FROM journal_lines jl
JOIN journal_entries je ON je.id = jl.journal_entry_id
WHERE jl.account_id = ?
  AND je.entry_date BETWEEN ? AND ?
ORDER BY je.entry_date, je.id
```

### **Performance:**
- Pagination: 50 entries per page
- Indexes on: `entry_date`, `account_id`, `journal_entry_id`
- Efficient joins with proper foreign keys
- CSV export limited to 10,000 records per request

---

## 🎓 Best Practices

### **1. Regular Review**
- Check journal entries daily
- Review all reversals weekly
- Run month-end reconciliation

### **2. Audit Trail**
- Export monthly journals for records
- Keep CSV backups
- Document any manual entries

### **3. Investigation**
- Always start with account ledger
- Use filters to narrow down
- Click through to entry details
- Verify source transactions

### **4. Training**
- Train all accounting staff
- Show real examples
- Practice tracing transactions
- Review export process

---

## 🐛 Troubleshooting

### **Problem: Can't see Journal Entries in menu**
**Solution:** 
- Check your role (must be Admin, Treasurer, Accountant, Viewer, or Chairman)
- Clear browser cache
- Contact admin to verify role

### **Problem: Entries not showing**
**Solution:**
- Check date range filter
- Clear all filters and try again
- Verify entries exist in database

### **Problem: Running balance looks wrong**
**Solution:**
- Check opening balance date
- Verify all transactions are posted
- Look for unposted entries
- Check for date filter issues

### **Problem: Export not downloading**
**Solution:**
- Check browser pop-up blocker
- Try different browser
- Verify you have permission
- Check server PHP settings

---

## 🚦 Testing Checklist

After deployment, verify:

- [ ] Journal Entries appears in Accounting menu
- [ ] Can access main listing page
- [ ] Filters work correctly
- [ ] Can click and view entry details
- [ ] T-account view displays properly
- [ ] Can navigate to account ledger
- [ ] Running balance calculates correctly
- [ ] Export CSV works
- [ ] Account ledger export works
- [ ] Permissions are enforced
- [ ] Pagination works
- [ ] Search functionality works
- [ ] Color coding displays
- [ ] Links to source transactions work

---

## 📈 Future Enhancements

Possible additions in future versions:

1. **Manual Entry Creation** - Create journal entries from UI
2. **Entry Approval Workflow** - Require approval for manual entries
3. **Entry Templates** - Reusable entry templates
4. **Batch Reversals** - Reverse multiple entries at once
5. **Advanced Search** - Full-text search with operators
6. **Print View** - Print-friendly journal reports
7. **PDF Export** - Export to PDF with formatting
8. **Drill-down Charts** - Visual GL analysis
9. **Entry Comments** - Add notes to entries
10. **Attachments** - Attach supporting documents

---

## 🎉 Success Metrics

After implementing this module, you should be able to:

✅ **Trace any transaction** from source to GL in under 1 minute
✅ **Reconcile any account** quickly using the ledger view
✅ **Investigate discrepancies** efficiently with filters
✅ **Export records** for audits instantly
✅ **Verify GL balances** match sub-ledgers
✅ **Understand financial flow** with visual T-accounts
✅ **Train new staff** easily with intuitive interface

---

## 📞 Support

If you encounter any issues:

1. Check this documentation first
2. Review the troubleshooting section
3. Test in a different browser
4. Clear browser cache
5. Contact your system administrator

---

## 📝 Change Log

### Version 1.0 (December 7, 2026)
- ✅ Initial release
- ✅ Journal entries listing with filters
- ✅ Detailed entry view with T-accounts
- ✅ Account ledger with running balance
- ✅ CSV export for entries and ledgers
- ✅ Color-coded transaction types
- ✅ Full permission system
- ✅ Integration with existing GL

---

**Created**: December 7, 2026
**Version**: 1.0
**Status**: ✅ Production Ready

**Built to solve**: The insurance fund 80,000 discrepancy investigation
**Result**: Complete GL transparency and easy transaction tracing! 🎊
