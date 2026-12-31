<?php

namespace App\Modules\Product\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductWarranty;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Sales\Models\SalesOrder;
use App\Services\QuerySearchService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ProductWarrantyController extends Controller
{
    protected StockService $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

    public function index(Request $request)
    {
        $hasClaimStage = Schema::hasColumn('product_warranties', 'claim_stage');

        $query = ProductWarranty::query()->with(['product', 'customer', 'salesOrder', 'supplier'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            if ($request->get('status') === 'active') {
                $query->active();
            } elseif ($request->get('status') === 'expired') {
                $query->where(function ($q) {
                    $q->where('status', ProductWarranty::STATUS_EXPIRED)
                        ->orWhere(function ($q2) {
                            $q2->where('status', ProductWarranty::STATUS_ACTIVE)->whereDate('end_date', '<', now());
                        });
                });
            } elseif ($request->get('status') === 'returned') {
                $query->returned();
            } elseif ($request->get('status') === 'in_claim' && $hasClaimStage) {
                $query->whereNotNull('claim_stage')
                    ->where('claim_stage', '!=', ProductWarranty::STAGE_COLLECTED);
            } else {
                $query->where('status', $request->get('status'));
            }
        }

        if ($hasClaimStage && $request->filled('claim_stage')) {
            $query->where('claim_stage', $request->get('claim_stage'));
        }

        if ($request->filled('search')) {
            app(QuerySearchService::class)->apply($query, $request->get('search'), ['product_name', 'serial_imei'], function ($group, $pattern, $term) {
                $group->orWhereHas('customer', fn ($c) => app(QuerySearchService::class)->applyCustomerSearch($c, $term));
                $group->orWhereHas('product', fn ($p) => app(QuerySearchService::class)->applyProductSearch($p, $term, false, false));
            });
        }

        $warranties = $query->paginate(20)->withQueryString();
        $activeCount = ProductWarranty::active()->count();
        $expiredCount = ProductWarranty::query()->where(function ($q) {
            $q->where('status', ProductWarranty::STATUS_EXPIRED)
                ->orWhere(function ($q2) {
                    $q2->where('status', ProductWarranty::STATUS_ACTIVE)->whereDate('end_date', '<', now());
                });
        })->count();
        $returnedCount = ProductWarranty::returned()->count();
        $inClaimCount = $hasClaimStage
            ? ProductWarranty::query()->whereNotNull('claim_stage')->where('claim_stage', '!=', ProductWarranty::STAGE_COLLECTED)->count()
            : 0;

        if ($request->ajax() || $request->wantsJson()) {
            $claimStageLabels = $hasClaimStage ? [
                ProductWarranty::STAGE_RECEIVED_FROM_CUSTOMER => 'Received from customer',
                ProductWarranty::STAGE_SENT_TO_SUPPLIER => 'Sent to supplier',
                ProductWarranty::STAGE_AT_SUPPLIER => 'At supplier',
                ProductWarranty::STAGE_RETURNED_FROM_SUPPLIER => 'Returned from supplier',
                ProductWarranty::STAGE_READY_FOR_PICKUP => 'Ready for pickup',
                ProductWarranty::STAGE_COLLECTED => 'Collected',
            ] : [];
            $tbody = view('product-warranty.partials.tbody', compact('warranties', 'hasClaimStage', 'claimStageLabels'))->render();
            $pagination = view('product-warranty.partials.pagination', compact('warranties'))->render();

            return response()->json(compact('tbody', 'pagination'));
        }

        return view('product-warranty.index', compact('warranties', 'activeCount', 'expiredCount', 'returnedCount', 'inClaimCount', 'hasClaimStage'));
    }

    public function create(Request $request)
    {
        $products = Product::query()->orderBy('name')->get(['id', 'name', 'sku', 'warranty']);
        $salesOrder = null;
        $customerId = $request->get('customer_id');
        $salesOrderId = $request->get('sales_order_id');
        if ($salesOrderId) {
            $salesOrder = SalesOrder::query()->with('customer')->find($salesOrderId);
            if ($salesOrder && $salesOrder->customer_id && ! $customerId) {
                $customerId = (string) $salesOrder->customer_id;
            }
        }

        return view('product-warranty.create', compact('products', 'salesOrder', 'customerId', 'salesOrderId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'nullable|exists:products,id',
            'sales_order_id' => 'nullable|exists:sales_orders,id',
            'customer_id' => 'nullable|exists:customers,id',
            'product_name' => 'required|string|max:255',
            'warranty_type' => 'nullable|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'serial_imei' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:2000',
        ]);

        $validated['status'] = ProductWarranty::STATUS_ACTIVE;
        if ($validated['end_date'] && Carbon::parse($validated['end_date'])->isPast()) {
            $validated['status'] = ProductWarranty::STATUS_EXPIRED;
        }

        ProductWarranty::query()->create($validated);

        return redirect()->route('product-warranty.index')->with('success', 'Warranty registered successfully.');
    }

    public function show(ProductWarranty $productWarranty)
    {
        $productWarranty->load(['product', 'customer', 'salesOrder', 'supplier']);
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get();

        // Default supplier for "Send to supplier": from product's purchase history (most recent PO with this product)
        $defaultSupplierId = null;
        if ($productWarranty->product_id) {
            $po = PurchaseOrder::query()->whereHas('items', fn ($q) => $q->where('product_id', $productWarranty->product_id))
                ->orderByDesc('order_date')
                ->first();
            if ($po) {
                $defaultSupplierId = $po->supplier_id;
            }
        }

        return view('product-warranty.show', compact('productWarranty', 'suppliers', 'defaultSupplierId'));
    }

    public function returnForm(ProductWarranty $productWarranty)
    {
        if ($productWarranty->status !== ProductWarranty::STATUS_ACTIVE) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Only active warranties can be returned.');
        }
        if ($productWarranty->end_date->isPast()) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Warranty has expired.');
        }

        return view('product-warranty.return', compact('productWarranty'));
    }

    public function processReturn(Request $request, ProductWarranty $productWarranty)
    {
        if ($productWarranty->status !== ProductWarranty::STATUS_ACTIVE) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Only active warranties can be returned.');
        }
        if ($productWarranty->end_date->isPast()) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Warranty has expired.');
        }

        $request->validate(['return_notes' => 'nullable|string|max:2000']);

        $productWarranty->update([
            'status' => ProductWarranty::STATUS_RETURNED,
            'returned_at' => now(),
            'return_notes' => $request->get('return_notes'),
            'returned_by' => auth()->id(),
        ]);

        // Add product back to stock when warranty return is processed
        $productWarranty->load(['product', 'salesOrder.warehouse', 'salesOrderItem']);
        $product = $productWarranty->product;
        if ($product && $product->track_inventory) {
            $salesOrder = $productWarranty->salesOrder;
            $warehouse = $salesOrder && $salesOrder->warehouse
                ? $salesOrder->warehouse
                : Warehouse::query()->where('is_active', true)->where('is_default', true)->first()
                    ?? Warehouse::query()->where('is_active', true)->first();
            if ($warehouse) {
                $item = $productWarranty->salesOrderItem;
                $quantity = $item ? (float) $item->quantity : 1;
                $unitCost = $item && (float) ($item->unit_cost ?? 0) > 0
                    ? (float) $item->unit_cost
                    : (float) ($product->cost_price ?? 0);
                $this->stockService->recordTransaction(
                    $product,
                    $warehouse,
                    StockLedger::TYPE_IN,
                    $quantity,
                    $unitCost,
                    ProductWarranty::class,
                    $productWarranty->id,
                    'Warranty return: '.($productWarranty->product_name ?? $product->name)
                );
            }
        }

        // Restore serial/IMEI so the number is available again for future sales
        $productWarranty->load('salesOrderItem');
        $serialImei = trim((string) ($productWarranty->serial_imei ?? ''));
        if ($serialImei === '' && $productWarranty->salesOrderItem) {
            $serialImei = trim((string) ($productWarranty->salesOrderItem->serial_imei ?? ''));
        }
        if ($serialImei !== '' && $productWarranty->product_id) {
            $productId = $productWarranty->product_id;
            $tenantId = tenant('id');
            foreach (array_filter(array_map('trim', explode(',', $serialImei))) as $serialNumber) {
                if ($serialNumber === '') {
                    continue;
                }
                ProductSerial::query()->updateOrCreate(
                    [
                        'tenant_id' => $tenantId,
                        'product_id' => $productId,
                        'serial_number' => $serialNumber,
                    ],
                    [
                        'status' => ProductSerial::STATUS_AVAILABLE,
                        'warehouse_id' => null,
                        'sales_order_item_id' => null,
                    ]
                );
            }
        }

        return redirect()->route('product-warranty.show', $productWarranty)->with('success', 'Product has been returned under warranty and added back to stock. Serial/IMEI restored to available.');
    }

    public function receiveFromCustomer(Request $request, ProductWarranty $productWarranty)
    {
        if (! Schema::hasColumn('product_warranties', 'claim_stage')) {
            return redirect()->route('product-warranty.show', $productWarranty)
                ->with('error', 'Warranty claim workflow is not set up. Run tenant migrations: php artisan tenants:migrate --force');
        }
        if ($productWarranty->status !== ProductWarranty::STATUS_ACTIVE) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Only active warranties can be processed.');
        }
        if ($productWarranty->end_date->isPast()) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Warranty has expired.');
        }
        $request->validate(['notes' => 'nullable|string|max:2000']);
        $productWarranty->update([
            'claim_stage' => ProductWarranty::STAGE_RECEIVED_FROM_CUSTOMER,
            'received_from_customer_at' => now(),
            'received_from_customer_notes' => $request->get('notes'),
        ]);

        return redirect()->route('product-warranty.show', $productWarranty)->with('success', 'Product received from customer. You can now send it to the supplier.');
    }

    public function sendToSupplier(Request $request, ProductWarranty $productWarranty)
    {
        if (! Schema::hasColumn('product_warranties', 'claim_stage')) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Warranty claim workflow is not set up. Run tenant migrations: php artisan tenants:migrate --force');
        }
        $stage = $productWarranty->claim_stage ?? ProductWarranty::STAGE_WITH_CUSTOMER;
        if (! in_array($stage, [ProductWarranty::STAGE_RECEIVED_FROM_CUSTOMER], true)) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Product must be received from customer first.');
        }
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'notes' => 'nullable|string|max:2000',
        ]);
        $productWarranty->update([
            'claim_stage' => ProductWarranty::STAGE_SENT_TO_SUPPLIER,
            'supplier_id' => $request->supplier_id,
            'sent_to_supplier_at' => now(),
            'sent_to_supplier_notes' => $request->get('notes'),
        ]);

        return redirect()->route('product-warranty.show', $productWarranty)->with('success', 'Recorded: product sent to supplier. When the supplier has it, mark "At supplier". When they send it back, mark "Returned from supplier".');
    }

    public function markAtSupplier(Request $request, ProductWarranty $productWarranty)
    {
        if (! Schema::hasColumn('product_warranties', 'claim_stage')) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Warranty claim workflow is not set up. Run tenant migrations: php artisan tenants:migrate --force');
        }
        $stage = $productWarranty->claim_stage ?? ProductWarranty::STAGE_WITH_CUSTOMER;
        if (! in_array($stage, [ProductWarranty::STAGE_SENT_TO_SUPPLIER], true)) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Product must be sent to supplier first.');
        }
        $productWarranty->update([
            'claim_stage' => ProductWarranty::STAGE_AT_SUPPLIER,
        ]);

        return redirect()->route('product-warranty.show', $productWarranty)->with('success', 'Marked: product at supplier. When the supplier sends it back, mark "Returned from supplier".');
    }

    public function returnedFromSupplier(Request $request, ProductWarranty $productWarranty)
    {
        if (! Schema::hasColumn('product_warranties', 'claim_stage')) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Warranty claim workflow is not set up. Run tenant migrations: php artisan tenants:migrate --force');
        }
        $stage = $productWarranty->claim_stage ?? ProductWarranty::STAGE_WITH_CUSTOMER;
        if (! in_array($stage, [ProductWarranty::STAGE_SENT_TO_SUPPLIER, ProductWarranty::STAGE_AT_SUPPLIER], true)) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Product must be sent to supplier first.');
        }
        $request->validate(['notes' => 'nullable|string|max:2000']);
        $productWarranty->update([
            'claim_stage' => ProductWarranty::STAGE_RETURNED_FROM_SUPPLIER,
            'returned_from_supplier_at' => now(),
            'returned_from_supplier_notes' => $request->get('notes'),
        ]);

        return redirect()->route('product-warranty.show', $productWarranty)->with('success', 'Product received from supplier. Notify the customer that it is ready for pickup.');
    }

    public function notifyCustomer(Request $request, ProductWarranty $productWarranty)
    {
        if (! Schema::hasColumn('product_warranties', 'claim_stage')) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Warranty claim workflow is not set up. Run tenant migrations: php artisan tenants:migrate --force');
        }
        $stage = $productWarranty->claim_stage ?? ProductWarranty::STAGE_WITH_CUSTOMER;
        if (! in_array($stage, [ProductWarranty::STAGE_RETURNED_FROM_SUPPLIER], true)) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Product must be returned from supplier first.');
        }
        $request->validate(['notes' => 'nullable|string|max:2000']);
        $productWarranty->update([
            'claim_stage' => ProductWarranty::STAGE_READY_FOR_PICKUP,
            'notified_customer_at' => now(),
            'notified_customer_notes' => $request->get('notes'),
        ]);

        return redirect()->route('product-warranty.show', $productWarranty)->with('success', 'Customer notified. When they collect the product, mark "Collected by customer".');
    }

    public function markCollected(Request $request, ProductWarranty $productWarranty)
    {
        if (! Schema::hasColumn('product_warranties', 'claim_stage')) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Warranty claim workflow is not set up. Run tenant migrations: php artisan tenants:migrate --force');
        }
        $stage = $productWarranty->claim_stage ?? ProductWarranty::STAGE_WITH_CUSTOMER;
        if (! in_array($stage, [ProductWarranty::STAGE_READY_FOR_PICKUP, ProductWarranty::STAGE_RETURNED_FROM_SUPPLIER], true)) {
            return redirect()->route('product-warranty.show', $productWarranty)->with('error', 'Product must be ready for pickup or returned from supplier first.');
        }
        $request->validate(['notes' => 'nullable|string|max:2000']);
        $productWarranty->update([
            'claim_stage' => ProductWarranty::STAGE_COLLECTED,
            'status' => ProductWarranty::STATUS_ACTIVE,
            'collected_at' => now(),
            'collected_notes' => $request->get('notes'),
        ]);

        return redirect()->route('product-warranty.show', $productWarranty)->with('success', 'Customer has collected the product. Warranty claim closed.');
    }
}
