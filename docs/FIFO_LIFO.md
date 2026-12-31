# FIFO / LIFO Inventory

---

## 🔹 FIFO (First In First Out)

👉 **The stock that enters first will be sold first.**

That means older stock is sold before newer stock.

### 📦 Example

You purchased a product twice:

| Batch   | Quantity | Unit Price |
|---------|----------|------------|
| Batch 1 | 10 pcs   | 100 taka   |
| Batch 2 | 10 pcs   | 120 taka   |

Now you sell **15 pcs**.

**FIFO Calculation:**

- First, **10 pcs** will be deducted from Batch 1  
- The remaining **5 pcs** will be deducted from Batch 2  

**💰 Cost Calculation:**

- (10 × 100) = 1000  
- (5 × 120) = 600  
- 👉 **Total Cost = 1600 taka**

---

## 🔹 LIFO (Last In First Out)

👉 **The stock that enters last will be sold first.**

That means newer stock is sold before older stock.

### Using the same example

| Batch   | Quantity | Unit Price |
|---------|----------|------------|
| Batch 1 | 10 pcs   | 100 taka   |
| Batch 2 | 10 pcs   | 120 taka   |

If you sell **15 pcs**:

**LIFO Calculation:**

- First, **10 pcs** will be deducted from Batch 2  
- The remaining **5 pcs** will be deducted from Batch 1  

**💰 Cost Calculation:**

- (10 × 120) = 1200  
- (5 × 100) = 500  
- 👉 **Total Cost = 1700 taka**

---

## Overview (Technical)

- **FIFO:** Oldest batch (lowest `created_at`) is reduced first; cost = sum of each batch’s `unit_cost` × quantity taken from that batch.
- **LIFO:** Latest batch (highest `created_at`) is reduced first; cost from each batch’s `unit_cost`.
- **Average:** Cost is weighted average from ledger; no per-batch cost.

## Where It’s Applied

| Flow | Batch consumption | Cost (COGS) |
|------|-------------------|-------------|
| Sales (Web + API) | `StockService::recordTransaction` → `BatchService::consumeFromBatches` with product’s `inventory_method` | `getUnitCostForQuantity` (FIFO/LIFO/Average) |
| POS | Same | Same |
| Stock adjustments (out) | Same | Same |
| Purchase receive | N/A (stock in) | — |

## Implementation

- **Batch order:** `BatchService::getBatchesForConsumption()`  
  - FIFO: `orderBy('created_at', 'asc')->orderBy('id', 'asc')`  
  - LIFO: `orderBy('created_at', 'desc')->orderBy('id', 'desc')`
- **Consumption:** `BatchService::consumeFromBatches()` deducts from batches in that order.
- **Cost (COGS):** `StockService::getCostLayers()`, `calculateFIFOCost()`, `calculateLIFOCost()`, `getUnitCostForQuantity()`.

## Product Setup

- **Inventory method** is set on the product (create/edit): FIFO, LIFO, or Average.
- FIFO/LIFO require **Track Batch/Expiry** and (for strict use) **Require Batch on Purchase** and **Require Batch on Sale**.
- Product show page displays the current **Inventory method** (FIFO / LIFO / Average).

## Files

- `app/Services/BatchService.php` — `getBatchesForConsumption()`, `consumeFromBatches()`
- `app/Services/StockService.php` — `recordTransaction()`, `getCostLayers()`, `calculateFIFOCost()`, `calculateLIFOCost()`, `getUnitCostForQuantity()`
- Product create/edit views — inventory method dropdown and help text
