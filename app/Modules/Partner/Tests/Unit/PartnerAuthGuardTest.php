<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\AuthenticatePartnerStaffAction;
use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Services\PartnerContext;
use App\Modules\Partner\Tests\PartnerTestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PartnerAuthGuardTest extends PartnerTestCase
{
    public function test_partner_auth_guard_authenticates_valid_credentials(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::ACTIVE]);
        $user = $this->createPartnerUser($partner, [
            'email' => 'staff@auth.example',
            'password' => 'Password123!',
        ]);

        $action = app(AuthenticatePartnerStaffAction::class);
        $authenticatedUser = $action->run('staff@auth.example', 'Password123!');

        $this->assertSame($user->id, $authenticatedUser->id);
        $this->assertTrue(Auth::guard('partner')->check());
        $this->assertSame($user->id, Auth::guard('partner')->id());

        // Partner context established
        $context = app(PartnerContext::class);
        $this->assertTrue($context->hasPartner());
        $this->assertSame($partner->id, $context->partnerId());
    }

    public function test_authenticate_action_rejects_invalid_password(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::ACTIVE]);
        $this->createPartnerUser($partner, [
            'email' => 'staff@auth.example',
            'password' => 'CorrectPassword123!',
        ]);

        $action = app(AuthenticatePartnerStaffAction::class);

        $this->expectException(ValidationException::class);
        $action->run('staff@auth.example', 'WrongPassword!');
    }

    public function test_authenticate_action_rejects_inactive_staff(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::ACTIVE]);
        $this->createPartnerUser($partner, [
            'email' => 'inactive@auth.example',
            'password' => 'Password123!',
            'is_active' => false,
        ]);

        $action = app(AuthenticatePartnerStaffAction::class);

        $this->expectException(ValidationException::class);
        $action->run('inactive@auth.example', 'Password123!');
    }

    public function test_authenticate_action_rejects_suspended_partner(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::SUSPENDED]);
        $this->createPartnerUser($partner, [
            'email' => 'suspended@auth.example',
            'password' => 'Password123!',
            'is_active' => true,
        ]);

        $action = app(AuthenticatePartnerStaffAction::class);

        $this->expectException(ValidationException::class);
        $action->run('suspended@auth.example', 'Password123!');
    }

    public function test_partner_guard_is_isolated_from_web_guard(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::ACTIVE]);
        $user = $this->createPartnerUser($partner);

        Auth::guard('partner')->login($user);

        $this->assertTrue(Auth::guard('partner')->check());
        $this->assertFalse(Auth::guard('web')->check());
    }
}
