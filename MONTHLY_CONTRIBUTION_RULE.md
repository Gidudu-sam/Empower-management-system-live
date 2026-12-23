# Combined Monthly Contribution + Time-Based Status System

## Overview
Empower SACCO uses a **combined** system to automatically track member activity status:
1. **Monthly contributions** (UGX 20,000/month) for Active status
2. **Time-based inactivity** (6+ months without deposits) for Inactive status

---

## Status Rules

### ✅ **ACTIVE Member**
- **Requirement:** Must deposit **at least UGX 20,000** within the current calendar month
- **Reset:** Status is recalculated at the beginning of each new month
- **Automatic:** Any member who meets this requirement is Active

### ⚠️ **DORMANT Member**
- **Trigger:** Deposited less than UGX 20,000 this month BUT has made a deposit within the last 6 months
- **Automatic Recovery:** Once they deposit UGX 20,000+ in any month, they become Active
- **Fresh Start:** Each month starts at UGX 0 - previous months don't count towards the UGX 20,000

### ❌ **INACTIVE Member**
- **Trigger:** **No deposits for 6+ months** (automatically)
- **Completely Disengaged:** These members haven't contributed for half a year
- **Recovery:** Once they make ANY deposit, they move to Dormant (or Active if UGX 20,000+)

### 📊 **NEVER CONTRIBUTED**
- **Definition:** New members who have zero deposits ever
- **Display:** Shows as a separate filter/count in dashboard
- **Status:** These members show as Dormant (or Inactive after 6 months)

---

## Dashboard Filters

The member dashboard provides 5 filter options:

1. **All Members** - Show everyone
2. **Active Members** - Deposited UGX 20,000+ this month
3. **Dormant Members** - Deposited less than UGX 20,000 this month but within last 6 months
4. **Inactive Members** - No deposits for 6+ months
5. **Never Contributed** - Zero deposits ever (lifetime)

---

## System Logic

```plaintext
IF no_deposits_for_6_months
    STATUS = INACTIVE
ELSE IF monthly_savings_deposits >= 20,000 UGX
    STATUS = ACTIVE
ELSE
    STATUS = DORMANT
```

**Priority Order:**
1. First check: 6+ months without deposit? → INACTIVE
2. Then check: UGX 20,000+ this month? → ACTIVE
3. Otherwise: → DORMANT

### Calculation Window:
- **Start:** 1st day of the calendar month at 00:00:00
- **End:** Last day of the calendar month at 23:59:59
- **Reset:** Automatically resets on the 1st of each new month

### Important Notes:
- ✅ Only deposits from the **CURRENT MONTH** count
- ❌ Historical deposits from previous months **DO NOT** count
- ✅ Multiple small deposits can add up to UGX 20,000
- ✅ One large deposit of UGX 20,000+ qualifies immediately
- ✅ Status updates automatically when deposits are recorded

---

## Examples

### Example 1: Active Member
**Member:** John Doe  
**January Deposits:**
- Jan 5: UGX 10,000
- Jan 15: UGX 8,000
- Jan 25: UGX 5,000
- **Total:** UGX 23,000

**Status:** ✅ **ACTIVE** (exceeded UGX 20,000)

---

### Example 2: Dormant Member
**Member:** Jane Smith  
**January Deposits:**
- Jan 10: UGX 5,000
- Jan 20: UGX 7,000
- **Total:** UGX 12,000

**Status:** ⚠️ **DORMANT** (less than UGX 20,000)

---

### Example 3: Recovery to Active
**Member:** Jane Smith  
**February Deposits:**
- Feb 3: UGX 15,000
- Feb 12: UGX 10,000
- **Total:** UGX 25,000

**Status:** ✅ **ACTIVE** (automatically restored)

---

### Example 4: Inactive Member
**Member:** Bob Johnson  
**Last Deposit:** July 15, 2024  
**Current Date:** February 1, 2025  
**Months Since Deposit:** 7 months

**Status:** ❌ **INACTIVE** (no deposits for 6+ months)

---

