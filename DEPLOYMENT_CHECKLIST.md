# 🚀 Insurance Investigation - Deployment Checklist

## 📦 Files to Deploy

### ✅ Core Files (Must Deploy)

```
1. app/views/insurance/distribution.php
   - Modified UI with matching totals
   - Added warning box
   - Added investigate button
   
2. investigate_insurance_web.php
   - Web-based investigation tool
   - Main tool users will access
```

### 📄 Optional Files (Helpful but not required)

```
3. investigate_insurance_fund.php
   - CLI version of investigation tool
   
4. investigate_insurance_fund.sql
   - SQL queries for manual investigation
   
5. verify_insurance_totals.php
   - Quick verification script
```

### 📚 Documentation Files (Keep for reference)

```
6. README_INSURANCE_INVESTIGATION.md
   - Start here guide
   
7. QUICK_INVESTIGATION_GUIDE.md
   - Quick reference card
   
8. INSURANCE_80K_INVESTIGATION.md
   - Detailed investigation guide
   
9. INSURANCE_INVESTIGATION_SUMMARY.md
   - Complete summary of work
   
10. INSURANCE_TOTALS_FIX.md
    - Technical fix documentation
    
11. DEPLOYMENT_CHECKLIST.md
    - This file
```

---

## 🎯 Deployment Steps

### Step 1: Backup Current Files
```bash
# On your live server, backup current distribution.php
cp app/views/insurance/distribution.php app/views/insurance/distribution.php.backup-$(date +%Y%m%d)
```

### Step 2: Upload Modified Files

#### Via FTP/SFTP:
```
1. Connect to your live server
2. Upload: app/views/insurance/distribution.php
   → To: /path/to/live/app/views/insurance/
3. Upload: investigate_insurance_web.php
   → To: /path/to/live/ (root directory)
```

#### Via Git (if using):
```bash
git add app/views/insurance/distribution.php
git add investigate_insurance_web.php
git commit -m "Fix: Insurance distribution totals and add investigation tool"
git push origin main
# Then pull on live server
```

#### Via DirectAdmin File Manager:
```
1. Login to DirectAdmin
2. Go to File Manager
3. Navigate to app/views/insurance/
4. Upload distribution.php
5. Navigate to root directory
6. Upload investigate_insurance_web.php
```

### Step 3: Set Permissions
```bash
# Make sure files are readable by web server
chmod 644 app/views/insurance/distribution.php
chmod 644 investigate_insurance_web.php
```

### Step 4: Test on Live Server

#### Test 1: Distribution Page Display
```
1. Login as Admin or Treasurer
2. Go to: Insurance → Distribution
3. Check: Summary cards show correct totals
4. Check: Table footer totals match summary cards
5. Check: Yellow warning box appears (if difference exists)
6. Check: "Investigate" button is visible
```

#### Test 2: Investigation Tool
```
1. Click "Investigate" button
2. OR go to: https://your-domain.com/investigate_insurance_web.php
3. Check: Page loads without errors
4. Check: Summary cards show data
5. Check: Transaction tables populate
6. Check: Numbers make sense
```

---

## ✅ Verification Checklist

### Pre-Deployment
- [ ] Backed up current distribution.php
- [ ] Reviewed changes in modified files
- [ ] Tested locally (if possible)
- [ ] Prepared rollback plan

### During Deployment
- [ ] Uploaded app/views/insurance/distribution.php
- [ ] Uploaded investigate_insurance_web.php
- [ ] Set correct file permissions
- [ ] Cleared any application cache

### Post-Deployment
- [ ] Accessed Insurance Distribution page
- [ ] Verified summary cards show correct totals
- [ ] Confirmed warning box appears (if applicable)
- [ ] Clicked "Investigate" button
- [ ] Reviewed investigation tool output
- [ ] Documented findings about the 80,000
- [ ] Tested with Treasurer account
- [ ] Tested with regular user (should not access investigation tool)

---

## 🔍 Post-Deployment Investigation

### Once deployed, follow these steps:

```
Step 1: Access Investigation Tool
[ ] Go to Insurance Distribution page
[ ] Look for yellow warning box
[ ] Click "Investigate" button

Step 2: Document Your Findings
GL Balance:              __________
Pending Distribution:    __________
Difference:              __________
Distributed Loans Total: __________

Step 3: Identify Source of 80,000
[ ] Check distributed loans total
[ ] Check for opening balance entry
[ ] Check transaction breakdown
[ ] Review all transactions list

Step 4: Document Conclusion
The 80,000 comes from:
[ ] Already distributed loans
[ ] Opening balance entry
[ ] Manual adjustment
[ ] Other: ____________________

Is this legitimate?
[ ] Yes - no action needed
[ ] No - needs correction

Step 5: Share with Team
[ ] Inform other admins
[ ] Update documentation
[ ] Archive findings
```

