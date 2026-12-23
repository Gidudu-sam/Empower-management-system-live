# Empower Investment Club - Member Activity Filter

## Official Classification System
**Version:** Final (January 2025)

---

## 1. Member Status Classification

### ✅ **ACTIVE**
Deposited **UGX 20,000 or more during the current calendar month**.

**Characteristics:**
- Meeting monthly contribution target
- Fully engaged with Empower
- Current on participation

---

### ⚠️ **DORMANT**
Deposited **less than UGX 20,000 this month** but has made **at least one deposit within the last six months**.

**Characteristics:**
- Temporarily missed monthly target
- Still engaged (deposited recently)
- May need follow-up reminder

---

### ❌ **INACTIVE**
**Has not made any deposit in the last six months or longer.**

**Characteristics:**
- Completely disengaged from Empower
- No recent activity (6+ months)
- May have dropped out
- Includes members who have **never deposited**

---

## 2. Dashboard Filters

The members' dashboard provides these filters:

| Filter | Description |
|--------|-------------|
| **All Members** | Show all members regardless of status |
| **Active Members** | UGX 20,000+ this month |
| **Dormant Members** | Missed monthly target but deposited within 6 months |
| **Inactive Members** | No deposits for 6+ months |
| **Never Deposited** | Subset of Inactive: zero lifetime deposits |

---

## 3. Automatic Classification Logic

```javascript
if (monthlyDeposits >= 20000) {
    status = "ACTIVE";
} 
else if (lastDepositDate >= sixMonthsAgo) {
    status = "DORMANT";
} 
else {
    status = "INACTIVE";
}
```

**Decision Tree:**
```
START
  │
  ├─► Monthly deposits >= UGX 20,000? 
  │    YES → ACTIVE ✅
  │    NO ↓
  │
  ├─► Last deposit within 6 months?
  │    YES → DORMANT ⚠️
  │    NO → INACTIVE ❌
```

---

## 4. Important System Requirements

### ✅ **Transaction Types**
- **USE:** Actual savings deposit transactions ONLY
- **DO NOT USE:**
  - Loan repayments
  - Interest payments
  - Penalties
  - Fees
  - Share purchases
  - Any other account transactions

### 📅 **Time Periods**

#### Monthly Calculation:
- **Start:** 1st day of current calendar month at 00:00:00
- **End:** Last day of current calendar month at 23:59:59
- **Resets:** Automatically on 1st of new month

#### Six-Month Test:
- **Use:** Exact rolling six-month period from today's date
- **Example:** If today is February 1, 2025, six months ago is August 1, 2024
- **Boundary:** A deposit **exactly** six months ago qualifies as Dormant (not Inactive)
- **Calculation:** `date('Y-m-d', strtotime('-6 months'))`

### 🔄 **Automatic Updates**
1. Status updates automatically when deposits are recorded
2. Status recalculates when new month begins
3. Background sync runs on dashboard/member list page loads
4. Manual sync can be triggered by admin

### 📊 **Display Requirements**
Each member record should display:
- Current status badge (Active/Dormant/Inactive)
- Last deposit date
- Total deposits for current month
- Days/months since last deposit (for Dormant/Inactive)

---

## 5. Dashboard Summary Cards

```
┌─────────────────────────────────────┐
│ Active members                      │
│ ##                                  │
│ UGX 20,000+ this month              │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ Dormant members                     │
│ ##                                  │
│ Missed monthly target               │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ Inactive members                    │
│ ##                                  │
│ No deposits for 6+ months           │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ Never deposited                     │
│ ##                                  │
│ No recorded savings deposits        │
└─────────────────────────────────────┘
```

---

## 6. Examples

### Example 1: Active Member ✅
**Member:** Alice Johnson  
**February 2025 Deposits:**
- Feb 5: UGX 10,000
- Feb 12: UGX 8,000
- Feb 20: UGX 5,000
- **Total This Month:** UGX 23,000

**Classification:** **ACTIVE** (met UGX 20,000 threshold)

---

### Example 2: Dormant Member ⚠️
**Member:** Bob Smith  
**February 2025 Deposits:** UGX 5,000  
**Last Deposit:** January 25, 2025 (12 days ago)

**Classification:** **DORMANT** (missed monthly target but deposited within 6 months)

---

### Example 3: Inactive Member (Recent Disengagement) ❌
**Member:** Carol White  
**Last Deposit:** July 20, 2024  
**Current Date:** February 1, 2025  
**Time Since Last Deposit:** 6 months, 12 days

**Classification:** **INACTIVE** (no deposits for 6+ months)

---

### Example 4: Inactive Member (Never Deposited) ❌
**Member:** David Brown  
**Join Date:** May 15, 2024  
**Total Lifetime Deposits:** UGX 0

**Classification:** **INACTIVE** (never deposited)  
**Also appears in:** "Never Deposited" filter

---

### Example 5: Exact Six-Month Boundary ⚠️
**Member:** Emma Davis  
**Last Deposit:** August 1, 2024  
**Current Date:** February 1, 2025  
**Time Since Last Deposit:** Exactly 6 months

**Classification:** **DORMANT** (deposit exactly 6 months ago qualifies as within 6 months)

