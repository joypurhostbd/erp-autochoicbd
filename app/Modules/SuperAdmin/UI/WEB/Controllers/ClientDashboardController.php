<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Actions\GetClientDashboardAction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientDashboardController extends Controller
{
    public function index(Request $request, GetClientDashboardAction $action)
    {
        $user = Auth::user();
        $data = $action->run($user);

        return view('client.dashboard', $data);
    }
}
