<?php

namespace Database\Seeders;

use App\Modules\Sales\Models\ReceiptTemplate;
use App\Modules\Sales\Services\ReceiptTemplatePresetRegistry;
use Illuminate\Database\Seeder;

class ReceiptTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Default receipt template
        ReceiptTemplate::firstOrCreate(
            ['slug' => 'default-receipt'],
            [
                'tenant_id' => tenant('id'),
                'name' => 'Default Receipt',
                'header_template' => '
                <div style="text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 15px;">
                    <h1 style="margin: 5px 0; font-size: 20px; font-weight: bold;">{{store_name}}</h1>
                    <p style="margin: 3px 0; font-size: 11px;">{{store_address}}</p>
                    <p style="margin: 3px 0; font-size: 11px;">Tel: {{store_phone}}</p>
                </div>
            ',
                'body_template' => '
                <div style="margin-bottom: 15px; font-size: 12px;">
                    <div><strong>Order #:</strong> {{order_number}}</div>
                    <div><strong>Date:</strong> {{order_date}}</div>
                    <div><strong>Customer:</strong> {{customer_name}}</div>
                </div>
                {{items}}
                <div style="border-top: 2px solid #000; padding-top: 10px; margin-top: 15px;">
                    <div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px;">
                        <span>Subtotal:</span><span>{{subtotal}} {{currency}}</span>
                    </div>
                    {{discount_block}}
                    <div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px;">
                        <span>Tax:</span><span>{{tax}} {{currency}}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin: 10px 0; font-size: 16px; font-weight: bold; border-top: 1px solid #000; padding-top: 5px;">
                        <span>Total:</span><span>{{total}} {{currency}}</span>
                    </div>
                </div>
                <div style="margin-top: 15px; font-size: 12px;">
                    <div><strong>Payment:</strong> {{payment_method}}</div>
                    <div><strong>Paid:</strong> {{paid}} {{currency}}</div>
                </div>
            ',
                'footer_template' => '
                <div style="text-align: center; margin-top: 20px; padding-top: 10px; border-top: 1px solid #ddd; font-size: 10px;">
                    {{qr_code}}
                    <p>Thank you for your business!</p>
                </div>
            ',
                'show_logo' => true,
                'show_qr_code' => true,
                'qr_code_type' => ReceiptTemplate::QR_TYPE_ORDER_NUMBER,
                'width' => 80,
                'font_family' => 'Arial',
                'font_size' => 12,
                'is_default' => true,
                'is_active' => true,
            ]);

        app(ReceiptTemplatePresetRegistry::class)->ensureCashMemoTemplate(
            function_exists('tenant') && tenant('id') ? (string) tenant('id') : null,
            false
        );
    }
}
