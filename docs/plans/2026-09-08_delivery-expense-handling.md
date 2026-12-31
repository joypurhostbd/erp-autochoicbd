# Delivery Run Expense Plan

**Date:** 2026-09-08
**Status:** Draft
**Module:** Accounting → Expenses

---

## Problem

Tenant-এর delivery person মাল ডেলিভারির সময়:
1. নিজের ক্যাশ থেকে গাড়ি ভাড়া দেয় (1000৳)
2. বিভিন্ন কাস্টমারের কাছ থেকে payment collect করে (50৳ + 300৳ + ...)
3. Total collected ≤ vehicle rent হলে বাকি টাকাও নিজের ক্যাশ থেকে দেয়
4. Company পরে পুরো গাড়ি ভাড়া reimburse করে

**Key question:** এই expense ERP-তে কিভাবে record করবে?

---

## Industry Standard Analysis (Research Verified)

### ERP Comparison

| ERP | Workflow | Complexity |
|-----|----------|------------|
| **ERPNext** | Employee Advance → Expense Claim → Payment Entry | ⭐ Best match |
| **Odoo** | Expense (Paid by: Employee) → Reimbursement | Medium |
| **QuickBooks** | Expense + Bill (employee as vendor) | Simple |
| **SAP** | Travel Expense Report (FI-TV) | Overkill |

### Core Accounting Pattern (Universal)

Delivery expense flow-এ ৩টি distinct transaction থাকে:

#### Step 1: Expense Report Submitted (ACCRUAL — no cash movement)
```
Dr. Delivery Expense (P&L)                    1,000৳
Cr. Employee Reimbursement Payable (Liability) 1,000৳
```
- এখানে cash move হয় না
- Company-র employee-র প্রতি obligation create হয়
- MaccPro-তে: Expense create করলে auto voucher হয়

#### Step 2: Cash Collection from Customers (SEPARATE FLOW)
```
Dr. Cash in Hand (with Delivery Person)   800৳
Cr. Accounts Receivable - Customers       800৳
```
- Standard sales receipt — POS/Sales payment flow
- এটা expense-র সাথে কোনো relation নেই

#### Step 3: Reimbursement to Delivery Person
```
Dr. Employee Reimbursement Payable   1,000৳
Cr. Cash / Bank                      1,000৳
```
- Company employee-কে reimburse করে
- Delivery person যদি collection রাখে (offset model):
  - Company শুধু বাকি দেয়: 1,000 - 800 = 200৳
  - Dr. Payable 1,000 / Cr. Cash 200 + Cr. Cash-in-Hand 800

### Key Insight

> **গাড়ি ভাড়া = পুরো 1,000৳ expense। Customer collection = আলগা sales receipt।**
>
> ERPNext-এর Employee Advance → Expense Claim → Payment Entry
> workflow সবচেয়ে কাছের match। কিন্তু MaccPro-তে এত elaborate
> system দরকার নেই — existing expense module যথেষ্ট।
>
> **"Delivery Expense"** category use করা উচিত, "Transportation" না।
> Transportation = inbound freight (COGS). Delivery = outbound/selling expense (P&L).

---

## Current System Analysis

### Existing Expense Module (`app/Modules/Accounting/Models/Expense.php`)
- **Table:** `expenses` — `expense_number`, `expense_title`, `amount`, `category`, `payment_method`, `bank_id`, `payment_account_id`, `payment_status`, `paid_amount`, `due_amount`
- **Categories:** Transportation already seeded (Fuel, vehicle maintenance, delivery costs)
- **Accounting:** `ExpenseAccountingService::postExpense()` — Dr. Expense / Cr. Cash-Bank

### What Already Works ✅
1. **Expense Category** "Transportation" exists with description "Fuel, vehicle maintenance, delivery costs, and travel expenses"
2. **Accounting auto-posting** works — Dr. Expense Account / Cr. Cash Account
3. **Cash Register Session** integration — expenses reduce cash drawer balance
4. **Payment method** supports cash, bank_transfer, mobile banking
5. **Voucher system** — double-entry with LedgerTransaction

### What's Missing ❌
Nothing fundamental! The existing system can handle this scenario. But:

1. **No "Delivery Expense" sub-category** — user must manually select "Transportation" and type details
2. **No link to Sales Order / Customer** — can't trace which delivery run caused the expense
3. **No petty cash advance tracking** — if company advances cash to delivery person, no way to track the advance and settlement

---

## Recommendation: Simplest Solution

### Option A: Use Existing System (Zero Code Changes) ⭐ RECOMMENDED

**How to use it:**
1. Go to **Accounting → Expenses → Create**
2. Title: "Delivery Vehicle Rent - [Date] - [Route/Description]"
3. Category: **Transportation** (already exists)
4. Amount: **1,000৳** (full vehicle rent amount)
5. Payment Method: **Cash**
6. Details: "গাড়ি ভাড়া for delivery to [Customer Names]"
7. **Save** → Auto-creates voucher: Dr. Transportation Expense / Cr. Cash

