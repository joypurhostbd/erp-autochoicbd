<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\Accounting\Models\Invoice;
use App\Modules\SuperAdmin\Dtos\ChangePlanDto;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChangeTenantPlanAction extends Action
{
    public function run(ChangePlanDto|Tenant|array $dto, ?string $planSlug = null): array
    {
        if ($dto instanceof Tenant) {
            $dto = new ChangePlanDto(
                tenantId: $dto->id,
                planSlug: $planSlug ?? (string) $dto->plan,
            );
        } elseif (is_array($dto)) {
            $dto = new ChangePlanDto(
                tenantId: (string) ($dto['tenant_id'] ?? $dto['tenantId'] ?? ''),
                planSlug: (string) ($dto['plan_slug'] ?? $dto['planSlug'] ?? $planSlug ?? ''),
                billingPeriod: (string) ($dto['billing_period'] ?? $dto['billingPeriod'] ?? 'monthly'),
                generateInvoice: (bool) ($dto['generate_invoice'] ?? $dto['generateInvoice'] ?? true),
                notes: isset($dto['notes']) ? (string) $dto['notes'] : null,
            );
        }

        return $this->transaction(function () use ($dto) {
            $tenant = Tenant::on('central')->findOrFail($dto->tenantId);
            $plan = Plan::on('central')->where('slug', $dto->planSlug)->firstOrFail();

            $billingPeriod = in_array($dto->billingPeriod, ['monthly', 'yearly'], true)
                ? $dto->billingPeriod
                : ($plan->billing_period ?? 'monthly');

            $endsAt = $billingPeriod === 'yearly' ? now()->addYear() : now()->addMonth();

            // 1. Calculate resource limits for the new plan
            $resourceLimits = Tenant::getDefaultLimitsForPlan($plan->slug);

            // 2. Update Tenant record in central DB
            $tenant->update([
                'plan' => $plan->slug,
                'resource_limits' => $resourceLimits,
                'subscription_ends_at' => $endsAt,
            ]);

            // 3. Mark existing active subscriptions for this tenant as cancelled/superseded
            Subscription::where('tenant_id', $tenant->id)
                ->where('status', Subscription::STATUS_ACTIVE)
                ->update([
                    'status' => Subscription::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                    'cancel_reason' => 'Plan changed to '.$plan->name,
                ]);

            // 4. Create new Subscription record in central DB
            $subscription = Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => Subscription::STATUS_ACTIVE,
                'starts_at' => now(),
                'ends_at' => $endsAt,
                'billing_period' => $billingPeriod,
                'amount' => $plan->price,
                'currency' => 'BDT',
                'auto_renew' => true,
                'metadata' => [
                    'notes' => $dto->notes,
                    'previous_plan' => $tenant->getOriginal('plan'),
                    'changed_at' => now()->toIso8601String(),
                ],
            ]);

            // Provision SMS bonus if new plan provides default SMS credits
            $planSmsCredits = (int) ($plan->default_sms_credits ?? 0);
            if ($planSmsCredits > 0) {
                try {
                    app(RechargeTenantSmsAction::class)->run(
                        tenantId: (string) $tenant->id,
                        credits: $planSmsCredits,
                        amount: 0.0,
                        paymentMethod: 'plan_upgrade_bonus',
                        referenceId: 'plan_'.$plan->id,
                        description: "Plan upgrade bonus: +{$planSmsCredits} SMS from '{$plan->name}'",
                    );
                } catch (\Throwable $smsEx) {
                    Log::warning('ChangeTenantPlanAction: Failed to credit SMS for plan upgrade: '.$smsEx->getMessage(), [
                        'tenant_id' => $tenant->id,
                        'plan' => $plan->name,
                    ]);
                }
            }

            // 5. Generate Invoice if requested and plan price > 0
            $invoice = null;
            if ($dto->generateInvoice && (float) $plan->price > 0) {
                $billingEmail = $tenant->contact_email
                    ?? $tenant->owner?->email
                    ?? ($tenant->data['admin_email'] ?? null);

                $invoice = Invoice::create([
                    'tenant_id' => $tenant->id,
                    'tenant_name' => $tenant->id,
                    'tenant_domain' => $tenant->domains->first()?->domain ?? $tenant->id,
                    'plan_slug' => $plan->slug,
                    'plan_name' => $plan->name,
                    'subtotal' => $plan->price,
                    'tax_rate' => 0,
                    'tax_amount' => 0,
                    'discount_rate' => 0,
                    'discount_amount' => 0,
                    'total_amount' => $plan->price,
                    'due_amount' => $plan->price,
                    'status' => Invoice::STATUS_PENDING,
                    'billing_email' => $billingEmail ?? ('billing@'.($tenant->domains->first()?->domain ?? 'maccpro.test')),
                    'billing_phone' => $tenant->contact_phone,
                    'notes' => "Invoice generated for plan change to {$plan->name} ({$billingPeriod})",
                    'invoice_date' => now(),
                    'due_date' => now()->addDays(14),
                ]);
            }

            Log::info("ChangeTenantPlanAction: Tenant {$tenant->id} upgraded/downgraded to plan {$plan->slug}", [
                'tenant_id' => $tenant->id,
                'plan_slug' => $plan->slug,
                'subscription_id' => $subscription->id,
                'invoice_id' => $invoice?->id,
            ]);

            return [
                'tenant' => $tenant,
                'subscription' => $subscription,
                'invoice' => $invoice,
            ];
        });
    }
}