### Example 5: Recovery from Inactive
**Member:** Bob Johnson  
**February Deposits:**
- Feb 10: UGX 5,000
- **Total:** UGX 5,000

**Status:** ⚠️ **DORMANT** (made a deposit, but less than UGX 20,000 this month)

If he deposits UGX 15,000+ more in February: → ✅ **ACTIVE**

---

### Example 6: Fresh Month Reset
**Member:** John Doe  
**February Deposits:**
- Feb 2: UGX 3,000
- **Total:** UGX 3,000

**Status:** ⚠️ **DORMANT** (new month, January's UGX 23,000 doesn't count)

---

## Technical Implementation

### Database Query (This Month's Contributions)
```sql
SELECT COALESCE(SUM(amount), 0) AS total_this_month
FROM savings
WHERE member_id = ?
  AND transaction_type = 'deposit'
  AND YEAR(transaction_date) = YEAR(CURDATE())
  AND MONTH(transaction_date) = MONTH(CURDATE())
```

### Status Sync Function
The system automatically runs `syncDormantStatus()` on:
- Dashboard load
- Member list page load
- After recording deposits
- Background cron job (if configured)

### Manual Override
Admins can manually set a member's status to prevent automatic changes:
- Set `status_source = 'manual'` in database
- Member will keep that status regardless of contributions
- Useful for special cases (medical leave, travel, etc.)

---

## Benefits

### For Members:
- ✅ Clear, simple rule: UGX 20,000/month
- ✅ Immediate feedback on status
- ✅ Fresh start every month
- ✅ Multiple deposits count towards total

### For Management:
- ✅ Automatic tracking - no manual work
- ✅ Real-time dashboard insights
- ✅ Easy identification of inactive members
- ✅ Encourage regular monthly participation

### For System:
- ✅ Efficient SQL queries (current month only)
- ✅ Automatic status updates
- ✅ Audit trail in activity logs
- ✅ No complex date math

---

## Deployment

### Files Modified:
1. **app/models/MemberModel.php** - New syncDormantStatus() logic
2. **fix_dormant_members.php** - Updated to use monthly contribution rule

### To Deploy:
1. Upload modified `MemberModel.php`
2. Run `fix_dormant_members.php` once to sync all existing members
3. Status will auto-update going forward

### No Database Changes Required
The existing `members` table structure already supports this logic.

---

## Testing

### Test Case 1: New Member
1. Create new member (automatically Dormant)
2. Record deposit of UGX 20,000
3. Check status → Should be Active

### Test Case 2: Month Rollover
1. Active member in January
2. Wait until February 1st (or change system date)
3. Check status → Should be Dormant (new month, UGX 0)

### Test Case 3: Multiple Deposits
1. Member deposits UGX 5,000 on 5th
2. Status → Dormant
3. Member deposits UGX 15,000 on 15th
4. Status → Active (total now UGX 20,000)

### Test Case 4: Never Contributed Filter
1. Create member, don't record any deposits
2. Check "Never Contributed" filter
3. Member should appear in that list

---

## FAQ

**Q: What if a member deposits UGX 50,000 one month?**  
A: They're Active that month. Next month resets to UGX 0.

**Q: Do withdrawals affect status?**  
A: No. Only deposits count towards the UGX 20,000 threshold.

**Q: What about share purchases?**  
A: Only savings deposits count. Shares are separate.

**Q: Can admins manually change status?**  
A: Yes, but only if they set `status_source = 'manual'`. Otherwise it auto-updates.

**Q: What happens on the 1st of each month?**  
A: Everyone starts fresh. Previous contributions don't carry over.

**Q: How do I see who needs to contribute?**  
A: Use the "Dormant Members" filter to see who hasn't reached UGX 20,000 this month.

---

## Version History

**Version 2.0** (Current)
- Monthly contribution-based system (UGX 20,000/month)
- Calendar month reset
- Never Contributed tracking

**Version 1.0** (Deprecated)
- Time-based system (60/180 days)
- Replaced by monthly contribution rule

---

**Implementation Date:** January 2025  
**Status:** ACTIVE  
**Threshold:** UGX 20,000 per calendar month
