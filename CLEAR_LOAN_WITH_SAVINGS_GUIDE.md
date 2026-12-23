# How to Clear a Member's Loan Using Their Savings

## ❌ WRONG WAY: Using Internal Vouchers
**DO NOT use Internal Vouchers** for this! 

Internal Vouchers are for:
- Office expenses (rent, supplies)
- Organizational income (bank interest, donations)
- **NOT for member transactions**

---

## ✅ CORRECT WAY: Record Loan Payment with "Savings Deduction"

### **Step-by-Step Process:**

### **Step 1: Navigate to the Loan**
1. Go to **Loans** menu
2. Search for the member's loan
3. Click on the loan to view details

### **Step 2: Record Payment**
1. Click **"Record Payment"** button
2. Fill in the payment form:

**Payment Details:**
- **Payment Method:** Select **"Savings Deduction"** or **"Internal Transfer"**
- **Amount:** Enter the amount to deduct
- **Payment Date:** Select date
- **Reference:** Enter reference (e.g., "Savings deduction per member request")
- **Notes:** "Member requested to use savings to clear loan"

### **Step 3: System Automatically:**
- ✅ Deducts from member's savings balance
- ✅ Credits the loan payment
- ✅ Reduces loan outstanding balance
- ✅ Creates proper accounting entries
- ✅ Updates both savings and loan records

---

## 📊 What Happens in the Background:

### **Accounting Entries Created:**

**Debit:**
- Member's Savings Account (reduces their savings)

**Credit:**
- Loan Receivable Account (reduces outstanding loan)

### **Member Records Updated:**
- Savings balance decreased
- Loan outstanding decreased
- Payment history recorded
- Both transactions linked

---

## 🎯 Example Scenario:

**Member:** John Doe (EMP0100)
**Loan Outstanding:** 500,000 UGX
**Savings Balance:** 600,000 UGX
**Member Request:** Use 500,000 from savings to clear loan

### **Process:**
1. Go to John's loan (LNS-000050)
2. Click "Record Payment"
3. Enter:
   - Payment Method: **Savings Deduction**
   - Amount: **500,000**
   - Date: Today
   - Reference: "Savings deduction - member request"
4. Click "Save Payment"

### **Result:**
- John's savings: 600,000 → **100,000** (reduced by 500,000)
- John's loan: 500,000 → **0** (fully cleared)
- Loan status: **COMPLETED**

---

## ⚠️ Important Checks Before Processing:

### ✅ **1. Verify Member Has Enough Savings**
```sql
SELECT 
    m.member_number,
    m.full_name,
    ms.balance AS savings_balance,
    l.outstanding AS loan_outstanding
FROM members m
JOIN member_savings ms ON m.id = ms.member_id
JOIN loans l ON m.id = l.member_id
WHERE m.member_number = 'EMP0100';
```

### ✅ **2. Get Member's Written Request**
- Member should sign a form requesting savings deduction
- Keep this form in member's file
- Document in system notes

### ✅ **3. Check Club Policy**
- Does your club allow savings to clear loans?
- Any minimum savings balance required?
- Any penalties or restrictions?

---

## 📝 Payment Methods Available:

Typical payment methods in the system:
1. **Cash** - Physical cash payment
2. **Mobile Money** - Airtel/MTN
3. **Bank Transfer** - Direct bank transfer
4. **Cheque** - Cheque payment
5. **Savings Deduction** ✅ ← **Use this one!**
6. **Internal Transfer** ✅ ← **Or this one!**

---

## 🔐 Who Can Process This:

**Authorized Users:**
- Admin
- Treasurer
- Loan Officer (if role exists)

**NOT authorized:**
- Viewer
- Portal users
- Chairman (unless also admin/treasurer)

---

## 📋 Documentation Required:

### **Member's Request Form Should Include:**
- Member name and number
- Loan number
- Amount to deduct from savings
- Confirmation that member understands:
  - Savings will be reduced
  - Cannot be reversed
  - Any implications
- Member's signature
- Date
- Witness signature (optional)

---

## 🚫 When NOT to Use Savings Deduction:

**Don't allow if:**
1. Member's savings balance is less than loan outstanding
2. Member has not given written consent
3. Club policy prohibits it
4. Savings are already pledged/locked
5. Member has other pending obligations

---

## 💡 Alternative: Partial Payment from Savings

**If savings < loan outstanding:**

**Example:**
- Loan: 500,000
- Savings: 300,000

**Process:**
1. Use 300,000 from savings (partial payment)
2. Member pays remaining 200,000 by other method
3. Two separate payment records

---

## 🔄 Reverse/Correction Process:

**If mistake made:**
1. **Cannot delete posted payments**
2. Must create **reversal payment** (negative amount)
3. Requires supervisor approval
4. Document the reason clearly

---

## ✅ Best Practices:

1. **Always get written consent** from member
2. **Verify balances** before processing
3. **Document the transaction** in notes
4. **Issue receipt** to member
5. **Keep copy of request form** in member file
6. **Follow club policy** on savings usage

---

## 📊 SQL to Check Member's Situation:

```sql
-- Check if member can clear loan with savings
SELECT 
    m.member_number,
    m.full_name,
    FORMAT(ms.balance, 0) AS savings_balance,
    l.loan_number,
    FORMAT(l.outstanding, 0) AS loan_outstanding,
    CASE 
        WHEN ms.balance >= l.outstanding 
        THEN '✅ Can clear loan with savings'
        ELSE CONCAT('❌ Short by ', FORMAT(l.outstanding - ms.balance, 0))
    END AS can_clear
FROM members m
JOIN member_savings ms ON m.id = ms.member_id
JOIN loans l ON m.id = l.member_id
WHERE m.member_number = 'EMP0100'  -- Change member number
  AND l.status IN ('active', 'overdue');
```

---

## 🎯 Summary:

**DO:**
- ✅ Use "Record Payment" with "Savings Deduction" method
- ✅ Get written member consent
- ✅ Verify savings balance first
- ✅ Document everything

**DON'T:**
- ❌ Use Internal Vouchers (wrong tool)
- ❌ Process without member consent
- ❌ Exceed available savings balance
- ❌ Skip documentation

---

**The system will handle all accounting automatically when you use the correct payment method!**
