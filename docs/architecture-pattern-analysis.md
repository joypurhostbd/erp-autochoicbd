# MaccPro ERP — Architecture Pattern Analysis Report

**Date**: 2026-09-20  
**Project**: MaccPro ERP (Laravel 12 Modular Monolith)  
**Author**: AI Code Audit

---

## ১. প্রোজেক্টের প্রধান প্যাটার্ন: `Controller → Action → DTO → Repository → Model`

প্রোজেক্টটি একটি **লারাভেল মডুলার মনোলিথ**, ১৩টি মডিউল, `stancl/tenancy` দিয়ে মাল্টি-টেনেন্ট। মূল আর্কিটেকচার লেয়ার সিকোয়েন্সটি হলো:

```
Controller (UI) → Action (লোজিক) → DTO (ডাটা) → Repository (ডাটাবেজ) → Model (ইলোকোয়েন্ট)
```

এক্সাম্পল — `ExpenseController@store`:
```
POST /expenses → CreateExpenseAction::make()->asController($request)
  → CreateExpenseDto থেকে ডাটা নেয়
  → AccountingRepositoryInterface->createExpense($data)
  → Expense::create($data)
```

---

## ২. প্যাটার্ন কোথায় ফলো করা হচ্ছে ✅

### মডিউলগুলো যেগুলো পুরোপুরি প্যাটার্ন ফলো করে:

- **Accounting** — `ExpenseController` → `CreateExpenseAction` → `CreateExpenseDto` → `AccountingRepository` → `Expense`
- **Banking** — `BankController` → `Action` → `DTO` → `Repository` → `Model`
- **CRM** — `CustomerController` → `Action` → `DTO` → `Repository` → `Model`
- **HR** — `EmployeeController` → `Action` → `DTO` → `Repository` → `Model`
- **Product** — `ProductController` → `Action` → `DTO` → `Repository` → `Model`
- **Purchase** — `PurchaseOrderController` → `Action` → `DTO` → `Repository` → `Model`
- **Sales** — `SalesOrderController` → `Action` → `DTO` → `Repository` → `Model`

### Action বেস ক্লাস (`App\Ship\Abstracts\Actions\Action`):

- `make()` দিয়ে ডিপেন্ডেন্সি ইনজেকশন
- `asController()` — রিকোয়েস্ট থেকে অটোমেটিক DTO + ভ্যালিডেশন রেজোলভ করে
- `run(DTO)` — ট্রানজ্যাকশন-ভিত্তিক লোজিক
- `htmlResponse()` / `jsonResponse()` — রেসপন্স ফরম্যাটিং
- ভ্যালিডেশন `rules()` মেথডে

### ডাটা ফ্লো:

- DTO → Repository Interface → Repository Implementation → Model
- Contracts (Interface) আছে — টেস্টযোগ্য

---

## ৩. প্যাটার্ন কোথায় ভেদ ঘটছে (বাইপাস) ⚠️

### ক) Controller-এ সরাসরি মডেল কল (`::find`, `::query`, `::create` ইত্যাদি)

| মডিউল | কন্ট্রোলার | কি করছে |
|---|---|---|
| Accounting | `ExpenseController` | `edit()`, `export()` — `Expense::findOrFail($id)`, `Expense::query()`, `PurchaseOrder::with()`, `Warehouse::query()` — সব ডিরেক্ট মডেল কল, Repository বাইপাস |
| Accounting | `ExpenseCategoryController` | `Expense::query()->where(...)`, `Expense::sum()` — ডিরেক্ট মডেল |
| Accounting | `IncomeController` | `Expense::whereBetween(...)`, `Expense::sum()` — ডিরেক্ট মডেল |
| Banking | `CashRegisterController` | `Expense::query()` — ডিরেক্ট মডেল |
| Sales | `SalesOrderController` | `edit()`, `show()` — `Product::query()`, `Warehouse::query()`, `Customer::query()`, `Batch::query()` — ডিরেক্ট মডেল |
| CRM | `CustomerController` | কিছু মেথডে ডিরেক্ট মডেল কল |
| Settings | বিভিন্ন কন্ট্রোলার | ডিরেক্ট মডেল/সেটিংস কল |

**পরিমাণ:** প্রায় ৮টি কন্ট্রোলার API রাউটে Action প্যাটার্ন ফলো করছে, কিন্তু অনেক ওয়েব কন্ট্রোলারে (বিশেষ করে `create`, `edit`, `export`, রিপোর্ট) ডিরেক্ট মডেল লেয়ার থেকে ডাটা নেওয়া হচ্ছে।

### খ) Service Layer ব্যবহার (Action বাইপাস)

কিছু মডিউলে `Services/` ফোল্ডার আছে — এগুলো Action-এর বদলে সরাসরি কল হচ্ছে:

- **Sales** — `SalesOrderDiscountValidationService`, `BatchPricingService`, `BatchService`, `StockService`, `CompositeStockService` — কন্ট্রোলার কনস্ট্রাক্টরে ইনজেক্ট করা, Action বাইপাস করে সরাসরি কল
- **Inventory** — `StockService`, `BatchService` — কন্ট্রোলারে সরাসরি ইনজেক্ট
- **Product** — `ProductSerialService`, `ProductCodeLookupService` — কন্ট্রোলারে সরাসরি
- **Accounting** — `ExpenseAccountingService` — Action-এর ভেতরে কল হচ্ছে (এটি ঠিক আছে, কারণ Action ই কল করছে)

