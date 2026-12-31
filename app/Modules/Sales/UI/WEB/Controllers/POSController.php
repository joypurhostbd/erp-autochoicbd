<?php

declare(strict_types=1);

namespace App\Modules\Sales\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Models\Customer;
use App\Modules\Hr\Models\Employee;
use App\Modules\Sales\Contracts\PosServiceInterface;
use App\Modules\Sales\Dtos\QuickCreateCustomerDto;
use App\Modules\Sales\Dtos\RefreshPosStockDto;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Requests\QuickCreatePosCustomerRequest;
use App\Modules\Sales\Requests\RefreshPosStockRequest;
use Illuminate\Http\Request;

class POSController extends Controller
{
    public function __construct(
        protected PosServiceInterface $posService
    ) {}

    /**
     * Display the POS interface.
     * Delegates all data loading to PosService::getInitialData().
     */
    public function index(Request $request)
    {
        $requestWarehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;
        $requestCustomerId = $request->filled('customer_id') ? (int) $request->customer_id : null;

        $exchangeReturn = null;
        if ($request->filled('exchange_return_id')) {
            $exchangeReturn = SalesReturn::with(['customer', 'salesOrder'])
                ->where('id', (int) $request->exchange_return_id)
                ->whereNull('replacement_sales_order_id')
                ->whereNotIn('status', [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REJECTED])
                ->first();

            if ($exchangeReturn) {
                if ($exchangeReturn->customer_id) {
                    $requestCustomerId = (int) $exchangeReturn->customer_id;
                }
                if ($exchangeReturn->warehouse_id) {
                    $requestWarehouseId = (int) $exchangeReturn->warehouse_id;
                }
            }
        }

        $dto = $this->posService->getInitialData($requestWarehouseId, $requestCustomerId);

        $currentUser = auth()->user();
        $employees = Employee::where('status', 'active')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
        $defaultEmployeeId = $currentUser?->linked_employee?->id ?? ($currentUser?->employee_id ?? null);
        $canAssignAnyStaff = $currentUser ? ($currentUser->hasRole('admin') || $currentUser->hasRole('manager') || $currentUser->can('can_edit_all_customers') || $currentUser->can('customers.manage-all')) : false;

        $defaultCustomer = $dto->defaultCustomerId
            ? $dto->customers->firstWhere('id', $dto->defaultCustomerId)
            : null;

        return view('pos.index', [
            'customers' => $dto->customers,
            'defaultCustomer' => $defaultCustomer,
            'warehouses' => $dto->warehouses,
            'categories' => $dto->categories,
            'products' => $dto->products,
            'users' => $dto->users,
            'defaultWarehouse' => $dto->defaultWarehouse,
            'banks' => $dto->banks,
            'emiPlans' => $dto->emiPlans,
            'defaultCustomerId' => $dto->defaultCustomerId,
            'hideSerialBatchField' => $dto->hideSerialBatchField,
            'storeCurrency' => $dto->storeCurrency,
            'employees' => $employees,
            'defaultEmployeeId' => $defaultEmployeeId,
            'canAssignAnyStaff' => $canAssignAnyStaff,
            'exchangeReturn' => $exchangeReturn,
        ]);
    }

    /**
     * Quick create customer from POS.
     * Delegates to PosService::quickCreateCustomer() via FormRequest + DTO.
     */
    public function quickCreateCustomer(QuickCreatePosCustomerRequest $request)
    {
        $dto = QuickCreateCustomerDto::fromRequest($request);
        $customer = $this->posService->quickCreateCustomer($dto);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone ?? '',
                'email' => $customer->email ?? '',
                'address' => $customer->address ?? '',
                'loyalty_points' => $customer->loyalty_points ?? 0,
            ],
            'message' => 'Customer created successfully',
        ], 201);
    }

    /**
     * Refresh product stock for POS page (AJAX endpoint).
     * Delegates to PosService::refreshStock() via FormRequest + DTO.
     */
    public function refreshProductStock(RefreshPosStockRequest $request)
    {
        $dto = RefreshPosStockDto::fromRequest($request);
        $result = $this->posService->refreshStock($dto);

        $statusCode = $result['status_code'] ?? 200;
        unset($result['status_code']);

        return response()->json($result, $statusCode);
    }
}
