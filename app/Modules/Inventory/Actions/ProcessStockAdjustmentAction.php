<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\CapitalAmount;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Dtos\StockAdjustmentDto;
use App\Modules\Inventory\Dtos\StockAdjustmentItemDto;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class ProcessStockAdjustmentAction extends Action
{
    public function __construct(
        protected InventoryRepositoryInterface $inventoryRepository,
        protected StockService $stockService,
    ) {}

    /**
     * @return StockLedger[] Array of created stock ledger entries
     */
    public function run(StockAdjustmentDto $dto): array
    {
        return $this->transaction(function () use ($dto) {
            $warehouse = $this->resolveWarehouse($dto->warehouse_id);

            $referenceNo = $this->generateReferenceNo($dto->reference_no);
            $notes = $this->buildNotes($referenceNo, $dto->reason, $dto->note, $dto->attachments);

            $adjustmentIds = [];
            $errors = [];

            foreach ($dto->products as $item) {
                $result = $this->processProduct($item, $warehouse, $notes, $dto->datetime);

                if ($result['error'] !== null) {
                    $errors[] = $result['error'];

                    continue;
                }

                $adjustmentIds[] = $result['ledger'];
            }

            if (! empty($errors)) {
                throw new InvalidArgumentException(implode(' ', $errors));
            }

            if (empty($adjustmentIds)) {
                throw new InvalidArgumentException('No valid adjustments were created. Please check that products track inventory and quantities are valid.');
            }

            // Calculate Net Valuation Change and generate Journal Voucher
            $netValuationDelta = 0.0;
            foreach ($adjustmentIds as $ledger) {
                if ($ledger) {
                    $netValuationDelta += ((float) $ledger->quantity * (float) $ledger->unit_cost);
                }
            }

            if (abs($netValuationDelta) > 0.001) {
                $this->createAdjustmentVoucher($netValuationDelta, $referenceNo, $dto->reason, $dto->datetime);
            }

            return $adjustmentIds;
        });
    }

    protected function resolveWarehouse(?int $warehouseId = null): Warehouse
    {
        if ($warehouseId) {
            $warehouse = $this->inventoryRepository->findWarehouseById($warehouseId);
            if ($warehouse && $warehouse->is_active) {
                return $warehouse;
            }
        }

        $warehouse = $this->inventoryRepository->listWarehouses(true)->first();

        if (! $warehouse) {
            throw new InvalidArgumentException('No active warehouse found. Please create a warehouse first.');
        }

        return $warehouse;
    }

    protected function generateReferenceNo(?string $provided): string
    {
        if (! empty($provided)) {
            return $provided;
        }

        $date = now()->format('Ymd');
        $prefix = "ADJ-{$date}-";

        $lastAdjustment = $this->inventoryRepository->findLastAdjustmentByPrefix($prefix);

        if ($lastAdjustment && preg_match('/Reference: '.preg_quote($prefix, '/').'(\d+)/', $lastAdjustment->notes, $matches)) {
            $lastNumber = (int) $matches[1];
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    protected function buildNotes(string $referenceNo, ?string $reason, ?string $note, ?array $attachments): string
    {
        $parts = ['Reference: '.$referenceNo];

        if (! empty($reason)) {
            $parts[] = 'Reason: '.$reason;
        }

        if (! empty($note)) {
            $parts[] = $note;
        }

        if (! empty($attachments)) {
            $parts[] = 'Attachments: '.implode(', ', $attachments);
        }

        return implode("\n", $parts);
    }

    /**
     * @return array{ledger: StockLedger|null, error: string|null}
     */
    protected function processProduct(StockAdjustmentItemDto $item, Warehouse $warehouse, string $notes, string $datetime): array
    {
        $product = $this->inventoryRepository->findProductById($item->product_id);
        if (! $product) {
            throw new InvalidArgumentException("Product with ID {$item->product_id} not found.");
        }

        if (! $product->is_active) {
            return [
                'ledger' => null,
                'error' => "Product '{$product->name}' is archived/inactive and cannot be adjusted.",
            ];
        }

        if (! $product->track_inventory) {
            return [
                'ledger' => null,
                'error' => "Product '{$product->name}' does not track inventory and will be skipped.",
            ];
        }

        $currentStock = $this->stockService->getCurrentStock($product, $warehouse);
        $adjustmentQuantity = $item->quantity;
        $type = strtolower(trim($item->type));

        // Calculate unit cost based on type and inventory method
        if ($type === 'subtraction') {
            $unitCost = $this->stockService->getUnitCostForQuantity($product, $warehouse, $adjustmentQuantity);
        } else {
            $unitCost = $this->stockService->calculateAverageCost($product, $warehouse);
        }

        if ($unitCost <= 0) {
            $unitCost = (float) ($product->cost_price ?? 0);
        }

        // Calculate new quantity and signed adjustment
        if ($type === 'subtraction') {
            $newQuantity = $currentStock - $adjustmentQuantity;
            $signedQuantity = -abs($adjustmentQuantity);
        } else {
            $newQuantity = $currentStock + $adjustmentQuantity;
            $signedQuantity = abs($adjustmentQuantity);
        }

        // Validate no negative stock
        if ($newQuantity < 0) {
            return [
                'ledger' => null,
                'error' => "Product '{$product->name}': Cannot subtract {$adjustmentQuantity} from current stock of {$currentStock}. Result would be negative.",
            ];
        }

        // Resolve or update batch
        $batch = null;
        if ($item->batch_id) {
            $batch = Batch::where('id', $item->batch_id)->where('warehouse_id', $warehouse->id)->first();
        } elseif (! empty($item->batch_number)) {
            $batch = Batch::where('product_id', $product->id)
                ->where('warehouse_id', $warehouse->id)
                ->where('batch_number', $item->batch_number)
                ->first();

            if (! $batch && $type === 'addition') {
                $batch = Batch::create([
                    'tenant_id' => tenant('id'),
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouse->id,
                    'batch_number' => $item->batch_number,
                    'expiry_date' => $item->expiry_date,
                    'quantity' => 0,
                    'unit_cost' => $unitCost,
                    'received_date' => now()->toDateString(),
                ]);
            }
        }

        if ($batch) {
            if ($type === 'addition') {
                $batch->increment('quantity', $adjustmentQuantity);
            } else {
                $newBatchQty = max(0, (float) $batch->quantity - $adjustmentQuantity);
                $batch->update(['quantity' => $newBatchQty]);
            }
        }

        // Handle Serials / IMEIs
        $adjustedSerials = [];
        if (! empty($item->serials)) {
            $adjustedSerials = $item->serials;
            if ($type === 'addition') {
                foreach ($item->serials as $serialNumber) {
                    $serialNumber = trim((string) $serialNumber);
                    if (! empty($serialNumber)) {
                        ProductSerial::updateOrCreate(
                            [
                                'tenant_id' => tenant('id'),
                                'product_id' => $product->id,
                                'serial_number' => $serialNumber,
                            ],
                            [
                                'warehouse_id' => $warehouse->id,
                                'batch_id' => $batch?->id,
                                'status' => ProductSerial::STATUS_AVAILABLE,
                            ]
                        );
                    }
                }
            } else {
                foreach ($item->serials as $serialNumber) {
                    $serialNumber = trim((string) $serialNumber);
                    if (! empty($serialNumber)) {
                        ProductSerial::where('tenant_id', tenant('id'))
                            ->where('product_id', $product->id)
                            ->where('serial_number', $serialNumber)
                            ->update(['status' => 'adjusted']);
                    }
                }
            }
        } elseif ($type === 'addition') {
            // Auto-generate serials if product has serial tracking and user did not manually enter serials
            $hasSerials = ProductSerial::where('tenant_id', tenant('id'))
                ->where('product_id', $product->id)
                ->exists();

            $qtyToGen = (int) $adjustmentQuantity;
            if ($hasSerials && $qtyToGen > 0) {
                $generatedSerials = [];
                $skuClean = $product->sku ? preg_replace('/[^A-Za-z0-9]/', '', $product->sku) : 'SN';
                $datePrefix = date('ymd');

                for ($i = 1; $i <= $qtyToGen; $i++) {
                    $rand = str_pad((string) random_int(100, 999), 3, '0', STR_PAD_LEFT);
                    $seq = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
                    $serialNum = "{$skuClean}-{$datePrefix}-{$rand}{$seq}";

                    // Ensure unique serial number
                    while (ProductSerial::where('tenant_id', tenant('id'))->where('product_id', $product->id)->where('serial_number', $serialNum)->exists()) {
                        $rand = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
                        $serialNum = "{$skuClean}-{$datePrefix}-{$rand}{$seq}";
                    }

                    $generatedSerials[] = $serialNum;

                    ProductSerial::create([
                        'tenant_id' => tenant('id'),
                        'product_id' => $product->id,
                        'warehouse_id' => $warehouse->id,
                        'batch_id' => $batch?->id,
                        'serial_number' => $serialNum,
                        'status' => ProductSerial::STATUS_AVAILABLE,
                    ]);
                }
                $adjustedSerials = $generatedSerials;
            }
        } elseif ($type === 'subtraction') {
            // Auto-deduct available serials matching the adjustment quantity
            $autoSerials = ProductSerial::where('tenant_id', tenant('id'))
                ->where('product_id', $product->id)
                ->where('warehouse_id', $warehouse->id)
                ->where('status', ProductSerial::STATUS_AVAILABLE)
                ->limit((int) $adjustmentQuantity)
                ->get();

            if ($autoSerials->isNotEmpty()) {
                $adjustedSerials = $autoSerials->pluck('serial_number')->toArray();
                ProductSerial::whereIn('id', $autoSerials->pluck('id'))
                    ->update(['status' => 'adjusted']);
            }
        }

        // Append line item notes if batch or serials present
        $itemNotes = $notes;
        if ($batch) {
            $itemNotes .= "\nBatch: ".$batch->batch_number;
        }
        if (! empty($adjustedSerials)) {
            $itemNotes .= "\nSerials: ".implode(', ', $adjustedSerials);
        }

        // Record transaction through authoritative path
        $stockLedger = $this->stockService->recordTransaction(
            $product,
            $warehouse,
            StockLedger::TYPE_ADJUSTMENT,
            $signedQuantity,
            $unitCost,
            null,
            null,
            $itemNotes,
            Auth::id()
        );

        if ($stockLedger) {
            $this->inventoryRepository->updateStockLedgerDate($stockLedger, $datetime);
            if ($batch) {
                $stockLedger->update(['batch_id' => $batch->id]);
                $exactBatchQty = (float) StockLedger::where('batch_id', $batch->id)->sum('quantity');
                $batch->update(['quantity' => max(0, $exactBatchQty)]);
            }
        }

        return [
            'ledger' => $stockLedger,
            'error' => null,
        ];
    }

    protected function createAdjustmentVoucher(float $valuationDelta, string $referenceNo, ?string $reason, string $datetime): ?Voucher
    {
        try {
            $accountingRepo = app(AccountingRepositoryInterface::class);
            $tenantId = tenant('id');
            $userId = Auth::id() ?? 1;

            // 1. Resolve Inventory Asset Account
            $inventoryAccount = LedgerAccount::where('type', 'asset')
                ->where(function ($q) {
                    $q->where('code', 'INV001')
                        ->orWhere('name', 'like', '%inventory%')
                        ->orWhere('name', 'like', '%stock%');
                })
                ->active()
                ->first();

            if (! $inventoryAccount) {
                $assetGroup = AccountGroup::where('code', 'INVENTORY')->first()
                    ?? AccountGroup::where('type', 'asset')->first();

                $inventoryAccount = LedgerAccount::create([
                    'tenant_id' => $tenantId,
                    'account_group_id' => $assetGroup?->id,
                    'code' => 'INV001',
                    'name' => 'Inventory - Finished Goods',
                    'type' => 'asset',
                    'balance_type' => 'debit',
                    'opening_balance' => 0,
                    'current_balance' => 0,
                    'is_active' => true,
                ]);
            }

            $absAmount = round(abs($valuationDelta), 2);
            $voucherNumber = $accountingRepo->generateVoucherNumber('journal');
            $reasonText = $reason ? " ({$reason})" : '';

            $isOpeningStockCorrection = $reason && (
                str_contains($reason, 'Opening Stock') ||
                str_contains($reason, 'Initial Capital') ||
                str_contains($reason, 'Direct Equity')
            );

            if ($isOpeningStockCorrection) {
                // Direct Owner's Capital / Equity Correction (IAS 8 Prior Period / Opening Capital)
                $capitalAccount = LedgerAccount::where('type', 'equity')
                    ->where(function ($q) {
                        $q->where('name', 'like', '%capital%')
                            ->orWhere('name', 'like', '%equity%')
                            ->orWhere('code', 'CAP001');
                    })
                    ->active()
                    ->first();

                if (! $capitalAccount) {
                    $equityGroup = AccountGroup::where('code', 'EQUITY')->first()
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

                if ($valuationDelta < 0) {
                    // Decrease Capital directly (Debit Capital, Credit Inventory) -> 0 P&L impact!
                    $voucherData = [
                        'tenant_id' => $tenantId,
                        'voucher_type' => 'journal',
                        'voucher_number' => $voucherNumber,
                        'voucher_date' => $datetime,
                        'reference_number' => $referenceNo,
                        'total_amount' => $absAmount,
                        'status' => 'posted',
                        'posted_by' => $userId,
                        'posted_at' => now(),
                        'created_by' => $userId,
                        'narration' => "Opening Stock Equity Adjustment (Reduction): {$referenceNo}",
                    ];

                    $entries = [
                        [
                            'ledger_account_id' => $capitalAccount->id,
                            'entry_type' => 'debit',
                            'amount' => $absAmount,
                            'narration' => "Debit: Owner's capital adjusted for initial opening stock correction {$referenceNo}",
                            'reference' => $referenceNo,
                        ],
                        [
                            'ledger_account_id' => $inventoryAccount->id,
                            'entry_type' => 'credit',
                            'amount' => $absAmount,
                            'narration' => "Credit: Inventory asset adjusted for opening stock correction {$referenceNo}",
                            'reference' => $referenceNo,
                        ],
                    ];
                } else {
                    // Increase Capital directly (Debit Inventory, Credit Capital) -> 0 P&L impact!
                    $voucherData = [
                        'tenant_id' => $tenantId,
                        'voucher_type' => 'journal',
                        'voucher_number' => $voucherNumber,
                        'voucher_date' => $datetime,
                        'reference_number' => $referenceNo,
                        'total_amount' => $absAmount,
                        'status' => 'posted',
                        'posted_by' => $userId,
                        'posted_at' => now(),
                        'created_by' => $userId,
                        'narration' => "Opening Stock Equity Adjustment (Addition): {$referenceNo}",
                    ];

                    $entries = [
                        [
                            'ledger_account_id' => $inventoryAccount->id,
                            'entry_type' => 'debit',
                            'amount' => $absAmount,
                            'narration' => "Debit: Inventory asset increased for opening stock correction {$referenceNo}",
                            'reference' => $referenceNo,
                        ],
                        [
                            'ledger_account_id' => $capitalAccount->id,
                            'entry_type' => 'credit',
                            'amount' => $absAmount,
                            'narration' => "Credit: Owner's capital increased for opening stock correction {$referenceNo}",
                            'reference' => $referenceNo,
                        ],
                    ];
                }
            } elseif ($valuationDelta < 0) {
                // Operating Stock Decrease (Loss / Shrinkage / Damage) -> Debit Expense, Credit Inventory
                $adjustmentExpenseAccount = LedgerAccount::where('type', 'expense')
                    ->where(function ($q) {
                        $q->where('code', 'EXP_ADJ001')
                            ->orWhere('name', 'like', '%inventory adjustment%')
                            ->orWhere('name', 'like', '%stock adjustment%')
                            ->orWhere('name', 'like', '%shrinkage%')
                            ->orWhere('code', 'COGS001');
                    })
                    ->active()
                    ->first();

                if (! $adjustmentExpenseAccount) {
                    $expenseGroup = AccountGroup::where('code', 'COGS')->first()
                        ?? AccountGroup::where('type', 'expense')->first();

                    $adjustmentExpenseAccount = LedgerAccount::create([
                        'tenant_id' => $tenantId,
                        'account_group_id' => $expenseGroup?->id,
                        'code' => 'EXP_ADJ001',
                        'name' => 'Inventory Adjustment / Shrinkage Loss',
                        'type' => 'expense',
                        'balance_type' => 'debit',
                        'opening_balance' => 0,
                        'current_balance' => 0,
                        'is_active' => true,
                    ]);
                }

                $voucherData = [
                    'tenant_id' => $tenantId,
                    'voucher_type' => 'journal',
                    'voucher_number' => $voucherNumber,
                    'voucher_date' => $datetime,
                    'reference_number' => $referenceNo,
                    'total_amount' => $absAmount,
                    'status' => 'posted',
                    'posted_by' => $userId,
                    'posted_at' => now(),
                    'created_by' => $userId,
                    'narration' => "Stock Adjustment (Reduction): {$referenceNo}{$reasonText}",
                ];

                $entries = [
                    [
                        'ledger_account_id' => $adjustmentExpenseAccount->id,
                        'entry_type' => 'debit',
                        'amount' => $absAmount,
                        'narration' => "Debit: Inventory loss/reduction for adjustment {$referenceNo}",
                        'reference' => $referenceNo,
                    ],
                    [
                        'ledger_account_id' => $inventoryAccount->id,
                        'entry_type' => 'credit',
                        'amount' => $absAmount,
                        'narration' => "Credit: Inventory asset reduced for adjustment {$referenceNo}",
                        'reference' => $referenceNo,
                    ],
                ];
            } else {
                // Stock Increase (Gain / Surplus) -> Debit Inventory, Credit Income
                $adjustmentIncomeAccount = LedgerAccount::where('type', 'income')
                    ->where(function ($q) {
                        $q->where('code', 'INC_ADJ001')
                            ->orWhere('name', 'like', '%inventory gain%')
                            ->orWhere('name', 'like', '%stock adjustment%');
                    })
                    ->active()
                    ->first();

                if (! $adjustmentIncomeAccount) {
                    $incomeGroup = AccountGroup::where('code', 'OTHER_INCOME')->first()
                        ?? AccountGroup::where('type', 'income')->first();

                    $adjustmentIncomeAccount = LedgerAccount::create([
                        'tenant_id' => $tenantId,
                        'account_group_id' => $incomeGroup?->id,
                        'code' => 'INC_ADJ001',
                        'name' => 'Inventory Adjustment Gain / Surplus',
                        'type' => 'income',
                        'balance_type' => 'credit',
                        'opening_balance' => 0,
                        'current_balance' => 0,
                        'is_active' => true,
                    ]);
                }

                $voucherData = [
                    'tenant_id' => $tenantId,
                    'voucher_type' => 'journal',
                    'voucher_number' => $voucherNumber,
                    'voucher_date' => $datetime,
                    'reference_number' => $referenceNo,
                    'total_amount' => $absAmount,
                    'status' => 'posted',
                    'posted_by' => $userId,
                    'posted_at' => now(),
                    'created_by' => $userId,
                    'narration' => "Stock Adjustment (Addition): {$referenceNo}{$reasonText}",
                ];

                $entries = [
                    [
                        'ledger_account_id' => $inventoryAccount->id,
                        'entry_type' => 'debit',
                        'amount' => $absAmount,
                        'narration' => "Debit: Inventory asset increased for adjustment {$referenceNo}",
                        'reference' => $referenceNo,
                    ],
                    [
                        'ledger_account_id' => $adjustmentIncomeAccount->id,
                        'entry_type' => 'credit',
                        'amount' => $absAmount,
                        'narration' => "Credit: Inventory gain for adjustment {$referenceNo}",
                        'reference' => $referenceNo,
                    ],
                ];
            }

            $voucher = $accountingRepo->createVoucherWithEntries($voucherData, $entries);

            if ($voucher && $isOpeningStockCorrection && $valuationDelta > 0) {
                $capitalCount = CapitalAmount::count() + 1;
                $capitalNumber = 'CAP-'.date('Ym').'-'.str_pad((string) $capitalCount, 4, '0', STR_PAD_LEFT);
                $capitalTitle = "Opening Stock Correction (Addition): {$referenceNo}";

                CapitalAmount::create([
                    'tenant_id' => $tenantId,
                    'capital_number' => $capitalNumber,
                    'capital_title' => $capitalTitle,
                    'capital_date' => $datetime,
                    'user_id' => $userId,
                    'amount' => $absAmount,
                    'deposit_type' => 'inventory',
                    'voucher_id' => $voucher->id,
                    'details' => "Opening stock correction adjustment {$referenceNo} (Addition of {$absAmount} BDT)",
                    'created_by' => $userId,
                ]);
            }

            return $voucher;
        } catch (\Throwable $e) {
            Log::warning('Could not create adjustment voucher: '.$e->getMessage());

            return null;
        }
    }

    public function rules(): array
    {
        return [
            'datetime' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:255'],
            'products' => ['required', 'array', 'min:1'],
            'products.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'products.*.type' => ['required', 'string', 'in:addition,subtraction'],
            'products.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function htmlResponse($result = null)
    {
        return redirect()
            ->route('adjustments.index')
            ->with('success', 'Stock adjustment(s) created successfully!');
    }

    public function jsonResponse($result = null, $status = 201)
    {
        return response()->json([
            'message' => 'Stock adjustment(s) created successfully!',
            'data' => $result,
        ], $status);
    }
}
