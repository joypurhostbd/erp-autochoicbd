<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Actions\ChangeTenantPlanAction;
use App\Modules\SuperAdmin\Actions\CreateTenantAction;
use App\Modules\SuperAdmin\Actions\DeleteTenantAction;
use App\Modules\SuperAdmin\Actions\TestTenantDbConnectionAction;
use App\Modules\SuperAdmin\Dtos\ChangePlanDto;
use App\Modules\SuperAdmin\Dtos\CreateTenantDto;
use App\Modules\SuperAdmin\Jobs\ProvisionTenantPipelineJob;
use App\Modules\SuperAdmin\Models\BackupDestination;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Requests\ChangePlanRequest;
use App\Modules\SuperAdmin\Requests\StoreTenantRequest;
use App\Modules\SuperAdmin\Requests\TestTenantDbRequest;
use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Modules\SuperAdmin\Services\TenantProvisioningTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TenantController extends Controller
{
    /**
     * Show the form for creating a new tenant.
     */
    public function create(GitManagerService $gitManagerService)
    {
        $this->authorize('create', Tenant::class);

        $plans = Plan::on('central')->where('is_active', true)->with('modules')->orderBy('sort_order')->get();
        $defaultPlan = $plans->first();
        $resourceLimits = $defaultPlan ? Tenant::getDefaultLimitsForPlan($defaultPlan->slug) : [];
        $existingUsers = User::on('central')->where('is_super_admin', false)->orderBy('name')->get();
        $activeStorageDestinations = BackupDestination::on('central')
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
        $availableGitRepositories = $gitManagerService->getAvailableGitRepositories();

        return view()->exists('super-admin.tenants.create')
            ? view('super-admin.tenants.create', compact('plans', 'resourceLimits', 'existingUsers', 'activeStorageDestinations', 'availableGitRepositories'))
            : view('tenants.create', compact('plans', 'resourceLimits', 'existingUsers', 'activeStorageDestinations', 'availableGitRepositories'));
    }

    /**
     * Store a newly created tenant.
     */
    public function store(
        StoreTenantRequest $request,
        CreateTenantAction $action
    ) {
        $this->authorize('create', Tenant::class);

        try {
            $dto = CreateTenantDto::fromValidated($request->validated());
            $result = $action->run($dto);

            if ($result['status'] === 'invoice_required') {
                $request->session()->put('pending_tenant_data', $result['pending_tenant_data']);

                return redirect()->route('super-admin.invoices.show', $result['invoice']->id)
                    ->with('info', 'Please complete payment to proceed with tenant creation.');
            }

            if (! empty($result['invoice'])) {
                return redirect()->route('super-admin.invoices.show', $result['invoice']->id)
                    ->with('success', "Tenant '{$result['tenant']->id}' created successfully! Invoice has been linked.");
            }

            return redirect()->route('super-admin.tenants')
                ->with('success', "Tenant '{$result['tenant']->id}' created successfully with domain '{$result['domain']}' and database '{$result['db_name']}'. Admin account created with email: {$result['admin_email']}");
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }
    }

    /**
     * Complete tenant creation after payment.
     */
    public function completeAfterPayment(
        Request $request,
        $invoiceId,
        TenantProvisioningTracker $tracker
    ) {
        $this->authorize('create', Tenant::class);

        $invoice = Invoice::on('central')->findOrFail($invoiceId);

        // Verify invoice is paid
        if (! $invoice->isPaid() && $invoice->status !== Invoice::STATUS_PARTIAL) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Invoice must be paid before creating tenant.'], 422);
            }

            return back()->withErrors(['error' => 'Invoice must be paid before creating tenant.']);
        }

        // Get pending tenant data from session
        $pendingData = $request->session()->get('pending_tenant_data');
        if (! $pendingData) {
            // Check if provisioning is already active or completed
            $existingStatus = $tracker->get($invoice->id);
            if ($existingStatus && ($existingStatus['is_completed'] || $existingStatus['status'] === 'in_progress')) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => true, 'data' => $existingStatus]);
                }

                return redirect()->route('super-admin.invoices.show', $invoice->id);
            }

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Tenant registration data not found in session.'], 422);
            }

            return back()->withErrors(['error' => 'Tenant data not found. Please fill the form again.']);
        }

        $pendingData['invoice_id'] = $invoice->id;
        $tenantId = (string) ($pendingData['id'] ?? 'tenant_'.time());

        // Initialize progress tracker state immediately
        $initialState = $tracker->init($invoice->id, $tenantId, $pendingData['domain'] ?? null);

        // Dispatch background provisioning pipeline with self-healing worker
        ProvisionTenantPipelineJob::dispatchWithSelfHealing($pendingData, $invoice->id, $tenantId);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Tenant provisioning initiated for '{$tenantId}'.",
                'invoice_id' => $invoice->id,
                'tenant_id' => $tenantId,
                'status' => $initialState,
            ]);
        }

        return redirect()->route('super-admin.invoices.show', $invoice->id)
            ->with('info', "Tenant provisioning initiated for '{$tenantId}'! You can monitor the real-time progress below.");
    }

    /**
     * Poll real-time provisioning status for an invoice.
     */
    public function provisioningStatus(Request $request, $invoiceId, TenantProvisioningTracker $tracker): JsonResponse
    {
        $this->authorize('create', Tenant::class);

        $status = $tracker->get($invoiceId);

        if (! $status) {
            $invoice = Invoice::on('central')->find($invoiceId);
            if ($invoice && ! empty($invoice->tenant_id)) {
                $status = [
                    'invoice_id' => (string) $invoiceId,
                    'tenant_id' => $invoice->tenant_id,
                    'status' => 'completed',
                    'step' => 5,
                    'progress' => 100,
                    'step_title' => 'Tenant is active and live.',
                    'is_completed' => true,
                    'has_failed' => false,
                    'error' => null,
                    'tenant_url' => $invoice->tenant_domain ? (str_starts_with($invoice->tenant_domain, 'http') ? $invoice->tenant_domain : "https://{$invoice->tenant_domain}") : null,
                    'tenant_admin_url' => route('super-admin.tenants.show', $invoice->tenant_id, false),
                    'logs' => ['[System] Tenant record is active and linked to this invoice.'],
                ];
            } else {
                $status = [
                    'invoice_id' => (string) $invoiceId,
                    'status' => 'idle',
                    'step' => 0,
                    'progress' => 0,
                    'step_title' => 'No active provisioning job found.',
                    'is_completed' => false,
                    'has_failed' => false,
                    'logs' => [],
                ];
            }
        }

        return response()->json($status);
    }

    /**
     * Test dedicated database connection credentials via AJAX.
     */
    public function testDbConnection(
        TestTenantDbRequest $request,
        TestTenantDbConnectionAction $action
    ) {
        $this->authorize('create', Tenant::class);

        $result = $action->run($request->validated());

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * Remove the specified tenant and its database.
     */
    public function destroy($id)
    {
        try {
            $tenant = Tenant::findOrFail($id);
            $tenantId = DeleteTenantAction::make()->run($tenant);

            return redirect()->route('super-admin.tenants')
                ->with('success', "Tenant '{$tenantId}' and its database deleted successfully.");
        } catch (\Exception $e) {
            \Log::error("Failed to delete tenant {$id}: ".$e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString(),
            ]);

            return back()
                ->withErrors(['error' => 'Failed to delete tenant: '.$e->getMessage()]);
        }
    }

    /**
     * Change (upgrade/downgrade) tenant subscription plan.
     */
    public function changePlan(ChangePlanRequest $request, string $id)
    {
        try {
            $dto = ChangePlanDto::fromRequest($request->validated(), $id);
            $result = app(ChangeTenantPlanAction::class)->run($dto);

            $message = "Tenant '{$id}' plan updated to '{$dto->planSlug}' successfully.";
            if ($result['invoice']) {
                $message .= " Invoice #{$result['invoice']->id} generated for billing.";
            }

            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            \Log::error("Failed to change plan for tenant {$id}: ".$e->getMessage());

            return redirect()->back()->withErrors(['error' => 'Failed to change plan: '.$e->getMessage()]);
        }
    }
}