---

### Example 6: Month Rollover
**Member:** Frank Wilson  
**January 2025:** UGX 25,000 (was Active)  
**February 2025:** UGX 0  
**Current Date:** February 15, 2025

**Classification:** **DORMANT** (new month reset, but deposited within 6 months)

---

## 7. Technical Implementation

### Database Queries

#### Check This Month's Deposits:
```sql
SELECT COALESCE(SUM(amount), 0) AS total_this_month
FROM savings
WHERE member_id = ?
  AND transaction_type = 'deposit'
  AND YEAR(transaction_date) = YEAR(CURDATE())
  AND MONTH(transaction_date) = MONTH(CURDATE())
```

#### Check Last Deposit Date:
```sql
SELECT MAX(transaction_date) AS last_deposit
FROM savings
WHERE member_id = ?
  AND transaction_type = 'deposit'
```

#### Count Never Deposited:
```sql
SELECT COUNT(DISTINCT m.id)
FROM members m
LEFT JOIN savings s ON s.member_id = m.id AND s.transaction_type = 'deposit'
WHERE s.id IS NULL
```

### PHP Implementation:
```php
$MONTHLY_THRESHOLD = 20000; // UGX 20,000
$sixMonthsAgo = date('Y-m-d', strtotime('-6 months'));

if ($monthlyDeposits >= $MONTHLY_THRESHOLD) {
    $status = 'active';
} elseif ($lastDepositDate && $lastDepositDate >= $sixMonthsAgo) {
    $status = 'dormant';
} else {
    $status = 'inactive';
}
```

---

## 8. Benefits of This System

### Clear Member Segmentation:
- **Active:** Currently participating
- **Dormant:** Temporarily disengaged (recoverable)
- **Inactive:** Long-term disengaged (needs intervention)

### Actionable Insights:
- Identify members who need reminders (Dormant)
- Identify members at risk of dropping out (Inactive)
- Track engagement trends month-over-month

### Automated Tracking:
- No manual status updates required
- Real-time classification
- Historical trend analysis possible

---

## 9. Business Rules

### Manual Status Override:
- Admins can manually set status (set `status_source = 'manual'`)
- Manual status persists until changed back to automatic
- Use for special cases: medical leave, travel, suspended, etc.

### New Member Grace Period:
- **NO** grace period
- New members start as Inactive if no deposits
- Become Dormant on first deposit (if < UGX 20,000)
- Become Active when UGX 20,000+ deposited in any month

### Reactivation:
- **From Inactive → Dormant:** Make any deposit
- **From Dormant → Active:** Deposit UGX 20,000+ in current month
- **From Active → Dormant:** Automatic at month start if new month contributions < UGX 20,000

---

## 10. Testing Checklist

- [ ] Active member deposits UGX 20,000+ → Status = Active
- [ ] Active member deposits UGX 10,000 → Status = Active (same month)
- [ ] New month starts → Active member with UGX 0 → Status = Dormant (if deposited within 6 months)
- [ ] Member hasn't deposited in 6 months → Status = Inactive
- [ ] Inactive member makes any deposit → Status changes to Dormant or Active
- [ ] Never deposited member appears in both Inactive and Never Deposited filters
- [ ] Exact 6-month boundary deposit → Status = Dormant (not Inactive)
- [ ] Dashboard summary cards show correct counts
- [ ] Member list shows last deposit date and current month total
- [ ] Filter switches work correctly

---

## 11. Deployment

### Files to Upload:
```
app/models/MemberModel.php
```

### Post-Deployment:
1. Run `fix_dormant_members.php` to sync all existing members
2. Verify dashboard summary shows correct counts
3. Test each filter
4. Confirm status updates when deposit is recorded

---

## 12. FAQ

**Q: Does a loan repayment count towards the UGX 20,000?**  
A: No. Only savings deposits from the `savings` table with `transaction_type = 'deposit'`.

**Q: If I deposit UGX 25,000 in January, does the extra UGX 5,000 carry over to February?**  
A: No. Each month resets to UGX 0.

**Q: Can a member go from Active to Inactive in one month?**  
A: No. They would go Active → Dormant (at month start) → Inactive (after 6 months without deposits).

**Q: What if a member deposits UGX 50,000 once every 6 months?**  
A: They would be Active in the month they deposit, then Dormant for the next 5 months, then Inactive if no deposit in month 7.

**Q: How often does the system recalculate status?**  
A: Automatically when: (1) deposit is recorded, (2) dashboard loads, (3) member list loads. Can also run manual sync.

---

## Summary

Empower Investment Club now has a **clear, automated member engagement monitoring system** that:

✅ Distinguishes active participants from temporarily disengaged members  
✅ Identifies completely disengaged members who need intervention  
✅ Uses exact rolling time periods for fairness  
✅ Counts only actual savings deposits (not other transactions)  
✅ Resets monthly to encourage regular participation  
✅ Provides actionable dashboard insights  

**This system helps Empower maintain member engagement and identify those who need support or follow-up.**

---

**Implementation Date:** January 2025  
**Status:** FINAL  
**Monthly Threshold:** UGX 20,000  
**Inactive Period:** 6 months (exact rolling)
