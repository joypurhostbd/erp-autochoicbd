# Customer System Review & Implementation

## Overview
Complete review and enhancement of the customer system including loyalty points conversion, due amount tracking, and wallet balance management.

## ✅ Implemented Features

### 1. **Loyalty Points to Amount Conversion**
- **Service Created**: `CustomerService` handles all points calculations
- **Earning Rate**: Configurable via settings (default: 1 point per 100 BDT spent)
- **Redemption Rate**: Configurable via settings (default: 1 point = 1 BDT)
- **Conversion Methods**:
  - `calculatePointsEarned()` - Calculate points from amount
  - `calculateAmountFromPoints()` - Convert points to BDT value
  - `validatePointsRedemption()` - Validate points usage before order completion

### 2. **Due Amount Tracking**
- **Automatic Calculation**: `due_amount = total_amount - paid_amount`
- **Payment Status**: Automatically updated (paid/partial/pending)
- **Customer Due Summary**: 
  - `getTotalDueAmount()` - Get all unpaid/partial orders
  - Tracks across all completed sales orders
  - Excludes cancelled/voided orders

### 3. **Customer Wallet System**
- **Wallet Balance**: `store_credit_balance - total_due`
- **Net Balance Calculation**: 
  - Positive = Customer has credit available
  - Negative = Customer owes money
- **Complete Wallet Summary**:
  - Store Credit Balance
  - Total Due Amount
  - Net Wallet Balance
  - Loyalty Points Value
  - Total Available (Wallet + Points)

### 4. **Integration Points**

#### Sales Order Processing
- Points are converted to amount value before deducting from total
- Points validation before order completion
- Automatic points earning on order completion
- Points deduction when used

#### POS System
- Real-time wallet balance display
- Points value shown in customer info
- Due sales supported with customer selection
- Wallet balance updates automatically

#### Customer Views
- Enhanced customer detail page shows:
  - Store Credit Balance
  - Total Due Amount
  - Net Wallet Balance (color-coded)
  - Points Value
  - Total Available Balance

## 📋 Settings Configuration

### Loyalty Points Settings (via Settings table)
- `loyalty_points_earn_rate`: Points earned per 100 BDT (default: 1.0)
- `loyalty_points_redeem_rate`: BDT value per point (default: 1.0)

To update settings:
```php
Setting::setValue('loyalty_points_earn_rate', 2.0, 'float', 'loyalty');
Setting::setValue('loyalty_points_redeem_rate', 0.5, 'float', 'loyalty');
```

## 🔧 Customer Model Methods

### New Methods Added:
```php
// Get total due amount
$customer->getTotalDueAmount();

// Get wallet balance (credit - due)
$customer->getWalletBalance();

// Get points value in BDT
$customer->getPointsValue();

// Get complete wallet summary
$customer->getWalletSummary();

// Convert points to store credit
$customer->convertPointsToCredit($points);
```

## 📊 Wallet Calculation Logic

```
Store Credit Balance = customer.store_credit_balance
Total Due Amount = SUM(due_amount) from unpaid/partial orders
Net Wallet Balance = Store Credit - Total Due
Points Value = loyalty_points × redeem_rate
Total Available = Net Wallet + Points Value
```

## 🎯 Usage Examples

### Calculate Points Earned
```php
$service = app(\App\Services\CustomerService::class);
$points = $service->calculatePointsEarned(1000); // 10 points (1000/100 * 1)
```

### Convert Points to Amount
```php
$service = app(\App\Services\CustomerService::class);
$amount = $service->calculateAmountFromPoints(50); // 50 BDT (50 * 1)
```

### Get Customer Wallet
```php
$summary = $customer->getWalletSummary();
// Returns: store_credit_balance, total_due, wallet_balance, 
//          loyalty_points, points_value, total_available
```

### Validate Points Redemption
```php
$service = app(\App\Services\CustomerService::class);
$validation = $service->validatePointsRedemption($customer, 100, 500);
if ($validation['valid']) {
    // Points can be used
    $pointsValue = $validation['points_value'];
}
```

## ✅ Verification Checklist

- [x] Points to amount conversion working
- [x] Points earning on sales orders
- [x] Points redemption validation
- [x] Due amount tracking
- [x] Wallet balance calculation
- [x] POS wallet display
- [x] Customer detail page wallet display
- [x] Settings for conversion rates
- [x] Points conversion in order totals
- [x] Due sales support

## 🔄 Data Flow

1. **Order Creation**:
   - Customer selected → Wallet info loaded
   - Points can be used → Validated → Converted to amount
   - Store credit can be used → Validated → Deducted

2. **Order Completion**:
   - Points earned calculated → Added to customer
   - Points used deducted → Converted to discount
   - Store credit deducted if used
   - Due amount calculated if partial/full credit sale

3. **Payment Received**:
   - Payment recorded → `paid_amount` updated
   - `due_amount` recalculated
   - Payment status updated

4. **Wallet Display**:
   - Real-time calculation on customer selection
   - Shows net balance (credit - due)
   - Includes points value

## 📝 Notes

- Points conversion rates are configurable per tenant
- Default: 1 point per 100 BDT earned, 1 point = 1 BDT redeemed
- Wallet balance can be negative (customer owes money)
- Due amounts are tracked per order and aggregated
- All calculations are tenant-scoped

