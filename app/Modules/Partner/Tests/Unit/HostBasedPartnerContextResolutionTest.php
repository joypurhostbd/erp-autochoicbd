<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Enums\PartnerDomainStatus;
use App\Modules\Partner\Middleware\IdentifyPartnerContext;
use App\Modules\Partner\Services\PartnerContext;
use App\Modules\Partner\Tests\PartnerTestCase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HostBasedPartnerContextResolutionTest extends PartnerTestCase
{
    public function test_resolves_partner_context_from_custom_domain_host(): void
    {
        $partner = $this->createPartner(['name' => 'Host Partner']);
        $this->createPartnerDomain($partner, [
            'domain' => 'portal.hostpartner.com',
            'status' => PartnerDomainStatus::ACTIVE,
        ]);

        $request = Request::create('https://portal.hostpartner.com/dashboard');

        $context = app(PartnerContext::class);
        $this->assertFalse($context->hasPartner());

        $middleware = app(IdentifyPartnerContext::class);
        $response = $middleware->handle($request, function () {
            return new Response('OK');
        });

        $this->assertSame('OK', $response->getContent());
        $this->assertTrue($context->hasPartner());
        $this->assertSame($partner->id, $context->getPartnerId());
    }

    public function test_passes_through_when_host_is_unknown(): void
    {
        $request = Request::create('https://unregistered-domain.com/landing');

        $context = app(PartnerContext::class);
        $this->assertFalse($context->hasPartner());

        $middleware = app(IdentifyPartnerContext::class);
        $response = $middleware->handle($request, function () {
            return new Response('PASSED');
        });

        $this->assertSame('PASSED', $response->getContent());
        $this->assertFalse($context->hasPartner());
    }
}
