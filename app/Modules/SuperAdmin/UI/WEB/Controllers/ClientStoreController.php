<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Actions\ChangeTenantPlanAction;
use App\Modules\SuperAdmin\Actions\GenerateTenantSsoTokenAction;
use App\Modules\SuperAdmin\Actions\GetClientDashboardAction;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientStoreController extends Controller
{
    public function index(Request $request, GetClientDashboardAction $action)
    {
        $user = Auth::user();
        $data = $action->run($user);

        return view('client.stores.index', $data);
    }

    /**
     * Launch into the specific tenant store via secure 1-click SSO.
     */
    public function ssoLaunch(string $id, GenerateTenantSsoTokenAction $action)
    {
        $user = Auth::user();
        $tenant = Tenant::on('central')->findOrFail($id);

        $ssoUrl = $action->run($user, $tenant);

        return redirect()->away($ssoUrl);
    }

    /**
     * Show upgrade / downgrade page for a specific tenant store.
     */
    public function showUpgrade(string $id)
    {
        $user = Auth::user();
        $tenant = Tenant::on('central')->with(['domains', 'subscriptions.plan'])->findOrFail($id);

        $isSuperAdmin = method_exists($user, 'isSuperAdmin') ? $user->isSuperAdmin() : (bool) ($user->is_super_admin ?? false);
        $isOwner = $tenant->isOwnedBy($user);

        if (! $isSuperAdmin && ! $isOwner) {
            abort(403, 'Unauthorized access to this store.');
        }

        $plans = Plan::on('central')->where('is_active', true)->orderBy('price')->get();
        $currentPlan = $tenant->plan ? Plan::on('central')->where('slug', $tenant->plan)->first() : null;

        return view('client.stores.upgrade', compact('tenant', 'plans', 'currentPlan', 'user'));
    }

    /**
     * Handle plan change request from client portal.
     */
    public function changePlan(Request $request, string $id, ChangeTenantPlanAction $action)
    {
        $request->validate([
            'plan' => 'required|string|exists:central.plans,slug',
            'billing_period' => 'nullable|string|in:monthly,yearly',
        ]);

        $user = Auth::user();
        $tenant = Tenant::on('central')->findOrFail($id);

        $isSuperAdmin = method_exists($user, 'isSuperAdmin') ? $user->isSuperAdmin() : (bool) ($user->is_super_admin ?? false);
        $isOwner = $tenant->isOwnedBy($user);

        if (! $isSuperAdmin && ! $isOwner) {
            abort(403, 'Unauthorized access to this store.');
        }

        $plan = Plan::on('central')->where('slug', $request->input('plan'))->firstOrFail();

        $billingPeriod = strtolower((string) $request->input('billing_period', 'monthly'));
        if (! in_array($billingPeriod, ['monthly', 'yearly'], true)) {
            $billingPeriod = 'monthly';
        }

        $planPrice = $plan->getPriceForPeriod($billingPeriod);

        // If super admin or switching to a free plan, apply immediately
        if ($isSuperAdmin || $planPrice <= 0) {
            $action->run($tenant, $request->input('plan'), ['billing_period' => $billingPeriod]);

            return redirect()->route('client.stores.index')
                ->with('success', "Plan for store '{$tenant->id}' updated successfully.");
        }

        // For paid plans requested by client owner, create pending invoice and redirect to payment checkout
        $billingEmail = $tenant->contact_email
            ?? $tenant->owner?->email
            ?? ($tenant->data['admin_email'] ?? $user->email);

        $invoice = Invoice::on('central')->create([
            'tenant_id' => $tenant->id,
            'tenant_name' => $tenant->id,
            'tenant_domain' => $tenant->domains->first()?->domain ?? $tenant->id,
            'plan_slug' => $plan->slug,
            'plan_name' => $plan->name,
            'billing_period' => $billingPeriod,
            'subtotal' => $planPrice,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'discount_rate' => 0,
            'discount_amount' => 0,
            'total_amount' => $planPrice,
            'due_amount' => $planPrice,
            'status' => Invoice::STATUS_PENDING,
            'billing_email' => $billingEmail,
            'billing_phone' => $tenant->contact_phone,
            'notes' => "Plan upgrade invoice for store {$tenant->id} to {$plan->name} (".ucfirst($billingPeriod).')',
            'invoice_date' => now(),
            'due_date' => now()->addDays(14),
        ]);

        return redirect()->route('central.invoices.payment', $invoice->id);
    }
}
