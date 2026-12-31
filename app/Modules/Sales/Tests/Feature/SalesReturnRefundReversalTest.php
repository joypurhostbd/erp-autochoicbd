<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Feature;

use App\Models\Tenant;
use App\Modules\Identity\Models\User;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Policies\SalesReturnPolicy;
use App\Modules\Sales\Requests\RefundSalesReturnRequest;
use App\Modules\Sales\Services\SalesReturnService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SalesReturnRefundReversalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (Schema::connection('central')->hasTable('tenants')) {
            $tenant = Tenant::find('pos');
            if ($tenant) {
                tenancy()->initialize($tenant);
            }
        }
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        parent::tearDown();
    }

    public function test_walk_in_customer_cannot_receive_store_credit_refund(): void
    {
        $salesReturn = new SalesReturn;
        $salesReturn->customer_id = null; // Walk-in Customer

        $request = new RefundSalesReturnRequest;
        $request->setRouteResolver(fn () => new class($salesReturn)
        {
            public function __construct(private $return) {}

            public function parameter($name)
            {
                return $this->return;
            }
        });

        $rules = $request->rules();
        $data = [
            'refund_splits' => [
                [
                    'payment_method' => 'store_credit',
                    'amount' => 100.00,
                ],
            ],
        ];

        $validator = Validator::make($data, $rules);
        $request->merge($data);
        $request->withValidator($validator);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('refund_splits.0.payment_method', $validator->errors()->toArray());
    }

    public function test_registered_customer_can_receive_store_credit_refund(): void
    {
        $salesReturn = new SalesReturn;
        $salesReturn->customer_id = 999; // Registered Customer

        $request = new RefundSalesReturnRequest;
        $request->setRouteResolver(fn () => new class($salesReturn)
        {
            public function __construct(private $return) {}

            public function parameter($name)
            {
                return $this->return;
            }
        });

        $rules = $request->rules();
        $data = [
            'refund_splits' => [
                [
                    'payment_method' => 'store_credit',
                    'amount' => 100.00,
                ],
            ],
        ];

        $validator = Validator::make($data, $rules);
        $request->merge($data);
        $request->withValidator($validator);

        $this->assertFalse($validator->fails());
    }

    public function test_policy_allows_reverse_refund_for_authorized_users(): void
    {
        $policy = new SalesReturnPolicy;
        $salesReturn = new SalesReturn;
        $salesReturn->tenant_id = 'pos';

        $superAdmin = new User;
        $superAdmin->is_super_admin = true;
        $superAdmin->tenant_id = 'pos';

        $this->assertTrue($policy->reverseRefund($superAdmin, $salesReturn));
    }

    public function test_reverse_refund_rejects_non_completed_refund(): void
    {
        $refund = new SalesReturnRefund;
        $refund->status = SalesReturnRefund::STATUS_PENDING;

        $service = app(SalesReturnService::class);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Only completed refunds can be reversed');

        $service->reverseRefund($refund, 'Test non completed reversal');
    }
}
