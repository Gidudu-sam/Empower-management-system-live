# 🚀 Journal Entries - Quick Start Guide

## ⚡ 3-Minute Setup

### **Step 1: Access the Module**
1. Login as **Admin** or **Treasurer**
2. Click **Accounting** in sidebar
3. Click **Journal Entries**

✅ You're in!

---

## 🎯 Common Tasks

### **Task 1: View All Transactions for This Month**
```
1. The page loads with current month by default
2. Scroll through the list
3. Click any entry to see details
```
⏱️ **Time**: 10 seconds

---

### **Task 2: Investigate a Specific Account**
```
1. Select account from "Account" dropdown
   Example: "2070 - Insurance Fund"
2. Click "Filter"
3. See all entries affecting that account
4. OR click "View Ledger" for running balance
```
⏱️ **Time**: 30 seconds

---

### **Task 3: Find a Specific Loan Entry**
```
1. Set Module filter to "loans"
2. Type loan number in Search box
   Example: "LNS-000073"
3. Click Filter
4. Click the entry to see full details
```
⏱️ **Time**: 20 seconds

---

### **Task 4: View Account Ledger**
```
1. Click "Account" dropdown
2. Select the account you want
3. Click "Filter"
4. Click any entry
5. Click account name in entry details
   OR
1. Go to any account in entry view
2. Click the account link
```
⏱️ **Time**: 15 seconds

---

### **Task 5: Export for Excel**
```
1. Set your desired filters
2. Click "Export CSV" button (top right)
3. Open in Excel
```
⏱️ **Time**: 5 seconds

---

## 📊 Real Example: Insurance Investigation

**Your Scenario:**
```
Problem: Insurance Fund shows 860,000 but should be 780,000
Question: Where did the extra 80,000 come from?
```

**Solution (Step-by-Step):**

```
Step 1: Filter by Insurance Fund
├─ Accounting → Journal Entries
├─ Account dropdown → "2070 - Insurance Fund"
└─ Click "Filter"

Step 2: Review All Entries
├─ See list of all insurance transactions
├─ Notice: 10 entries total
└─ Spot: LNS-000045 looks suspicious

Step 3: View Entry Details
├─ Click the LNS-000045 entry
├─ See: DR Insurance Fund: 80,000
└─ Confirm: This shouldn't have insurance

Step 4: View Account Ledger
├─ Click "2070 - Insurance Fund" link
├─ See running balance
├─ Opening: 0
├─ Transactions: Multiple entries
└─ Closing: 860,000 (includes the wrong 80,000)

Step 5: Create Reversal
├─ Now you know exactly what to fix
├─ Create reversal entry in phpMyAdmin
├─ DR Insurance Fund: 80,000
└─ CR Cash: 80,000

Step 6: Verify Fix
├─ Go back to Journal Entries
├─ Filter by Insurance Fund
├─ See new reversal entry
├─ Click account ledger
└─ ✅ Balance now shows 780,000!
```

⏱️ **Total Time**: 5 minutes

---

## 🎨 Understanding the Colors

| You See | It Means |
|---------|----------|
| 🔵 Blue badge "loans" | Loan-related entry |
| 🟢 Green badge "insurance" | Insurance transaction |
| 🔴 Red badge "reversal" | Reversal or correction |
| 🟡 Yellow badge "manual" | Manual entry |

---

## 🔍 Power User Tips

### **Tip 1: Use Date Ranges**
```
Instead of: Scrolling through hundreds of entries
Do this: Set "From" and "To" dates
Result: See only relevant entries
```

### **Tip 2: Click Through Everything**
```
Entry numbers → Click to see details
Account names → Click to see ledger
Module badges → Visual identification
```

### **Tip 3: Export Before Investigating**
```
Before: Diving into complex issue
Do this: Export CSV first
Result: Have backup data in Excel for analysis
```

### **Tip 4: Clear Filters to Reset**
```
If confused: Click the [X] button next to Filter
Result: Back to default view
```

---

## ✅ Quick Verification

After installation, test these:

**Test 1: Can you see it?**
```
[ ] Accounting menu exists
[ ] Journal Entries link visible
[ ] Page loads
```

**Test 2: Can you filter?**
```
[ ] Date range works
[ ] Module filter works
[ ] Account filter works
```

**Test 3: Can you drill down?**
```
[ ] Click entry → sees details
[ ] Click account → sees ledger
[ ] Running balance shows
```

**Test 4: Can you export?**
```
[ ] Export CSV downloads
[ ] File opens in Excel
[ ] Data looks correct
```

---

## 🆘 Quick Fixes

### **Can't See Menu Link?**
→ Check your role (must be Admin/Treasurer/Accountant/Viewer/Chairman)

### **No Entries Showing?**
→ Check date range filter (might be set to wrong month)

### **Wrong Balance?**
→ Check opening balance date in account ledger

### **Export Not Working?**
→ Try different browser or disable pop-up blocker

---

## 🎓 5-Minute Training Script

**For New Users:**

```
"Let me show you Journal Entries in 5 minutes:

1. WHAT IT IS
   Every accounting transaction in one place.
   Think of it as your complete transaction history.

2. HOW TO ACCESS
   Accounting menu → Journal Entries
   [Show them]

3. HOW TO FILTER
   - Date range: See specific period
   - Module: See only loans/insurance/etc
   - Account: See specific account
   - Search: Find exact entry
   [Demo each filter]

4. HOW TO INVESTIGATE
   - Click any entry → see full details
   - Click any account → see its ledger
   - See running balance
   [Click through an example]

5. HOW TO EXPORT
   Click "Export CSV" → Open in Excel
   [Show them the file]

Done! Now try finding last month's loan entries."
```

---

## 📱 Cheat Sheet

### **Filter Shortcuts:**
- **This Month**: Default (no change needed)
- **Last Month**: Change "From" date to 1st of last month
- **Specific Day**: Set From = To = that date
- **Year to Date**: From = Jan 1, To = Today

### **Quick Actions:**
- **F5** = Refresh page
- **Ctrl+F** = Browser search
- **Click Row** = View entry
- **Click Account** = View ledger

### **Navigation:**
- **Back Button** = Return to list
- **Breadcrumbs** = Track your location
- **Logo** = Dashboard

---

## 🎯 Success Checklist

You've mastered Journal Entries when you can:

- [ ] Find any transaction in under 1 minute
- [ ] View account ledger with running balance
- [ ] Export data to CSV
- [ ] Trace a transaction from source to GL
- [ ] Investigate discrepancies confidently
- [ ] Train someone else to use it

---

## 📞 Need Help?

1. **Read the full documentation**: `JOURNAL_ENTRIES_MODULE.md`
2. **Check troubleshooting**: Section 🐛 in docs
3. **Ask your admin**: They can help with permissions
4. **Practice**: Use test data to get comfortable

---

**Remember**: This tool shows you EVERYTHING. No transaction is hidden. Total transparency! 🎉

---

**Quick Start Created**: December 7, 2026
**Last Updated**: December 7, 2026
**Difficulty**: ⭐⭐☆☆☆ (Easy)