### গ) Job/Listener/Event — Action বাইপাস

- **Sales** — `ProcessSalesOrderFulfillmentJob` — Job ক্লাস ডিরেক্ট মডেল/রিপো ব্যবহার করে
- **Accounting** — `VoucherPostedEvent`, `UpdateLedgerBalanceListener` — Event/Listener সরাসরি লেজার/মডেল ম্যানিপুলেশন

এগুলো ট্রিগার-ভিত্তিক, তাই Action বাইপাসটা এখানে স্বাভাবিক।

---

## ৪. প্যাটার্নের গাঢ় অংশ (যেখানে ভালো করে ফলো করা হচ্ছে) 🔵

### ফিচার যেগুলো পুরো প্যাটার্নে তৈরি:

1. **Expense CRUD** — Controller → Action → DTO → Repository → Model
2. **Sales Order CRUD** — `CreateSalesOrderAction`, `UpdateSalesOrderAction`, `ProcessSalesPaymentAction`, `VoidSaleAction` — সব Action-ভিত্তিক
3. **Voucher/Accounting** — `PostVoucherAction`, `ReverseVoucherAction`, `CreateExpenseAction` — ডাবল-এন্ট্রি অ্যাকাউন্টিং
4. **API Endpoints** — সব API কন্ট্রোলার (`UI/API/Controllers`) Action প্যাটার্ন ফলো করে
5. **Payment/Returns** — নতুন ফিচারগুলো (Sales order manual price, Returns GL voucher) — প্যাটার্ন ফলো করে

---

## ৫. সারসংক্ষেপ টেবিল

| প্যাটার্ন উপাদান | অবস্থা | কোথায় |
|---|---|---|
| `Controller` | ✅ ফলো করে | সব মডিউলের ওয়েব+API কন্ট্রোলার |
| `FormRequest` | ⚠️ আংশিক | `CreateExpenseRequest`, `UpdateExpenseRequest` আছে, কিন্তু অনেক Action নিজের `rules()` থেকে ভ্যালিডেট করে — FormRequest বাইপাস |
| `DTO` | ✅ ফলো করে | `CreateExpenseDto`, `PostVoucherDto`, `CreateSalesOrderDto` ইত্যাদি |
| `Action` | ✅ ফলো করে | ৮টি মেইন কন্ট্রোলার API রাউটে, কিন্তু ওয়েব CRUD-এর `create/edit/export`-এ ডিরেক্ট মডেল |
| `Repository` | ✅ ফলো করে | `AccountingRepositoryInterface` → `AccountingRepository`, অন্যান্য মডিউলে ইন্টারফেস+ইমপ্লিমেন্টেশন আছে |
| `Model` | ✅ ফলো করে | সব মডিউলে `Models/` ফোল্ডার আছে, ইলোকোয়েন্ট মডেল |
| `Services/` (বিকল্প) | ⚠️ বাইপাস | Sales, Inventory, Product — কন্ট্রোলারে সরাসরি ইনজেক্ট, Action ছাড়াই |
| `Job/Listener/Event` | 🔵 স্বাভাবিক | ট্রিগার-ভিত্তিক, Action বাইপাস এখানে ঠিক আছে |

---

## ৬. মূল টেকনিকাল ডিসিশন

প্রোজেক্টের ডিজাইন ফিলোসোফি:

> **অ্যাপ্লিকেশন লজিক Action-এ, কন্ট্রোলার শুধু রুটিং/ভিউ/রেসপন্স — কিন্তু রিপোর্ট, এক্সপোর্ট, ফিল্টারড লিস্টিংয়ে ডিরেক্ট মডেল কল দ্রুত ডেভেলপমেন্টের জন্য অনুমোদিত।**

এটা একটা বুদ্ধিমান় সিদ্ধান্ত — সব জায়গায় Repository ইন্টারফেস ব্যবহার করলে অতিরিক্ত বয়লারপ্লেট হয়, আর রিপোর্ট/এক্সপোর্টের মতো রিড-হেভি অপারেশনে ডিরেক্ট মডেলের চেয়ে ভালো কিছু নেই।

---

## ৭. রেকমেন্ডেশন (ঐচ্ছিক)

যদি কোনো মডিউলে প্যাটার্ন সারিয়ে আনতে চান:

1. **রিপোর্ট/এক্সপোর্ট কন্ট্রোলার** — ডিরেক্ট মডেল কল রাখতে পারেন (এটা অর্থপূর্ণ), কারণ এগুলো রিড-হেভি
2. **যে সব ওয়েব CRUD-এ লেখা হচ্ছে (Create/Update/Delete)** — সেগুলো Action + DTO + Repository প্যাটার্নে নিয়ে আসা উচিত
3. **Service Layer** — যেগুলো নির্দিষ্ট ডোমেইন লজিক, সেগুলো Action-এর ভেতরে কল হলে ভালো, কন্ট্রোলারে সরাসরি নয়
