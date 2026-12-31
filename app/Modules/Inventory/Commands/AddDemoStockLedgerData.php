<?php

namespace App\Modules\Inventory\Commands;

use App\Modules\Crm\Models\Customer;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AddDemoStockLedgerData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stock-ledger:add-demo-data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add demo sales and purchase data to stock ledger';

    protected $stockService;

    public function __construct(StockService $stockService)
    {
        parent::__construct();
        $this->stockService = $stockService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Adding demo stock ledger data...');

        // Get required data
        $warehouse = Warehouse::where('is_active', true)->first();
        if (! $warehouse) {
            $this->error('No active warehouse found. Please create a warehouse first.');

            return 1;
        }

        $products = Product::where('is_active', true)
            ->where('track_inventory', true)
            ->take(5)
            ->get();

        if ($products->isEmpty()) {
            $this->error('No products with inventory tracking found. Please create products first.');

            return 1;
        }

        $customer = Customer::where('is_active', true)->first();
        $supplier = Supplier::where('is_active', true)->first();

        if (! $customer) {
            $this->error('No active customer found. Please create a customer first.');

            return 1;
        }

        if (! $supplier) {
            $this->error('No active supplier found. Please create a supplier first.');

            return 1;
        }

        try {
            DB::beginTransaction();

            // Create demo purchase orders (Stock IN)
            $this->info('Creating demo purchase orders...');

            for ($i = 1; $i <= 3; $i++) {
                $po = PurchaseOrder::create([
                    'tenant_id' => tenant('id'),
                    'supplier_id' => $supplier->id,
                    'warehouse_id' => $warehouse->id,
                    'po_number' => 'PO-DEMO-'.str_pad($i, 4, '0', STR_PAD_LEFT),
                    'order_date' => now()->subDays(10 + $i)->toDateString(),
                    'status' => PurchaseOrder::STATUS_APPROVED,
                    'subtotal' => 0,
                    'tax_amount' => 0,
                    'discount_amount' => 0,
                    'shipping_cost' => 0,
                    'total_amount' => 0,
                    'paid_amount' => 0,
                    'due_amount' => 0,
                    'payment_status' => 'pending',
                ]);

                $subtotal = 0;
                foreach ($products->take(3) as $product) {
                    $quantity = rand(10, 50);
                    $unitCost = rand(100, 500);
                    $itemSubtotal = $quantity * $unitCost;
                    $subtotal += $itemSubtotal;

                    PurchaseOrderItem::create([
                        'tenant_id' => tenant('id'),
                        'purchase_order_id' => $po->id,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'received_quantity' => $quantity, // Fully received
                        'unit_cost' => $unitCost,
                        'discount_rate' => 0,
                        'discount_amount' => 0,
                        'tax_rate' => 0,
                        'tax_amount' => 0,
                        'subtotal' => $itemSubtotal,
                        'total_amount' => $itemSubtotal,
                    ]);

                    // Record stock IN transaction
                    $this->stockService->recordTransaction(
                        $product,
                        $warehouse,
                        StockLedger::TYPE_IN,
                        $quantity,
                        $unitCost,
                        PurchaseOrder::class,
                        $po->id,
                        "Demo Purchase: {$po->po_number}"
                    );

                    // Update product stock
                    $product->increment('stock_quantity', $quantity);
                }

                $po->update([
                    'subtotal' => $subtotal,
                    'total_amount' => $subtotal,
                    'status' => PurchaseOrder::STATUS_RECEIVED,
                    'received_date' => now()->subDays(10 + $i)->toDateString(),
                ]);

                $this->info("  Created Purchase Order: {$po->po_number}");
            }

            // Create demo sales orders (Stock OUT) - non-POS
            $this->info('Creating demo sales orders...');
            $orderTypes = ['online', 'wholesale', 'retail'];

            for ($i = 1; $i <= 4; $i++) {
                $orderType = $orderTypes[($i - 1) % 3];
                $orderDate = now()->subDays(5 + $i)->toDateString();

                $salesOrder = SalesOrder::create([
                    'tenant_id' => tenant('id'),
                    'customer_id' => $customer->id,
                    'warehouse_id' => $warehouse->id,
                    'order_number' => 'SO-DEMO-'.str_pad($i, 4, '0', STR_PAD_LEFT),
                    'order_date' => $orderDate,
                    'order_type' => $orderType,
                    'status' => SalesOrder::STATUS_COMPLETED,
                    'subtotal' => 0,
                    'discount_rate' => 0,
                    'discount_amount' => 0,
                    'tax_rate' => 0,
                    'tax_amount' => 0,
                    'shipping_cost' => 0,
                    'total_amount' => 0,
                    'paid_amount' => 0,
                    'due_amount' => 0,
                    'payment_status' => 'paid',
                    'payment_method' => 'cash',
                    'completed_at' => $orderDate,
                    'created_by' => auth()->id() ?? 1,
                ]);

                $subtotal = 0;
                foreach ($products->take(2) as $product) {
                    $quantity = rand(1, 10);
                    $unitPrice = rand(500, 1000);
                    $itemSubtotal = $quantity * $unitPrice;
                    $subtotal += $itemSubtotal;

                    SalesOrderItem::create([
                        'tenant_id' => tenant('id'),
                        'sales_order_id' => $salesOrder->id,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'unit_cost' => $product->cost_price ?? $unitPrice * 0.6, // 60% of sale price as cost
                        'discount_rate' => 0,
                        'discount_amount' => 0,
                        'tax_rate' => 0,
                        'tax_amount' => 0,
                        'subtotal' => $itemSubtotal,
                        'total_amount' => $itemSubtotal,
                    ]);

                    // Record stock OUT transaction
                    if ($product->track_inventory) {
                        $unitCost = $product->cost_price ?? $unitPrice * 0.6;
                        $this->stockService->recordTransaction(
                            $product,
                            $warehouse,
                            StockLedger::TYPE_OUT,
                            $quantity,
                            $unitCost,
                            SalesOrder::class,
                            $salesOrder->id,
                            "Demo Sale ({$orderType}): {$salesOrder->order_number}"
                        );

                        // Update product stock
                        $product->decrement('stock_quantity', $quantity);
                    }
                }

                $salesOrder->update([
                    'subtotal' => $subtotal,
                    'total_amount' => $subtotal,
                    'paid_amount' => $subtotal,
                ]);

                $this->info("  Created Sales Order: {$salesOrder->order_number} ({$orderType})");
            }

            DB::commit();
            $this->info('Demo data added successfully!');
            $this->info('Created:');
            $this->info('  - 3 Purchase Orders (Stock IN)');
            $this->info('  - 4 Sales Orders (Stock OUT: online, wholesale, retail)');
            $this->info('Visit /stock-ledger to see the data.');

            return 0;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Error creating demo data: '.$e->getMessage());
            $this->error($e->getTraceAsString());

            return 1;
        }
    }
}
