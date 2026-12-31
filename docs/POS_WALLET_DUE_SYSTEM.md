# POS Wallet & Due Sales System

## Overview
Complete implementation of wallet payment system and due sales tracking in POS.

## ✅ Features Implemented

### 1. **Wallet Payment System**
- **Wallet Balance Display**: Shows net balance (store credit - due amount) in POS
- **Wallet Payment Option**: Added "Wallet Balance" row in payment methods table
- **Use Full Wallet Button**: One-click to use entire wallet balance
- **Automatic Validation**: Prevents using more than available wallet balance
- **Real-time Updates**: Wallet balance updates when customer is selected

### 2. **Due Sales Support**
- **Due Sale Creation**: Allows sales with 0 or partial payment when customer selected
- **Due Amount Tracking**: Automatically calculated as `total_amount - paid_amount`
- **Payment Status**: Automatically set to `pending` (0 payment) or `partial` (partial payment)
- **Customer Account**: Due amounts are tracked per customer and aggregated

### 3. **Payment Flow**

#### Wallet Payment Flow:
1. Customer selected → Wallet balance loaded
2. Wallet payment row appears if balance > 0
3. User can enter amount or click "Use Full"
4. Wallet payment deducted from store credit balance
5. Payment record created with method `store_credit`
6. Remaining amount can be paid via cash/card/etc. or left as due

#### Due Sale Flow:
1. Customer selected → Can proceed with 0 payment
2. If payment < total → Confirmation dialog shows due amount
3. Order created with `payment_method = 'credit'`
4. `due_amount = total_amount - paid_amount` (automatically calculated)
5. Due amount tracked in sales order
6. Customer's total due includes this order

## 📊 Wallet Calculation

```
Wallet Balance = Store Credit Balance - Total Due Amount

Where:
- Store Credit Balance = customer.store_credit_balance
- Total Due Amount = SUM(due_amount) from all unpaid/partial orders
```

## 🔄 Data Flow

### Wallet Payment:
```
Customer selects → Wallet balance loaded
User enters wallet payment amount
→ Validated against wallet balance
→ Deducted from store_credit_balance
→ Payment record created
→ Remaining amount can be cash/card/due
```

### Due Sale:
```
Customer selected + Payment < Total
→ Confirmation dialog
→ Order created with payment_method = 'credit'
→ due_amount = total_amount - paid_amount
→ payment_status = 'pending' or 'partial'
→ Due tracked in customer account
```

## 🎯 Usage in POS

### Using Wallet to Pay:
1. Select customer (wallet balance appears)
2. Add products to cart
3. Click "Use Full" button or enter wallet amount manually
4. Wallet payment deducted automatically
5. Pay remaining with cash/card or leave as due

### Making Due Sale:
1. Select customer
2. Add products to cart
3. Enter 0 or partial payment
4. Confirm due sale
5. Due amount automatically added to customer account

## 📝 Technical Details

### Frontend Changes:
- Added wallet payment row in payment methods table
- "Use Full" button to use entire wallet balance
- Real-time wallet balance validation
- Due sale confirmation dialog

### Backend Changes:
- Wallet payment validation against wallet balance
- Automatic store credit deduction for wallet payments
- Due amount calculation in `calculateTotals()`
- Payment status automatic updates
- Customer due amount aggregation

### Database:
- `sales_orders.due_amount` - Tracks due per order
- `sales_orders.payment_status` - pending/partial/paid
- `customers.store_credit_balance` - Store credit available
- Due calculated: `due_amount = total_amount - paid_amount`

## ✅ Verification

- [x] Wallet balance displays correctly
- [x] Wallet payment can be used
- [x] Wallet payment deducted from store credit
- [x] Due sales create due amounts
- [x] Due amounts tracked per customer
- [x] Customer wallet shows net balance (credit - due)
- [x] Multiple payment methods work with wallet
- [x] Partial wallet + cash/card works
- [x] Full wallet payment works
- [x] Due sale with 0 payment works

