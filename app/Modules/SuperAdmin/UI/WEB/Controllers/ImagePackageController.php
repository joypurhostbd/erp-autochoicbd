<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Actions\RechargeTenantImageAction;
use App\Modules\SuperAdmin\Models\ImagePackage;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantImageTransaction;
use App\Modules\SuperAdmin\Models\TenantImageWallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ImagePackageController extends Controller
{
    /**
     * Display Image Packages and Tenant Wallet fleet overview.
     */
    public function index(): View
    {
        $packages = ImagePackage::on('central')->orderBy('sort_order')->get();
        $wallets = TenantImageWallet::on('central')->with('tenant')->orderByDesc('updated_at')->paginate(25);
        $tenants = Tenant::on('central')->orderBy('id')->get();
        $recentTransactions = TenantImageTransaction::on('central')->orderByDesc('id')->limit(30)->get();

        return view('super-admin.image-packages.index', compact('packages', 'wallets', 'tenants', 'recentTransactions'));
    }

    /**
     * Store a newly created image package in central storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'credits' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'cost_per_image' => 'nullable|numeric|min:0',
            'badge' => 'nullable|string|max:50',
            'features' => 'nullable|array',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ]);

        if (empty($validated['cost_per_image']) && $validated['credits'] > 0) {
            $validated['cost_per_image'] = round($validated['price'] / $validated['credits'], 4);
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        ImagePackage::on('central')->create($validated);

        return redirect()->route('super-admin.image-packages.index')
            ->with('success', 'Image Package created successfully.');
    }

    /**
     * Update the specified image package.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $package = ImagePackage::on('central')->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'credits' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'cost_per_image' => 'nullable|numeric|min:0',
            'badge' => 'nullable|string|max:50',
            'features' => 'nullable|array',
            'sort_order' => 'nullable|integer',
        ]);

        if (empty($validated['cost_per_image']) && $validated['credits'] > 0) {
            $validated['cost_per_image'] = round($validated['price'] / $validated['credits'], 4);
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        $package->update($validated);

        return redirect()->route('super-admin.image-packages.index')
            ->with('success', 'Image Package updated successfully.');
    }

    /**
     * Remove the specified package.
     */
    public function destroy(int $id): RedirectResponse
    {
        $package = ImagePackage::on('central')->findOrFail($id);
        $package->delete();

        return redirect()->route('super-admin.image-packages.index')
            ->with('success', 'Image Package deleted successfully.');
    }

    /**
     * Adjust or Top-up Tenant Image Wallet manually from Super Admin.
     */
    public function adjustWallet(Request $request, RechargeTenantImageAction $action): RedirectResponse
    {
        $request->validate([
            'tenant_id' => 'required|string|exists:central.tenants,id',
            'credits' => 'required|integer',
            'notes' => 'nullable|string|max:255',
        ]);

        $tenantId = (string) $request->input('tenant_id');
        $credits = (int) $request->input('credits');
        $notes = (string) ($request->input('notes') ?: 'Manual adjustment by Super Admin');

        $result = $action->run(
            tenantId: $tenantId,
            creditsToAdd: $credits,
            amount: 0.00,
            paymentMethod: 'super_admin_manual',
            referenceId: 'ADJUST_'.strtoupper(bin2hex(random_bytes(4))),
            description: $notes,
            createdBy: Auth::id()
        );

        if ($result['success']) {
            return redirect()->route('super-admin.image-packages.index')
                ->with('success', "Tenant wallet adjusted. New balance: {$result['new_balance']} credits.");
        }

        return redirect()->route('super-admin.image-packages.index')
            ->with('error', $result['message']);
    }
}
