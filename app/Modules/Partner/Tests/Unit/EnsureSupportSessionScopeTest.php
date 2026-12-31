<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Middleware\EnsureSupportSessionScope;
use App\Modules\Partner\Tests\PartnerTestCase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EnsureSupportSessionScopeTest extends PartnerTestCase
{
    protected EnsureSupportSessionScope $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new EnsureSupportSessionScope;
    }

    public function test_allows_unauthenticated_or_standard_tenant_requests(): void
    {
        $request = Request::create('/dashboard', 'GET');
        $request->setLaravelSession($this->app['session']->driver());

        $response = $this->middleware->handle($request, function ($req) {
            return new Response('OK', 200);
        });

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('OK', $response->getContent());
    }

    public function test_allows_operational_routes_during_support_session(): void
    {
        $request = Request::create('/pos', 'GET');
        $session = $this->app['session']->driver();
        $session->put('partner_support_access', true);
        $session->put('partner_support_role_scope', 'support_restricted');
        $session->put('partner_support_expires_at', now()->addMinutes(30)->timestamp);
        $request->setLaravelSession($session);

        $route = new Route('GET', '/pos', ['as' => 'pos.index']);
        $request->setRouteResolver(fn () => $route);

        $response = $this->middleware->handle($request, function ($req) {
            return new Response('POS Operational', 200);
        });

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('POS Operational', $response->getContent());
    }

    public function test_blocks_financial_routes_during_support_restricted_session(): void
    {
        $financialRoutes = [
            ['accounting.index', '/accounting'],
            ['banking.accounts', '/banking/accounts'],
            ['vouchers.create', '/vouchers/create'],
            ['due-transactions.index', '/due-transactions'],
            ['reports.financial.index', '/reports/financial'],
            ['employees.disburse-salary', '/employees/1/disburse-salary'],
            ['commissions.index', '/commissions'],
        ];

        foreach ($financialRoutes as [$routeName, $uri]) {
            $request = Request::create($uri, 'GET');
            $session = $this->app['session']->driver();
            $session->put('partner_support_access', true);
            $session->put('partner_support_role_scope', 'support_restricted');
            $session->put('partner_support_expires_at', now()->addMinutes(30)->timestamp);
            $request->setLaravelSession($session);

            $route = new Route('GET', $uri, ['as' => $routeName]);
            $request->setRouteResolver(fn () => $route);

            try {
                $this->middleware->handle($request, function () {
                    return new Response('Should not reach here', 200);
                });
                $this->fail("Route [{$routeName}] should have been blocked with HTTP 403.");
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
                $this->assertStringContainsString('Access Denied', $e->getMessage());
            }
        }
    }

    public function test_returns_403_json_for_blocked_api_requests(): void
    {
        $request = Request::create('/accounting/ledger', 'GET');
        $request->headers->set('Accept', 'application/json');
        $session = $this->app['session']->driver();
        $session->put('partner_support_access', true);
        $session->put('partner_support_role_scope', 'support_restricted');
        $session->put('partner_support_expires_at', now()->addMinutes(30)->timestamp);
        $request->setLaravelSession($session);

        $route = new Route('GET', '/accounting/ledger', ['as' => 'accounting.ledger']);
        $request->setRouteResolver(fn () => $route);

        $response = $this->middleware->handle($request, function () {
            return new Response('OK', 200);
        });

        $this->assertSame(403, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('message', $data);
        $this->assertStringContainsString('Access Denied', $data['message']);
    }

    public function test_expires_stale_support_session(): void
    {
        $request = Request::create('/pos', 'GET');
        $session = $this->app['session']->driver();
        $session->put('partner_support_access', true);
        $session->put('partner_support_role_scope', 'support_restricted');
        $session->put('partner_support_expires_at', now()->subMinutes(5)->timestamp);
        $request->setLaravelSession($session);

        $response = $this->middleware->handle($request, function () {
            return new Response('OK', 200);
        });

        $this->assertTrue($response->isRedirection());
        $this->assertNull($session->get('partner_support_access'));
    }
}
