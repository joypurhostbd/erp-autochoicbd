<?php

declare(strict_types=1);

namespace App\Modules\Inventory\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Actions\TransferStockAction;
use App\Modules\Inventory\Dtos\TransferStockDto;
use App\Modules\Inventory\Requests\TransferStockRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class TransferController extends Controller
{
    public function store(TransferStockRequest $request, TransferStockAction $action): JsonResponse|RedirectResponse
    {
        $dto = TransferStockDto::fromRequest($request);

        try {
            $result = $action->run($dto);

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Stock transferred successfully.',
                    'data' => [
                        'reference' => $result['reference'],
                        'from_warehouse_id' => $result['from_warehouse_id'],
                        'to_warehouse_id' => $result['to_warehouse_id'],
                        'out_ledgers' => $result['out_ledgers'],
                        'in_ledgers' => $result['in_ledgers'],
                    ],
                ], 201);
            }

            return redirect()
                ->route('inventory.ledger')
                ->with('success', 'Stock transferred successfully. Reference: '.$result['reference']);
        } catch (\InvalidArgumentException $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }
}
