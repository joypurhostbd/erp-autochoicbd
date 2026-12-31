<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\DepositWalletDto;
use App\Modules\Partner\Dtos\OnboardPartnerDto;
use App\Modules\Partner\Enums\PartnerContractStatus;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerBranding;
use App\Modules\Partner\Models\PartnerContract;
use App\Modules\Partner\Models\PartnerUser;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * SuperAdmin platform action to atomically onboard and provision a new Reseller Partner.
 */
class OnboardPartnerAction extends Action
{
    public function __construct(
        protected DepositWalletAction $depositAction,
    ) {}

    public function run(OnboardPartnerDto $dto): Partner
    {
        // 1. Uniqueness checks
        $existingPartner = Partner::where('slug', $dto->slug)->first();
        if ($existingPartner !== null) {
            throw ValidationException::withMessages([
                'slug' => ["Partner organization slug [{$dto->slug}] is already in use."],
            ]);
        }

        $existingUser = PartnerUser::where('email', $dto->owner_email)->first();
        if ($existingUser !== null) {
            throw ValidationException::withMessages([
                'owner_email' => ["User email [{$dto->owner_email}] is already registered."],
            ]);
        }

        return $this->transaction(function () use ($dto) {
            // 2. Create Partner
            /** @var Partner $partner */
            $partner = Partner::create([
                'name' => $dto->name,
                'slug' => $dto->slug,
                'tier' => $dto->tier,
                'status' => $dto->status,
                'contact_name' => $dto->contact_name,
                'contact_email' => $dto->contact_email,
                'contact_phone' => $dto->contact_phone,
                'max_tenants_quota' => $dto->max_tenants_quota,
                'notes' => $dto->notes,
                'metadata' => $dto->metadata,
            ]);

            // 3. Create Billing Account (Prepaid Wallet)
            /** @var PartnerBillingAccount $billingAccount */
            $billingAccount = PartnerBillingAccount::create([
                'partner_id' => $partner->id,
                'account_number' => 'WLT-'.strtoupper(Str::random(10)),
                'currency' => 'BDT',
                'cached_balance' => 0.00,
                'credit_limit' => $dto->credit_limit,
                'status' => 'active',
            ]);

            // 4. Create Wholesale Contract
            PartnerContract::create([
                'partner_id' => $partner->id,
                'platform_plan_id' => $dto->platform_plan_id,
                'contract_number' => 'CTR-'.strtoupper(Str::random(10)),
                'wholesale_price' => $dto->wholesale_price,
                'minimum_retail_price' => $dto->minimum_retail_price,
                'maximum_retail_discount_percent' => $dto->maximum_retail_discount_percent,
                'max_tenants' => $dto->contract_max_tenants,
                'allowed_modules' => $dto->allowed_modules,
                'resource_ceilings' => $dto->resource_ceilings,
                'billing_frequency' => $dto->billing_frequency,
                'status' => PartnerContractStatus::ACTIVE,
                'starts_at' => now(),
            ]);

            // 5. Create Initial Partner Owner
            PartnerUser::create([
                'partner_id' => $partner->id,
                'name' => $dto->owner_name,
                'email' => $dto->owner_email,
                'password' => Hash::make($dto->owner_password),
                'role' => PartnerUserRole::PARTNER_OWNER,
                'is_active' => true,
            ]);

            // 6. Initialize Default White-Label Branding
            PartnerBranding::create([
                'partner_id' => $partner->id,
                'brand_name' => $partner->name,
                'support_email' => $partner->contact_email,
                'support_phone' => $partner->contact_phone,
                'primary_color' => '#2563eb',
                'secondary_color' => '#1e40af',
            ]);

            // 7. Process Initial Wallet Deposit if applicable
            if ($dto->initial_credit_balance > 0.0) {
                $depositDto = DepositWalletDto::fromArray([
                    'partner_id' => $partner->id,
                    'amount' => $dto->initial_credit_balance,
                    'reference_type' => 'superadmin_initial_onboarding',
                    'reference_id' => 'ONBOARD-'.$partner->id,
                    'description' => "Initial onboarding credit deposit for {$partner->name}",
                    'idempotency_key' => 'DEP-INIT-'.$partner->id,
                ]);

                $this->depositAction->run($depositDto);
            }

            return $partner->load(['billingAccount', 'activeContract', 'users', 'branding']);
        });
    }
}