---

## 📊 Expected Results

### On Distribution Page:

**Before (Problem):**
```
╔════════════════════════════════════════╗
║ Insurance Fund Balance: Shs 860,000    ║ ← From GL
║ Pending Distribution: 7                ║
║ Premium: Shs 126,750                   ║
║ Commission: Shs 653,250                ║
╚════════════════════════════════════════╝

Table Footer: Shs 780,000  ← Doesn't match!
```

**After (Fixed):**
```
╔════════════════════════════════════════╗
║ Total Pending: Shs 780,000             ║ ← Matches table ✓
║ Pending Distribution: 7                ║
║ Premium: Shs 126,750                   ║
║ Commission: Shs 653,250                ║
╚════════════════════════════════════════╝

⚠️ Note: GL Insurance Fund Balance is Shs 860,000,
   while pending distribution totals Shs 780,000.
   The difference (Shs 80,000) may be from already
   distributed loans or manual GL adjustments.
   [Investigate Button]

Table Footer: Shs 780,000  ← Perfect match! ✓
```

### On Investigation Tool:

```
╔══════════════════════════════════════════════╗
║ GL Balance:         Shs 860,000              ║
║ Pending:            Shs 780,000              ║
║ Distributed:        Shs  80,000  ← Found it! ║
║ Difference:         Shs  80,000              ║
╚══════════════════════════════════════════════╝

Transaction Breakdown:
- Loan disbursements:  860,000 CR
- Distributions:        80,000 DR
- Net Balance:         780,000 ✓

Conclusion: The 80,000 represents already-
distributed loans. System is working correctly.
```

---

## 🚨 Rollback Plan

If something goes wrong:

### Quick Rollback:
```bash
# Restore backup
cp app/views/insurance/distribution.php.backup-YYYYMMDD \
   app/views/insurance/distribution.php

# Remove investigation tool
rm investigate_insurance_web.php
```

### Via Git:
```bash
git revert HEAD
git push origin main
# Pull on live server
```

---

## 🐛 Troubleshooting

### Issue: Distribution page shows errors
**Solution:**
```
1. Check PHP error logs
2. Verify $fundBalance and $summary variables exist
3. Check that Session class is available
4. Restore backup if needed
```

### Issue: Investigation tool shows "Access denied"
**Solution:**
```
1. Verify you're logged in
2. Check you have Admin or Treasurer role
3. Review Session::requireAuth() and Session::hasRole()
```

### Issue: Investigation tool shows no data
**Solution:**
```
1. Check database connection
2. Verify account_id = 22 exists in accounts table
3. Check that loans table has data
4. Run SQL queries manually to verify data exists
```

### Issue: Numbers don't match expectations
**Solution:**
```
1. This is what we're investigating!
2. Use the tool to find where 80,000 comes from
3. Review transaction breakdown
4. Check distributed loans
5. Look for opening balance entry
```

---

## 📞 Support Contacts

### Internal Team:
- System Admin: ____________________
- Accountant: ______________________
- IT Support: ______________________

### Documentation:
- README_INSURANCE_INVESTIGATION.md
- QUICK_INVESTIGATION_GUIDE.md
- INSURANCE_80K_INVESTIGATION.md

---

## 📝 Deployment Log

```
Deployment Date: __________
Deployed By: ______________
Server: ___________________

Checklist Status:
[ ] Pre-deployment backup completed
[ ] Files uploaded successfully
[ ] Permissions set correctly
[ ] Distribution page tested
[ ] Investigation tool tested
[ ] Findings documented
[ ] Team notified

Issues Encountered:
_____________________________
_____________________________

Resolution:
_____________________________
_____________________________

Final Status:
[ ] SUCCESS - All working
[ ] PARTIAL - Some issues
[ ] FAILED - Rolled back

Notes:
_____________________________
_____________________________
_____________________________
```

---

## ✅ Success Criteria

Deployment is successful when:

1. ✅ Distribution page loads without errors
2. ✅ Summary cards match table totals
3. ✅ Warning box appears when difference exists
4. ✅ Investigate button is clickable
5. ✅ Investigation tool loads and shows data
6. ✅ You can explain where the 80,000 comes from
7. ✅ Other admins can access and understand the tool
8. ✅ Documentation is accessible to team

---

## 🎉 Completion

Once all steps are complete:

```
[ ] All files deployed
[ ] All tests passed
[ ] 80,000 source identified
[ ] Team informed
[ ] Documentation archived
[ ] This checklist filed

Signed: ____________________
Date: ______________________
```

---

**You're ready to deploy!** 🚀

Follow this checklist step by step, and you'll have a smooth deployment.

---

_Last Updated: <?= date('Y-m-d H:i:s') ?>_
_Version: 1.0_
