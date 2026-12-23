# Member Status Auto-Tracking Policy

## Overview
The system automatically tracks and updates member status based on their deposit activity. Status can be automatically set by the system OR manually overridden by an administrator.

---

## Status Definitions

### 🟢 **ACTIVE**
Member is currently participating and meeting minimum requirements.

**Criteria (must meet ONE of these per month):**
- Made **2 or more deposits** in the month, OR
- Made **at least 1 deposit of 40,000 UGX or more** in the month

**Examples:**
- ✅ John deposits 10K + 15K = 2 deposits → **Active**
- ✅ Jane deposits 50K once → **Active** (≥40K)
- ❌ Mary deposits 20K once → **Not active criteria** (only 1 deposit, less than 40K)

---

### 💤 **DORMANT**
Member hasn't been saving regularly but hasn't been gone long enough to be inactive.

**Automatic Status Change To Dormant:**
- Member hasn't met **Active criteria** for 2-5 months

**What This Means:**
- Member can still access their account
- Can make deposits/withdrawals anytime
- Will automatically return to **Active** when they meet criteria again
- Appears in "Dormant Members" list for follow-up

---

### ❌ **INACTIVE**
Member has completely stopped participating or has been manually deactivated.

**Automatic Status Change To Inactive:**
- **No deposits at all for 6+ months** (not even small ones)

**Manual Status Change To Inactive:**
- Administrator can manually set any member to inactive anytime
- Use cases: Member resigned, suspended, deceased, requested termination

**What This Means:**
- Member flagged as no longer active
- Shows in "Inactive Members" count
- Can be reactivated by administrator if they return

---

## Status Tracking Timeline Examples

### Example 1: Regular Active Member
```
Jan 2026: Deposits 25K + 30K (2 deposits)         → Active
Feb 2026: Deposits 50K (≥40K)                      → Active
Mar 2026: Deposits 15K + 20K + 10K (3 deposits)   → Active
Apr 2026: No deposits                             → Dormant (1 month)
May 2026: Deposits 45K                            → Active (restored)
```

### Example 2: Gradually Inactive Member
```
Jan 2026: Deposits 25K + 30K                      → Active
Feb 2026: Deposits 15K (only 1, <40K)             → Dormant (1 month)
Mar 2026: No deposits                             → Dormant (2 months)
Apr 2026: No deposits                             → Dormant (3 months)
May 2026: No deposits                             → Dormant (4 months)
Jun 2026: No deposits                             → Dormant (5 months)
Jul 2026: No deposits                             → Inactive (6 months)
```

### Example 3: Manual Override Protection
```
Jan 2026: Active member deposits regularly        → Active
Feb 2026: Admin manually sets to Inactive         → Inactive (manual)
Mar 2026: Member deposits 50K                     → Still Inactive (protected)
Apr 2026: Member deposits 100K                    → Still Inactive (protected)
         (Admin must manually reactivate)
```

---

## Technical Implementation

### How It Works
1. **Dashboard loads** → `syncDormantStatus()` runs automatically
2. System checks **each member** with `status_source = 'automatic'`
3. Calculates status based on deposit history
4. Updates status if changed
5. Logs the change in activity logs

### Status Protection
- Members with `status_source = 'manual'` are **NEVER auto-changed**
- This protects administrator decisions from being overwritten
- Only admin can change manually-set statuses

### Data Sources
- Checks `savings` table for deposits
- Uses `transaction_type = 'deposit'`
- Counts deposits per month
- Checks deposit amounts (credit column)

---

## Admin Actions

### Manual Status Changes
Administrators can manually set any member to any status:
1. Go to **Members → View Member**
2. Click **"Change Status"**
3. Select: Active / Dormant / Inactive
4. Submit

**Result:**
- Status is set immediately
- `status_source = 'manual'`
- System will NEVER auto-change it again
- Protected from automatic updates

### When to Manually Override

**Set to Inactive manually when:**
- ✅ Member officially resigned
- ✅ Member deceased
- ✅ Member suspended for violations
- ✅ Member requested termination
- ✅ Member moved away permanently

**Set to Active manually when:**
- ✅ Reactivating a returning member
- ✅ Correcting an incorrect auto-status
- ✅ New member who needs time to start saving

---

## Reports & Monitoring

### Dashboard Counts
- **Total Members** - All members regardless of status
- **Active Members** - Currently meeting criteria
- **Dormant Members** - Not meeting criteria for 2-5 months
- **Inactive Members** - 6+ months no deposits OR manually set

### Member Lists
- Filter members by status in Members page
- See last deposit date
- Track deposit patterns
- Identify members needing follow-up

---

## Benefits of This System

✅ **Automatic Tracking** - No manual status updates needed for most cases
✅ **Clear Criteria** - Easy to understand: 2 deposits or 40K per month
✅ **Fair Grace Period** - 6 months before inactive (plenty of time)
✅ **Protected Overrides** - Admin decisions are never auto-changed
✅ **Real-time Updates** - Status recalculated on every dashboard load
✅ **Activity Logs** - All auto-changes are logged for audit trail
✅ **Flexible** - Can be both automatic AND manual

---

## Policy Settings

### Current Settings
- **Active Criteria:** 2+ deposits/month OR 1 deposit ≥40,000 UGX
- **Dormant Threshold:** 2-5 months without meeting active criteria
- **Inactive Threshold:** 6+ months without ANY deposits

### Adjusting the Policy
If you want to change these thresholds in the future, the logic is in:
- File: `app/models/MemberModel.php`
- Method: `syncDormantStatus()`
- Lines defining: 2 deposits, 40,000 UGX amount, 6 months inactive

---

## Frequently Asked Questions

**Q: What if a member deposits 39K once a month?**
A: They become Dormant (doesn't meet either criterion: not 2 deposits, not ≥40K)

**Q: Can a member go straight from Active to Inactive?**
A: Yes, if they suddenly stop depositing for 6 months

**Q: What happens to inactive members' money?**
A: Their accounts remain intact. They can be reactivated to access funds.

**Q: Does withdrawal count as activity?**
A: No, only DEPOSITS count for status tracking

**Q: What about loan payments?**
A: Loan repayments don't count - only direct savings deposits

**Q: Can inactive members still borrow?**
A: That depends on your loan policy settings (separate from status)

---

## Testing the System

### To verify it's working:
1. Check dashboard member counts
2. View activity logs for auto-sync entries
3. Manually check a dormant member's deposit history
4. Try manually setting a status and verify it stays protected

### Expected Behavior:
- Dashboard loads → Status syncs automatically
- Members move between statuses based on activity
- Manual overrides stay protected
- Activity logs show all auto-changes

---

**Last Updated:** December 2024
**Policy Version:** 2.0 (Auto-tracking with 40K threshold)
