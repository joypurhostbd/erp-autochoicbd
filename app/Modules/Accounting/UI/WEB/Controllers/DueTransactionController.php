<?php

declare(strict_types=1);

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Actions\GetDueTransactionsAction;
use App\Modules\Accounting\Dtos\DueTransactionFilterDto;
use Illuminate\Http\Request;

class DueTransactionController extends Controller
{
    /**
     * Display due transactions hub (sales & purchase dues, collections & payments).
     */
    public function index(Request $request, GetDueTransactionsAction $action)
    {
        $dto = DueTransactionFilterDto::fromRequest($request);
        $data = $action->run($dto);

        return view('due-transactions.index', $data);
    }
}
