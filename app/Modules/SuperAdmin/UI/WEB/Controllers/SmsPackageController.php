<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Actions\RechargeTenantSmsAction;
use App\Modules\SuperAdmin\Models\SmsPackage;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantSmsTransaction;
use App\Modules\SuperAdmin\Models\TenantSmsWallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SmsPackageController extends Controller
{
    /**
     * Display SMS Packages and Tenant Wallet fleet overview.
     */
    public function index()
    {
        $packages = SmsPackage::on('central')->orderBy('sort_order')->get();
        $wallets = TenantSmsWallet::on('central')->with('tenant')->orderByDesc('updated_at')->paginate(25);
        $tenants = Tenant::on('central')->orderBy('id')->get();
        $recentTransactions = TenantSmsTransaction::on('central')->orderByDesc('id')->limit(30)->get();

        return view('super-admin.sms.packages', compact('packages', 'wallets', 'tenants', 'recentTransactions'));
    }

    /**
     * Store new SMS package.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'credits' => 'required|integer|min:10',
            'price' => 'required|numeric|min:0',
            'cost_per_sms' => 'nullable|numeric|min:0',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ]);

        if (empty($validated['cost_per_sms']) && $validated['credits'] > 0) {
            $validated['cost_per_sms'] = round($validated['price'] / $validated['credits'], 4);
        }

        $validated['min_amount'] = isset($validated['min_amount']) && $validated['min_amount'] !== '' ? (float) $validated['min_amount'] : 0.0;
        $validated['max_amount'] = isset($validated['max_amount']) && $validated['max_amount'] !== '' ? (float) $validated['max_amount'] : null;
        $validated['is_active'] = $request->has('is_active');

        SmsPackage::on('central')->create($validated);

        return redirect()->route('super-admin.sms-packages.index')
            ->with('success', 'SMS Package created successfully.');
    }

    /**
     * Update existing SMS package.
     */
    public function update(Request $request, int $id)
    {
        $package = SmsPackage::on('central')->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'credits' => 'required|integer|min:10',
            'price' => 'required|numeric|min:0',
            'cost_per_sms' => 'nullable|numeric|min:0',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0',
            'sort_order' => 'nullable|integer',
        ]);

        if (empty($validated['cost_per_sms']) && $validated['credits'] > 0) {
            $validated['cost_per_sms'] = round($validated['price'] / $validated['credits'], 4);
        }

        $validated['min_amount'] = isset($validated['min_amount']) && $validated['min_amount'] !== '' ? (float) $validated['min_amount'] : 0.0;
        $validated['max_amount'] = isset($validated['max_amount']) && $validated['max_amount'] !== '' ? (float) $validated['max_amount'] : null;
        $validated['is_active'] = $request->has('is_active');

        $package->update($validated);

        return redirect()->route('super-admin.sms-packages.index')
            ->with('success', 'SMS Package updated successfully.');
    }

    /**
     * Adjust or Top-up Tenant SMS Wallet manually from Super Admin.
     */
    public function adjustWallet(Request $request, RechargeTenantSmsAction $action)
    {
        $request->validate([
            'tenant_id' => 'required|string|exists:central.tenants,id',
            'credits' => 'required|integer',
            'notes' => 'nullable|string|max:255',
        ]);

        $tenantId = (string) $request->input('tenant_id');
        $credits = (int) $request->input('credits');
        $notes = (string) ($request->input('notes') ?: 'Manual Super Admin adjustment');

        $action->run(
            tenantId: $tenantId,
            credits: $credits,
            amount: 0.0,
            paymentMethod: 'super_admin_manual',
            referenceId: 'ADMIN-ADJUST',
            description: $notes,
            createdBy: Auth::id()
        );

        return redirect()->route('super-admin.sms-packages.index')
            ->with('success', "Wallet balance adjusted by {$credits} SMS credits for tenant '{$tenantId}'.");
    }

    /**
     * Delete SMS package.
     */
    public function destroy(int $id)
    {
        $package = SmsPackage::on('central')->findOrFail($id);
        $package->delete();

        return redirect()->route('super-admin.sms-packages.index')
            ->with('success', 'SMS Package deleted successfully.');
    }
}
