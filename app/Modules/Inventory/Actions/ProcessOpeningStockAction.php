<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\CapitalAmount;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Inventory\Dtos\OpeningStockDto;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\OpeningStockRun;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Services\ProductSerialService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessOpeningStockAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepo,
        protected ProductSerialService $serialService,
        protected BatchService $batchService,
    ) {}

    public function run(OpeningStockDto $dto, ?OpeningStockRun $run = null): array
    {
        return DB::transaction(function () use ($dto, $run) {
            $warehouse = Warehouse::where('id', $dto->warehouse_id)->firstOrFail();
            $tenantId = tenant('id');
            $userId = $dto->user_id ?? auth()->id() ?? 1;

            $createdLedgers = [];
            $totalValuation = 0.0;
            $updatedProductNames = [];

            $totalItems = count($dto->items);
            $processedItems = 0;

            foreach ($dto->items as $item) {
                $product = Product::where('id', $item->product_id)->lockForUpdate()->first();
                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => ["Product ID {$item->product_id} not found."],
                    ]);
                }

                // Check if opening stock has already been set for this product
                if ($product->hasOpeningStockBeenSet()) {
                    throw ValidationException::withMessages([
                        'items' => ["Opening stock has already been configured for product '{$product->name}' (SKU: {$product->sku}). Opening stock can only be set once per product."],
                    ]);
                }

                $quantity = (float) $item->quantity;
                $unitCost = (float) $item->unit_cost;
                $lineTotal = round($quantity * $unitCost, 2);
                $totalValuation += $lineTotal;

                $currentStock = (float) ($product->stock_quantity ?? 0);
                $newStock = $currentStock + $quantity;

                // 1. Auto-fill / Create or Find Batch
                $batchNumber = ! empty($item->batch_number) ? trim((string) $item->batch_number) : '';
                if ($batchNumber === '') {
                    $skuPart = ! empty($product->sku) ? strtoupper(trim($product->sku)) : ('PROD-'.$product->id);
                    $batchNumber = 'B-'.$skuPart;
                }

                $batchSellingPrice = $item->selling_price !== null
                    ? (float) $item->selling_price
                    : (float) ($product->selling_price ?? 0);

                $batch = Batch::firstOrCreate(
                    [
                        'tenant_id' => $tenantId,
                        'product_id' => $product->id,
                        'warehouse_id' => $dto->warehouse_id,
                        'batch_number' => $batchNumber,
                    ],
                    [
                        'quantity' => $quantity,
                        'unit_cost' => $unitCost,
                        'selling_price' => $batchSellingPrice,
                        'total_cost' => $lineTotal,
                        'expiry_date' => $item->expiry_date ?: null,
                        'received_date' => $dto->transaction_date,
                        'notes' => 'Opening Stock Batch',
                    ]
                );

                // 2. Auto-fill / Create Product Serials / IMEI numbers (Bulk optimized & deduplicated)
                $serialsList = [];
                if (! empty($item->serial_numbers)) {
                    $rawSerials = is_array($item->serial_numbers)
                        ? $item->serial_numbers
                        : preg_split('/[\r\n,]+/', (string) $item->serial_numbers);

                    foreach ($rawSerials as $serial) {
                        $serial = trim((string) $serial);
                        if ($serial !== '') {
                            $serialsList[$serial] = true;
                        }
                    }
                    $serialsList = array_keys($serialsList);
                }

                // Query all existing serials for this product once
                $existingInDb = ProductSerial::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('product_id', $product->id)
                    ->pluck('serial_number')
                    ->flip()
                    ->toArray();

                // If serials were not provided, auto-generate unique 15-digit IMEIs for each unit
                $qtyCount = (int) round($quantity);
                if (empty($serialsList) && $qtyCount > 0) {
                    $now = now();
                    $timePart = $now->format('ymd');
                    for ($i = 0; $i < $qtyCount; $i++) {
                        for ($attempt = 0; $attempt < 100; $attempt++) {
                            $randomPart = str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
                            $extraPart = str_pad((string) random_int(0, 99), 2, '0', STR_PAD_LEFT);
                            $candidate = substr($timePart.$randomPart.$extraPart, 0, 15);
                            if (! isset($existingInDb[$candidate])) {
                                $serialsList[] = $candidate;
                                $existingInDb[$candidate] = true;
                                break;
                            }
                        }
                    }
                }

                // High-performance chunked upsert (500 items per chunk)
                if (! empty($serialsList)) {
                    $nowTimestamp = now();
                    $serialInsertRows = [];
                    foreach ($serialsList as $s) {
                        $serialInsertRows[] = [
                            'tenant_id' => $tenantId,
                            'product_id' => $product->id,
                            'warehouse_id' => $dto->warehouse_id,
                            'batch_id' => $batch?->id,
                            'serial_number' => (string) $s,
                            'status' => ProductSerial::STATUS_AVAILABLE,
                            'created_at' => $nowTimestamp,
                            'updated_at' => $nowTimestamp,
                        ];
                    }

                    if (! empty($serialInsertRows)) {
                        foreach (array_chunk($serialInsertRows, 2000) as $chunk) {
                            ProductSerial::upsert(
                                $chunk,
                                ['tenant_id', 'product_id', 'serial_number'],
                                ['warehouse_id', 'batch_id', 'status', 'updated_at']
                            );
                        }
                    }
                }

                // 3. Create StockLedger entry with TYPE_IN to adhere to database constraint ck_sl_transaction_type_valid
                $ledger = StockLedger::create([
                    'tenant_id' => $tenantId,
                    'product_id' => $product->id,
                    'batch_id' => $batch?->id,
                    'warehouse_id' => $dto->warehouse_id,
                    'transaction_type' => StockLedger::TYPE_IN,
                    'reference_type' => 'opening_stock',
                    'reference_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => $lineTotal,
                    'balance_quantity' => $newStock,
                    'balance_cost' => round($newStock * ($unitCost > 0 ? $unitCost : (float) $product->cost_price), 2),
                    'inventory_method' => 'fifo',
                    'transaction_date' => $dto->transaction_date,
                    'notes' => $dto->notes ?: 'Initial Opening Stock Entry',
                    'created_by' => $userId,
                ]);

                $createdLedgers[] = $ledger;

                // 4. Update Product stock & cost price
                $updateData = [
                    'stock_quantity' => $newStock,
                    'track_inventory' => true,
                ];
                if ($unitCost > 0) {
                    $updateData['cost_price'] = $unitCost;
                }
                if ($item->selling_price !== null && (float) $item->selling_price > 0) {
                    $updateData['selling_price'] = (float) $item->selling_price;
                }
                $product->update($updateData);
                $updatedProductNames[] = $product->name;

                $processedItems++;
                if ($run) {
                    $run->update([
                        'processed_items' => $processedItems,
                    ]);
                }
            }

            // 5. Create CapitalAmount & General Ledger Journal Voucher if valuation > 0
            $capitalAmount = null;
            $voucher = null;

            if ($totalValuation > 0) {
                $capitalNumber = CapitalAmount::generateCapitalNumber();

                $capitalAmount = CapitalAmount::create([
                    'tenant_id' => $tenantId,
                    'capital_number' => $capitalNumber,
                    'capital_title' => 'Opening Stock Inventory Capital ('.count($dto->items).' products)',
                    'capital_date' => $dto->transaction_date,
                    'warehouse_id' => $dto->warehouse_id,
                    'user_id' => $userId,
                    'amount' => $totalValuation,
                    'deposit_type' => 'cash',
                    'details' => 'Opening stock inventory valuation for '.count($dto->items).' products: '.implode(', ', array_slice($updatedProductNames, 0, 5)).(count($updatedProductNames) > 5 ? ' and more...' : ''),
                    'created_by' => $userId,
                ]);

                // Create balanced Journal Voucher for General Ledger
                $voucher = $this->createOpeningStockVoucher($capitalAmount, $totalValuation, $dto->transaction_date, $userId);

                if ($voucher) {
                    $capitalAmount->update(['voucher_id' => $voucher->id]);
                }
            }

            $resultSummary = [
                'success' => true,
                'count' => count($createdLedgers),
                'total_valuation' => $totalValuation,
                'capital_amount_id' => $capitalAmount?->id,
                'capital_number' => $capitalAmount?->capital_number,
                'voucher_id' => $voucher?->id,
                'voucher_number' => $voucher?->voucher_number,
            ];

            if ($run) {
                $run->update([
                    'status' => OpeningStockRun::STATUS_COMPLETED,
                    'total_valuation' => $totalValuation,
                    'processed_items' => $processedItems,
                    'results' => $resultSummary,
                ]);
            }

            return array_merge($resultSummary, [
                'capital_amount' => $capitalAmount,
                'voucher' => $voucher,
                'ledgers' => $createdLedgers,
            ]);
        });
    }

    private function createOpeningStockVoucher(CapitalAmount $capitalAmount, float $totalValuation, string $transactionDate, int $userId): ?Voucher
    {
        $tenantId = tenant('id');

        // 1. Resolve / Create Debit Account (Inventory Asset: Stock In Hand)
        $inventoryAccount = LedgerAccount::where('type', 'asset')
            ->where(function ($q) {
                $q->where('code', 'INV001')
                    ->orWhere('code', '1100')
                    ->orWhere('name', 'like', '%inventory%')
                    ->orWhere('name', 'like', '%stock%');
            })
            ->active()
            ->first();

        if (! $inventoryAccount) {
            $assetGroup = AccountGroup::where('code', 'CURRENT_ASSET')->first()
                ?? AccountGroup::where('type', 'asset')->first();

            $inventoryAccount = LedgerAccount::create([
                'tenant_id' => $tenantId,
                'account_group_id' => $assetGroup?->id,
                'code' => 'INV001',
                'name' => 'Inventory / Stock in Hand',
                'type' => 'asset',
                'balance_type' => 'debit',
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_active' => true,
            ]);
        }

        // 2. Resolve / Create Credit Account (Owner's Capital / Equity)
        $capitalAccount = LedgerAccount::where('type', 'equity')
            ->where(function ($q) {
                $q->where('name', 'like', '%capital%')
                    ->orWhere('name', 'like', '%equity%')
                    ->orWhere('code', 'CAP001')
                    ->orWhere('code', '3010');
            })
            ->active()
            ->first();

        if (! $capitalAccount) {
            $equityGroup = AccountGroup::where('code', 'CAPITAL')->first()
                ?? AccountGroup::where('type', 'equity')->first();

            $capitalAccount = LedgerAccount::create([
                'tenant_id' => $tenantId,
                'account_group_id' => $equityGroup?->id,
                'code' => 'CAP001',
                'name' => "Owner's Capital",
                'type' => 'equity',
                'balance_type' => 'credit',
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_active' => true,
            ]);
        }

        $voucherNumber = $this->accountingRepo->generateVoucherNumber('journal');

        $voucherData = [
            'tenant_id' => $tenantId,
            'voucher_type' => 'journal',
            'voucher_number' => $voucherNumber,
            'voucher_date' => $transactionDate,
            'reference_number' => $capitalAmount->capital_number,
            'total_amount' => $totalValuation,
            'status' => 'posted',
            'posted_by' => $userId,
            'posted_at' => now(),
            'created_by' => $userId,
            'narration' => 'Opening Stock Inventory Valuation: '.$capitalAmount->capital_title,
        ];

        $entries = [
            [
                'ledger_account_id' => $inventoryAccount->id,
                'entry_type' => 'debit',
                'amount' => $totalValuation,
                'narration' => 'Debit: Initial inventory asset valuation',
                'reference' => $capitalAmount->capital_number,
            ],
            [
                'ledger_account_id' => $capitalAccount->id,
                'entry_type' => 'credit',
                'amount' => $totalValuation,
                'narration' => "Credit: Owner's capital equity from opening stock",
                'reference' => $capitalAmount->capital_number,
            ],
        ];

        return $this->accountingRepo->createVoucherWithEntries($voucherData, $entries);
    }
}
