<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Contracts\PartnerRepositoryInterface;
use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Middleware\EnsurePartnerActive;
use App\Modules\Partner\Middleware\IdentifyPartnerContext;
use App\Modules\Partner\Middleware\RequirePartnerRole;
use App\Modules\Partner\Services\PartnerContext;
use App\Modules\Partner\Tests\PartnerTestCase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PartnerMiddlewareTest extends PartnerTestCase
{
    public function test_identify_partner_context_from_authenticated_user(): void
    {
        $partner = $this->createPartner();
        $user = $this->createPartnerUser($partner);

        Auth::guard('partner')->login($user);

        $context = app(PartnerContext::class);
        $repo = app(PartnerRepositoryInterface::class);
        $middleware = new IdentifyPartnerContext($context, $repo);

        $request = Request::create('/partner/dashboard', 'GET');

        $executed = false;
        $middleware->handle($request, function ($req) use (&$executed) {
            $executed = true;

            return new Response('OK');
        });

        $this->assertTrue($executed);
        $this->assertTrue($context->hasPartner());
        $this->assertSame($partner->id, $context->partnerId());
    }

    public function test_identify_partner_context_from_header(): void
    {
        $partner = $this->createPartner();

        $context = app(PartnerContext::class);
        $repo = app(PartnerRepositoryInterface::class);
        $middleware = new IdentifyPartnerContext($context, $repo);

        $request = Request::create('/api/v1/partner/packages', 'GET');
        $request->headers->set('X-Partner-Id', (string) $partner->id);

        $executed = false;
        $middleware->handle($request, function ($req) use (&$executed) {
            $executed = true;

            return new Response('OK');
        });

        $this->assertTrue($executed);
        $this->assertTrue($context->hasPartner());
        $this->assertSame($partner->id, $context->partnerId());
    }

    public function test_ensure_partner_active_passes_for_active_partner(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::ACTIVE]);
        $context = app(PartnerContext::class);
        $context->setPartner($partner);

        $middleware = new EnsurePartnerActive($context);
        $request = Request::create('/partner/packages', 'GET');

        $executed = false;
        $response = $middleware->handle($request, function ($req) use (&$executed) {
            $executed = true;

            return new Response('OK');
        });

        $this->assertTrue($executed);
        $this->assertSame('OK', $response->getContent());
    }

    public function test_ensure_partner_active_blocks_suspended_partner(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::SUSPENDED]);
        $context = app(PartnerContext::class);
        $context->setPartner($partner);

        $middleware = new EnsurePartnerActive($context);
        $request = Request::create('/partner/packages', 'GET');

        $this->expectException(HttpException::class);
        $middleware->handle($request, fn ($req) => new Response('OK'));
    }

    public function test_require_partner_role_allows_matching_role(): void
    {
        $partner = $this->createPartner();
        $user = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_OWNER]);

        $context = app(PartnerContext::class);
        $context->setStaffUser($user);

        $middleware = new RequirePartnerRole($context);
        $request = Request::create('/partner/billing', 'GET');

        $executed = false;
        $middleware->handle($request, function ($req) use (&$executed) {
            $executed = true;

            return new Response('OK');
        }, 'partner_owner', 'partner_admin');

        $this->assertTrue($executed);
    }

    public function test_require_partner_role_blocks_unauthorized_role(): void
    {
        $partner = $this->createPartner();
        $user = $this->createPartnerUser($partner, ['role' => PartnerUserRole::VIEWER]);

        $context = app(PartnerContext::class);
        $context->setStaffUser($user);

        $middleware = new RequirePartnerRole($context);
        $request = Request::create('/partner/billing', 'GET');

        $this->expectException(HttpException::class);
        $middleware->handle($request, fn ($req) => new Response('OK'), 'partner_owner', 'billing_manager');
    }
}