**Customer collections:** Handled separately through POS/Sales payment flow — no connection needed.

**Reimbursement:** Company pays delivery person 1,000৳ → this is just cash outflow from company perspective, already captured as the expense.

**Accounting result:**
```
P&L: Transportation Expense increases by 1,000৳ ✅
Balance Sheet: Cash decreases by 1,000৳ ✅
Reports: Shows in Operating Expenses ✅
```

---

### Option B: Add Delivery Run Expense Fields (Minor Enhancement)

If the tenant wants to track delivery expenses more specifically:

#### B1. New Expense Category: "Delivery Run Expense"
- Add to `ExpenseCategorySeeder`
- Linked ledger account: DEL_EXP001 (under Operating Expenses)

#### B2. Add optional `sales_order_id` field to expenses table
- Links expense to specific delivery/sales order
- Nullable — backward compatible

#### B3. Add optional `staff_user_id` field
- Tracks which delivery person incurred the expense
- Different from `user_id` (who recorded it) and `created_by` (who entered it)

#### Changes Required:

| # | File | Change | Type |
|---|------|--------|------|
| 1 | `database/seeders/tenant/ExpenseCategorySeeder.php` | Add "Delivery Run Expense" category | Seeder |
| 2 | `database/migrations/tenant/...` | Add `sales_order_id`, `staff_user_id` columns | Migration |
| 3 | `app/Modules/Accounting/Models/Expense.php` | Add new fillable fields + relationships | Model |

**That's it. No new controllers, no new services, no new UI pages.**

The existing Expense create/edit form already has all needed fields. We just add two optional relationship fields.

---

## Accounting Entries (Verified)

### Scenario: Vehicle Rent 1,000৳, Collected 800৳, Personal Cash 200৳

**Step 1: Record Expense (when delivery happens)**
```
Dr. Delivery/Transportation Expense    1,000৳
Cr. Main Cash Account                  1,000৳
```
- Expense = full 1,000৳ (not 800৳ or 200৳)
- This is the cost to the company regardless of who paid

**Step 2: Customer Collections (separate flow)**
```
Dr. Main Cash Account                  800৳
Cr. Accounts Receivable (Customer)     800৳
```
- Standard sales receipt — NOT connected to expense
- Goes through POS/Sales payment module

**Step 3: Reimbursement to Delivery Person (if tracked separately)**
```
If company tracks petty cash advance:
  Dr. Staff Advance (Asset)            1,000৳
  Cr. Main Cash Account                1,000৳

Settlement:
  Dr. Transportation Expense           1,000৳
  Cr. Staff Advance                    1,000৳
```

**P&L Impact:**
- Revenue: unchanged (collections are revenue, not expense offset)
- Expenses: +1,000৳ (Transportation)
- Net Profit: -1,000৳ (correct — this is a real cost)

**Balance Sheet:**
- Assets: Cash -1,000+800 = -200৳ net (if tracked together)
- But typically: Expense -1,000৳ from cash, Collection +800৳ to cash = separate flows

---

## Edge Cases

| # | Case | Handling |
|---|------|----------|
| 1 | Vehicle rent = 0 | Don't create expense |
| 2 | Collected amount > vehicle rent | Collections are revenue, not expense offset — correct as-is |
| 3 | Multiple delivery runs in one day | Create separate expense per run |
| 4 | Delivery person also collects and keeps money | Same pattern — expense is full amount |
| 5 | Company advances cash before delivery | Use petty cash advance pattern (Option B) |
| 6 | Partial reimbursement | Set `payment_status = 'due'`, `paid_amount` < `amount` |

---

## Recommendation

**Start with Option A** (zero code changes). If tenant needs delivery tracking:
- Add "Delivery Run Expense" category (1 seeder change)
- Optionally add `sales_order_id` and `staff_user_id` (migration + model change)

**Do NOT build:**
- Separate "Delivery Expense" module
- Petty cash advance tracking system
- Cash collection reconciliation flow

These add complexity for a feature that works with existing expense module + POS payment flow.

---

## Files Referenced

| File | Purpose |
|------|---------|
| `app/Modules/Accounting/Models/Expense.php` | Expense model |
| `app/Modules/Accounting/Services/ExpenseAccountingService.php` | Auto-posts voucher on expense create |
| `app/Modules/Accounting/Actions/CreateExpenseAction.php` | Expense creation action |
| `app/Modules/Accounting/UI/WEB/Controllers/ExpenseController.php` | Expense CRUD controller |
| `database/seeders/tenant/ExpenseCategorySeeder.php` | Expense categories |
| `database/seeders/tenant/AccountingDataSeeder.php` | Chart of accounts |
