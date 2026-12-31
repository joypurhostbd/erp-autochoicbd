<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Models\Invoice;
use App\Modules\SuperAdmin\Actions\PurchaseResourceAddonAction;
use App\Modules\SuperAdmin\Actions\RechargeTenantImageAction;
use App\Modules\SuperAdmin\Actions\RechargeTenantSmsAction;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessCentralPaymentWebhookAction extends Action
{
    /**
     * Idempotently process central payment gateway webhook and fulfill subscriptions/addons.
     *
     * @param  array<string, mixed>  $gatewayPayload
     * @return array<string, mixed>
     */
    public function run(
        int $invoiceId,
        string $paymentMethod,
        string $transactionReference,
        float $amountPaid,
        array $gatewayPayload = []
    ): array {
        return DB::connection('central')->transaction(function () use (
            $invoiceId,
            $paymentMethod,
            $transactionReference,
            $amountPaid

        ) {
            /** @var Invoice $invoice */
            $invoice = Invoice::on('central')
                ->where('id', $invoiceId)
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotency check: if invoice is already settled with this reference
            if ($invoice->isPaid() && $invoice->payment_reference === $transactionReference) {
                return [
                    'success' => true,
                    'is_duplicate' => true,
                    'message' => 'Invoice already fulfilled. (Idempotent replay)',
                    'invoice' => $invoice,
                ];
            }

            // 1. Update Invoice Payment Attributes
            $invoice->paid_amount = $amountPaid;
            $invoice->due_amount = max(0.0, (float) $invoice->total_amount - $amountPaid);
            $invoice->payment_method = $paymentMethod;
            $invoice->payment_reference = $transactionReference;
            $invoice->paid_at = now();
            $invoice->status = Invoice::STATUS_PAID;
            $invoice->save();

            $tenant = null;
            if (! empty($invoice->tenant_id)) {
                $tenant = Tenant::on('central')->find($invoice->tenant_id);
            }

            $fulfillmentType = 'general';

            // 2. Fulfill SMS Package Invoices
            if (str_contains(strtolower((string) $invoice->plan_name), 'sms package') || str_contains(strtolower((string) $invoice->plan_name), 'sms custom') || str_contains(strtolower((string) $invoice->notes), 'sms credits')) {
                $fulfillmentType = 'sms_recharge';
                if ($tenant) {
                    preg_match('/(\d+)\s*(?:Credits|SMS)/i', (string) ($invoice->plan_name.' '.$invoice->notes), $matches);
                    $credits = ! empty($matches[1]) ? (int) $matches[1] : 500;

                    $costPerSms = ($credits > 0 && $amountPaid > 0) ? round($amountPaid / $credits, 4) : null;

                    $rechargeAction = app(RechargeTenantSmsAction::class);
                    $rechargeAction->run(
                        tenantId: $tenant->id,
                        credits: $credits,
                        amount: $amountPaid,
                        paymentMethod: $paymentMethod,
                        referenceId: $transactionReference,
                        description: "Payment received for Invoice #{$invoice->id} via {$paymentMethod}",
                        costPerSms: $costPerSms
                    );
                }
            }
            // 3. Fulfill Image Package Invoices
            elseif (str_contains(strtolower((string) $invoice->plan_name), 'image package') || str_contains(strtolower((string) $invoice->plan_name), 'image custom') || str_contains(strtolower((string) $invoice->notes), 'image credits')) {
                $fulfillmentType = 'image_recharge';
                if ($tenant) {
                    preg_match('/(\d+)\s*(?:Credits|Image)/i', (string) ($invoice->plan_name.' '.$invoice->notes), $matches);
                    $credits = ! empty($matches[1]) ? (int) $matches[1] : 100;

                    $costPerImage = ($credits > 0 && $amountPaid > 0) ? round($amountPaid / $credits, 4) : null;

                    $rechargeAction = app(RechargeTenantImageAction::class);
                    $rechargeAction->run(
                        tenantId: $tenant->id,
                        creditsToAdd: $credits,
                        amount: $amountPaid,
                        paymentMethod: $paymentMethod,
                        referenceId: $transactionReference,
                        description: "Payment received for Invoice #{$invoice->id} via {$paymentMethod}",
                        costPerImage: $costPerImage
                    );
                }
            }
            // 4. Fulfill Resource Addons
            elseif (str_contains(strtolower((string) $invoice->plan_name), 'resource addon') || str_contains(strtolower((string) $invoice->notes), 'staff user') || str_contains(strtolower((string) $invoice->notes), 'warehouse')) {
                $fulfillmentType = 'resource_addon';
                if ($tenant) {
                    $addonAction = app(PurchaseResourceAddonAction::class);
                    if (str_contains(strtolower((string) $invoice->notes), 'staff user')) {
                        preg_match('/\+(\d+)\s*Staff/i', (string) $invoice->notes, $matches);
                        $qty = ! empty($matches[1]) ? (int) $matches[1] : 1;
                        $addonAction->run($tenant, 'users', $qty, 0.0);
                    } elseif (str_contains(strtolower((string) $invoice->notes), 'warehouse') || str_contains(strtolower((string) $invoice->notes), 'outlet')) {
                        preg_match('/\+(\d+)\s*Warehouse/i', (string) $invoice->notes, $matches);
                        $qty = ! empty($matches[1]) ? (int) $matches[1] : 1;
                        $addonAction->run($tenant, 'warehouses', $qty, 0.0);
                    }
                }
            }
            // 4. Fulfill Subscription Plans (Renewal / Upgrade)
            elseif ($tenant) {
                $fulfillmentType = 'subscription_renewal';

                // Lift suspension if tenant was suspended for non-payment
                $tenant->is_active = true;
                $tenant->is_suspended = false;
                $tenant->suspension_reason = null;

                // Check if invoice specified a new plan upgrade / change
                $targetPlan = null;
                if (! empty($invoice->plan_slug)) {
                    $targetPlan = Plan::on('central')->where('slug', $invoice->plan_slug)->first();
                    if ($targetPlan && $tenant->plan !== $targetPlan->slug) {
                        $tenant->plan = $targetPlan->slug;
                        $tenant->resource_limits = Tenant::getDefaultLimitsForPlan($targetPlan->slug);
                        $fulfillmentType = 'subscription_plan_change';
                    }
                }

                // Extend subscription end date
                $currentEnd = $tenant->subscription_ends_at;
                $baseDate = ($currentEnd && $currentEnd->isFuture()) ? $currentEnd : now();
                $isYearly = ($invoice->billing_period === 'yearly')
                    || ($targetPlan && $targetPlan->billing_period === 'yearly')
                    || str_contains(strtolower((string) $invoice->notes), 'yearly');
                $newEndsAt = $isYearly ? $baseDate->copy()->addYear() : $baseDate->copy()->addMonth();

                $tenant->subscription_ends_at = $newEndsAt;
                $tenant->save();

                // Update or create Central Subscription model
                $subscription = Subscription::on('central')
                    ->where('tenant_id', $tenant->id)
                    ->orderByDesc('id')
                    ->first();

                $billingPeriod = $isYearly ? 'yearly' : 'monthly';
                $subscriptionAmount = (float) $invoice->total_amount > 0
                    ? (float) $invoice->total_amount
                    : ($targetPlan ? $targetPlan->getPriceForPeriod($billingPeriod) : 0.0);

                if ($subscription) {
                    $subscription->status = Subscription::STATUS_ACTIVE;
                    $subscription->ends_at = $newEndsAt;
                    if ($targetPlan) {
                        $subscription->plan_id = $targetPlan->id;
                        $subscription->amount = $subscriptionAmount;
                        $subscription->billing_period = $billingPeriod;
                    }
                    $subscription->save();
                } elseif ($targetPlan) {
                    Subscription::on('central')->create([
                        'tenant_id' => $tenant->id,
                        'plan_id' => $targetPlan->id,
                        'status' => Subscription::STATUS_ACTIVE,
                        'starts_at' => now(),
                        'ends_at' => $newEndsAt,
                        'billing_period' => $billingPeriod,
                        'amount' => $subscriptionAmount,
                        'currency' => 'BDT',
                        'auto_renew' => true,
                    ]);
                }

                // Provision plan default SMS bonus if applicable
                $planSmsBonus = (int) ($targetPlan->default_sms_credits ?? 0);
                if ($planSmsBonus > 0) {
                    try {
                        app(RechargeTenantSmsAction::class)->run(
                            tenantId: (string) $tenant->id,
                            credits: $planSmsBonus,
                            amount: 0.0,
                            paymentMethod: 'plan_payment_bonus',
                            referenceId: 'inv_'.$invoice->id,
                            description: "Plan subscription bonus: +{$planSmsBonus} SMS from '{$targetPlan->name}' (Invoice #{$invoice->id})"
                        );
                    } catch (\Throwable $smsEx) {
                        Log::warning('ProcessCentralPaymentWebhookAction: Failed to credit SMS for plan payment: '.$smsEx->getMessage(), [
                            'tenant_id' => $tenant->id,
                            'invoice_id' => $invoice->id,
                        ]);
                    }
                }
            }

            Log::info("ProcessCentralPaymentWebhookAction: Fulfilled Invoice #{$invoice->id} ({$fulfillmentType}) for Tenant '{$invoice->tenant_id}' via {$paymentMethod} (Ref: {$transactionReference})");

            return [
                'success' => true,
                'is_duplicate' => false,
                'fulfillment_type' => $fulfillmentType,
                'invoice' => $invoice,
                'tenant' => $tenant,
            ];
        });
    }
}
