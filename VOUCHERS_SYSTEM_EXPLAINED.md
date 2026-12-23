# Internal Vouchers System - How It Works

## 🎯 What Are Internal Vouchers?

**Internal Vouchers** are formal documents used to record money moving **IN** or **OUT** of the system for internal transactions (not member transactions).

---

## 📋 Two Types of Vouchers:

### 1. **Debit Voucher (Money OUT)**
- Used when paying money out
- Examples:
  - Paying office rent
  - Buying office supplies
  - Paying salaries
  - Bank charges
  - Utilities (electricity, water)
  - Any expense

### 2. **Credit Voucher (Money IN)**
- Used when receiving money
- Examples:
  - Interest earned from bank
  - Donations received
  - Grants received
  - Sale of old equipment
  - Any income

---

## 🔄 Voucher Workflow (4 Stages):

### **Stage 1: DRAFT** 📝
- **Who creates:** Admin or Treasurer
- **What it means:** Voucher is being prepared
- **Can be edited:** Yes
- **Status:** `draft`

### **Stage 2: PENDING** ⏳
- **Who submits:** Admin or Treasurer (same person who created it)
- **What it means:** Sent for approval
- **Can be edited:** No
- **Waiting for:** Chairman/Vice Chairman/Secretary to approve
- **Status:** `pending`

### **Stage 3: APPROVED** ✅
- **Who approves:** Chairman, Vice Chairman, OR Secretary
- **What it means:** Transaction is authorized
- **Can be edited:** No
- **Still needs:** Posting (final step)
- **Status:** `approved`

### **Stage 4: POSTED** 🎉
- **Who posts:** Admin or Treasurer
- **What it means:** Transaction is FINAL and recorded in accounting
- **Creates:** Journal entries in the accounts
- **Can be reversed:** No (permanent)
- **Status:** `posted`

### **Alternative: REJECTED** ❌
- **Who rejects:** Chairman, Vice Chairman, OR Secretary
- **What it means:** Transaction not authorized
- **Can be revised:** Yes (back to draft)
- **Status:** `rejected`

---

## 👥 Who Can Do What:

| Action | Admin | Treasurer | Chairman | Vice Chairman | Secretary | Viewer |
|--------|-------|-----------|----------|---------------|-----------|--------|
| **View vouchers** | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **Create draft** | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **Submit for approval** | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **Approve** | ❌ | ❌ | ✅ | ✅ | ✅ | ❌ |
| **Reject** | ❌ | ❌ | ✅ | ✅ | ✅ | ❌ |
| **Post** | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |

---

## 📊 Example Workflow:

### Example 1: Paying Office Rent

**Step 1: Create Draft** (Treasurer)
- Voucher Type: **Debit** (money out)
- Amount: 500,000 UGX
- Purpose: Office rent for November
- Account: Expenses → Office Rent
- Status: `DRAFT`

**Step 2: Submit** (Treasurer)
- Treasurer reviews and clicks "Submit for Approval"
- Status: `PENDING`
- Notification sent to Chairman/Vice Chairman/Secretary

**Step 3: Approve** (Chairman)
- Chairman reviews the voucher
- Chairman clicks "Approve"
- Status: `APPROVED`
- Notification sent back to Treasurer

**Step 4: Post** (Treasurer)
- Treasurer clicks "Post"
- System creates journal entries:
  - Debit: Office Rent Expense (500,000)
  - Credit: Bank Account (500,000)
- Status: `POSTED`
- Money is officially recorded as spent

---

### Example 2: Interest Earned from Bank

**Step 1: Create Draft** (Admin)
- Voucher Type: **Credit** (money in)
- Amount: 50,000 UGX
- Purpose: Bank interest for November
- Account: Income → Bank Interest
- Status: `DRAFT`

**Step 2: Submit** (Admin)
- Admin clicks "Submit for Approval"
- Status: `PENDING`

**Step 3: Approve** (Secretary)
- Secretary reviews and approves
- Status: `APPROVED`

**Step 4: Post** (Admin)
- Admin clicks "Post"
- System creates journal entries:
  - Debit: Bank Account (50,000)
  - Credit: Bank Interest Income (50,000)
- Status: `POSTED`
- Money is officially recorded as received

---

## 🔐 Security & Control Features:

### ✅ Maker-Checker Principle
- **Maker:** Admin/Treasurer creates the voucher
- **Checker:** Chairman/Vice Chairman/Secretary approves
- **No one can approve their own voucher**

### ✅ Audit Trail
- System tracks:
  - Who created the voucher
  - When it was created
  - Who approved it
  - When it was approved
  - Who posted it
  - When it was posted
- Cannot be deleted or modified after posting

### ✅ Notifications
- When submitted → Approvers get notified
- When approved → Creator gets notified
- When rejected → Creator gets notified with reason

---

## 📁 Database Tables:

### `internal_vouchers` table
- `id` - Unique voucher ID
- `voucher_number` - e.g., IVD-000001, IVC-000001
- `voucher_type` - 'debit' or 'credit'
- `voucher_date` - Date of transaction
- `amount` - Amount in UGX
- `narration` - Description/purpose
- `status` - draft/pending/approved/posted/rejected
- `recorded_by` - User ID who created it
- `approved_by` - User ID who approved it
- `posted_by` - User ID who posted it
- `primary_account_id` - Main account affected
- `expense_category_id` - Category (for expenses)
- `created_at`, `updated_at` - Timestamps

---

## 🎯 Use Cases:

### When to Use **Debit Vouchers** (Money OUT):
1. Paying rent
2. Buying office supplies
3. Paying salaries
4. Bank charges
5. Utilities
6. Repairs & maintenance
7. Transport costs
8. Any expense

### When to Use **Credit Vouchers** (Money IN):
1. Bank interest earned
2. Donations received
3. Grants received
4. Sale of old equipment
5. Miscellaneous income

---

## ⚠️ Important Rules:

1. **Cannot approve own voucher** - Maker-checker separation
2. **Cannot edit after submission** - Must reject and create new
3. **Cannot delete posted vouchers** - Permanent record
4. **Admin cannot approve** - Only Chairman/Vice Chairman/Secretary
5. **Must have approval before posting** - Two-step process

---

## 📱 Where to Find It:

**In the system:**
- Navigate to: **Finance → Internal Vouchers**
- Or: **Dashboard → Internal Vouchers**

---

## 🔍 How to Check Voucher Status:

Run the SQL script: `CHECK_VOUCHERS_SYSTEM.sql`

This shows:
- All vouchers with their status
- Who created/approved/posted each voucher
- Totals by status and type
- Complete audit trail

---

**Summary:** Vouchers are formal documents for recording internal money movements with proper approval workflow and audit trail for accountability and control.
