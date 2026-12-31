<?php

declare(strict_types=1);

namespace App\Modules\Settings\Tests\Feature;

use App\Modules\Integrations\Services\SmsService;
use App\Modules\Integrations\Services\WhatsAppService;
use App\Modules\Reports\Actions\GetDailyBusinessSummaryAction;
use App\Modules\Settings\Actions\SendDailyBusinessSummarySmsAction;
use App\Modules\Settings\UI\WEB\Controllers\NotificationSettingsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Mockery;
use Tests\TestCase;

class DailyBusinessSummaryAlertTest extends TestCase
{
    public function test_get_daily_business_summary_action_returns_expected_structure(): void
    {
        $action = new GetDailyBusinessSummaryAction;
        $summary = $action->run();

        $this->assertIsArray($summary);
        $this->assertArrayHasKey('date', $summary);
        $this->assertArrayHasKey('formatted_date', $summary);
        $this->assertArrayHasKey('purchase_amount', $summary);
        $this->assertArrayHasKey('sales_amount', $summary);
        $this->assertArrayHasKey('paid_sales_amount', $summary);
        $this->assertArrayHasKey('due_sales_amount', $summary);
        $this->assertArrayHasKey('returns_amount', $summary);
        $this->assertArrayHasKey('expenses_amount', $summary);
        $this->assertArrayHasKey('due_collection_amount', $summary);
        $this->assertArrayHasKey('orders_count', $summary);

        $this->assertIsFloat($summary['purchase_amount']);
        $this->assertIsFloat($summary['sales_amount']);
        $this->assertIsFloat($summary['paid_sales_amount']);
        $this->assertIsFloat($summary['due_sales_amount']);
        $this->assertIsFloat($summary['returns_amount']);
        $this->assertIsFloat($summary['expenses_amount']);
        $this->assertIsFloat($summary['due_collection_amount']);
    }

    public function test_send_daily_business_summary_action_renders_template_tags_correctly(): void
    {
        $mockSummaryAction = Mockery::mock(GetDailyBusinessSummaryAction::class);
        $mockSummaryAction->shouldReceive('run')->andReturn([
            'date' => '2026-09-19',
            'formatted_date' => '19 Sep 2026',
            'purchase_amount' => 5000.00,
            'sales_amount' => 12500.50,
            'paid_sales_amount' => 10000.00,
            'due_sales_amount' => 2500.50,
            'returns_amount' => 300.00,
            'expenses_amount' => 1200.00,
            'due_collection_amount' => 4500.00,
            'orders_count' => 15,
            'net_sales' => 12200.50,
            'total_customer_inflow' => 14500.00,
        ]);

        $mockSmsService = Mockery::mock(SmsService::class);
        $action = new SendDailyBusinessSummarySmsAction($mockSummaryAction, $mockSmsService);

        $template = "Summary for {date}:\nSales: {sales_amount} (Paid: {paid_sales_amount}, Due: {due_sales_amount})\nPurchase: {purchase_amount}\nReturn: {returns_amount}\nExpense: {expenses_amount}\nCollected: {due_collection_amount}";

        $rendered = $action->renderMessageText($mockSummaryAction->run(), $template);

        $this->assertStringContainsString('19 Sep 2026', $rendered);
        $this->assertStringContainsString('12,500.50', $rendered);
        $this->assertStringContainsString('10,000.00', $rendered);
        $this->assertStringContainsString('2,500.50', $rendered);
        $this->assertStringContainsString('5,000.00', $rendered);
        $this->assertStringContainsString('300.00', $rendered);
        $this->assertStringContainsString('1,200.00', $rendered);
        $this->assertStringContainsString('4,500.00', $rendered);
    }

    public function test_send_daily_business_summary_action_returns_error_when_phone_is_missing(): void
    {
        $mockSummaryAction = Mockery::mock(GetDailyBusinessSummaryAction::class);
        $mockSmsService = Mockery::mock(SmsService::class);

        $action = new SendDailyBusinessSummarySmsAction($mockSummaryAction, $mockSmsService);
        $result = $action->run('');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Admin alert mobile number is not configured', $result['message']);
    }

    public function test_send_daily_business_summary_action_dispatches_via_sms_service(): void
    {
        $mockSummaryAction = Mockery::mock(GetDailyBusinessSummaryAction::class);
        $mockSummaryAction->shouldReceive('run')->andReturn([
            'date' => '2026-09-19',
            'formatted_date' => '19 Sep 2026',
            'purchase_amount' => 100.00,
            'sales_amount' => 200.00,
            'paid_sales_amount' => 150.00,
            'due_sales_amount' => 50.00,
            'returns_amount' => 0.00,
            'expenses_amount' => 20.00,
            'due_collection_amount' => 30.00,
            'orders_count' => 2,
            'net_sales' => 200.00,
            'total_customer_inflow' => 180.00,
        ]);

        $mockSmsService = Mockery::mock(SmsService::class);
        $mockSmsService->shouldReceive('send')
            ->once()
            ->with('01711223344', Mockery::type('string'))
            ->andReturn(['success' => true, 'message' => 'Dispatched']);

        $action = new SendDailyBusinessSummarySmsAction($mockSummaryAction, $mockSmsService);
        $result = $action->run('01711223344');

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('Daily closing summary SMS sent successfully', $result['message']);
    }

    public function test_send_daily_summary_artisan_command_is_registered(): void
    {
        $exitCode = Artisan::call('notifications:send-daily-summary', ['--force' => true]);
        $this->assertEquals(0, $exitCode);
    }

    public function test_notification_settings_controller_send_test_daily_summary_sms_success(): void
    {
        $mockSendAction = Mockery::mock(SendDailyBusinessSummarySmsAction::class);
        $mockSendAction->shouldReceive('run')
            ->once()
            ->with('01799887766')
            ->andReturn([
                'success' => true,
                'message' => 'Dispatched',
                'sms_text' => 'Sample daily summary message',
                'phone' => '01799887766',
                'summary' => [],
            ]);

        $mockSmsService = Mockery::mock(SmsService::class);
        $mockWhatsAppService = Mockery::mock(WhatsAppService::class);

        $controller = new NotificationSettingsController($mockSmsService, $mockWhatsAppService);

        $request = Request::create('/settings/notifications/daily-summary-test', 'POST', [
            'test_phone' => '01799887766',
        ]);

        $response = $controller->sendTestDailySummarySms($request, $mockSendAction);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('Daily summary test SMS dispatched successfully to 01799887766.', session('success'));
    }

    public function test_notification_settings_controller_send_test_daily_summary_sms_missing_phone_redirects_with_error(): void
    {
        $mockSendAction = Mockery::mock(SendDailyBusinessSummarySmsAction::class);
        $mockSmsService = Mockery::mock(SmsService::class);
        $mockWhatsAppService = Mockery::mock(WhatsAppService::class);

        $controller = new NotificationSettingsController($mockSmsService, $mockWhatsAppService);

        $request = Request::create('/settings/notifications/daily-summary-test', 'POST', [
            'test_phone' => '',
        ]);

        $response = $controller->sendTestDailySummarySms($request, $mockSendAction);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertStringContainsString('Please enter and save a valid Tenant Admin Mobile Number', session('error'));
    }
}
