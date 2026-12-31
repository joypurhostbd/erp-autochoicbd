<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Http\Request;

class SubTenantController extends Controller
{
    /**
     * Display a listing of sub-tenants or child domains for a given tenant.
     */
    public function index(Request $request)
    {
        $tenants = Tenant::query()->paginate(15);

        return view('super-admin.tenants', compact('tenants'));
    }
}
