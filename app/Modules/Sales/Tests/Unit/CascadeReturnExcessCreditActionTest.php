<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Unit;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Sales\Actions\CascadeReturnExcessCreditAction;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Models\SalesReturn;
use Mockery;
use Tests\TestCase;

class CascadeReturnExcessCreditActionTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_cascade_returns_empty_when_excess_amount_is_zero(): void
    {
        $salesRepo = Mockery::mock(SalesRepositoryInterface::class);
        $crmRepo = Mockery::mock(CrmRepositoryInterface::class);

        $action = new CascadeReturnExcessCreditAction($salesRepo, $crmRepo);

        $salesReturn = new SalesReturn;
        $salesReturn->customer_id = 117;
        $salesReturn->net_return_amount = 2800.00;

        $result = $action->execute($salesReturn, 0.0);

        $this->assertEquals(0.0, $result['due_reduction']);
        $this->assertEquals(0.0, $result['excess_store_credit']);
        $this->assertEmpty($result['orders_settled']);
        $this->assertEmpty($result['refund_records']);
    }

    public function test_cascade_returns_empty_when_sales_return_has_no_customer(): void
    {
        $salesRepo = Mockery::mock(SalesRepositoryInterface::class);
        $crmRepo = Mockery::mock(CrmRepositoryInterface::class);

        $action = new CascadeReturnExcessCreditAction($salesRepo, $crmRepo);

        $salesReturn = new SalesReturn;
        $salesReturn->customer_id = null;
        $salesReturn->net_return_amount = 500.00;

        $result = $action->execute($salesReturn, 500.0);

        $this->assertEquals(0.0, $result['due_reduction']);
        $this->assertEquals(0.0, $result['excess_store_credit']);
        $this->assertEmpty($result['refund_records']);
    }
}
