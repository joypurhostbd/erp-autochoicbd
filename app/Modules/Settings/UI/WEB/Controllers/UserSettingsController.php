<?php

namespace App\Modules\Settings\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UserSettingsController extends Controller
{
    /**
     * Show the settings page with store settings and profile.
     */
    public function index()
    {
        $storeSettings = [
            'timezone' => Setting::getValue('timezone', config('app.timezone', 'Asia/Dhaka')),
            'currency' => Setting::getValue('currency', 'BDT'),
            'default_tax_rate' => Setting::getValue('default_tax_rate', 0),
            'clock_24_hour' => (bool) Setting::getValue('clock_24_hour', true),
            'date_format' => Setting::getValue('date_format', 'd M Y'),
            'header_clock_visible' => (bool) Setting::getValue('header_clock_visible', true),
            'header_date_visible' => (bool) Setting::getValue('header_date_visible', true),
            'cash_session_default_closing_time' => Setting::getValue('cash_session_default_closing_time', null),
            'sales_order_hide_serial_batch' => (bool) Setting::getValue('sales_order_hide_serial_batch', false),
            'allow_sale_below_cost' => (bool) Setting::getValue('allow_sale_below_cost', false),
            Setting::KEY_SALES_ORDER_SHOW_PROFIT_MARGIN => (bool) Setting::getValue(Setting::KEY_SALES_ORDER_SHOW_PROFIT_MARGIN, false),
            'allow_backorders' => (bool) Setting::getValue('allow_backorders', false),
            'enable_wholesale_pricing' => (bool) Setting::getValue('enable_wholesale_pricing', false),
            'default_order_type' => Setting::getValue('default_order_type', 'retail'),
            'default_order_status' => Setting::getValue('default_order_status', 'pending'),
        ];

        $storeProfile = [
            'store_name' => Setting::getValue('store_name', ''),
            'store_brand' => Setting::getValue('store_brand', ''),
            'store_address' => Setting::getValue('store_address', ''),
            'store_phone' => Setting::getValue('store_phone', ''),
            Setting::KEY_STORE_WHATSAPP => Setting::getValue(Setting::KEY_STORE_WHATSAPP, ''),
            'store_email' => Setting::getValue('store_email', ''),
            'store_website' => Setting::getValue('store_website', ''),
            Setting::KEY_STORE_FACEBOOK => Setting::getValue(Setting::KEY_STORE_FACEBOOK, ''),
            Setting::KEY_STORE_FOOTER_TAGLINE => Setting::getValue(Setting::KEY_STORE_FOOTER_TAGLINE, ''),
            'store_logo_path' => Setting::getValue('store_logo_path', ''),
            'store_favicon_path' => Setting::getValue('store_favicon_path', ''),
            'store_watermark_path' => Setting::getValue('store_watermark_path', ''),
        ];

        $invoiceColors = [
            'invoice_header_bg' => Setting::getValue('invoice_header_bg', '#ea580c'),
            'invoice_table_header_bg' => Setting::getValue('invoice_table_header_bg', '#ea580c'),
            'invoice_accent_color' => Setting::getValue('invoice_accent_color', '#ea580c'),
            'invoice_header_text_color' => Setting::getValue('invoice_header_text_color', '#ffffff'),
            'invoice_copy_brand_name_color' => Setting::getValue('invoice_copy_brand_name_color', '#ffffff'),
            'invoice_copy_address_color' => Setting::getValue('invoice_copy_address_color', '#fff7ed'),
            'invoice_copy_branch_color' => Setting::getValue('invoice_copy_branch_color', '#ffedd5'),
            'invoice_show_branch_office' => (bool) Setting::getValue('invoice_show_branch_office', true),
        ];

        return view('settings.index', compact('storeSettings', 'storeProfile', 'invoiceColors') + ['hideLayoutAlerts' => true]);
    }

    /**
     * Update user settings (legacy).
     */
    public function update(Request $request)
    {
        return redirect()->route('settings.index')
            ->with('success', 'Settings updated successfully!');
    }

    /**
     * Update store settings: timezone, currency, default tax rate.
     */
    public function updateStoreSettings(Request $request)
    {
        $validated = $request->validate([
            'timezone' => 'required|string|max:50',
            'currency' => 'required|string|max:10',
            'default_tax_rate' => 'nullable|numeric|min:0|max:100',
            'clock_24_hour' => 'nullable|in:0,1',
            'date_format' => 'nullable|string|in:d M Y,M d Y,Y-m-d',
            'header_clock_visible' => 'nullable|in:0,1',
            'header_date_visible' => 'nullable|in:0,1',
            'cash_session_default_closing_time' => 'nullable|date_format:H:i',
            'sales_order_hide_serial_batch' => 'nullable|in:0,1',
            'allow_sale_below_cost' => 'nullable|in:0,1',
            Setting::KEY_SALES_ORDER_SHOW_PROFIT_MARGIN => 'nullable|in:0,1',
            'allow_backorders' => 'nullable|in:0,1',
            'enable_wholesale_pricing' => 'nullable|in:0,1',
            'default_order_type' => 'nullable|string|in:pos,online,wholesale,retail',
            'default_order_status' => 'nullable|string|in:pending,completed,draft,confirmed,processing',
        ], [], [
            'default_tax_rate' => 'default tax rate',
            'default_order_type' => 'default order channel',
            'default_order_status' => 'default order status',
        ]);

        Setting::setValue('timezone', $validated['timezone'], 'string', 'store', 'Store timezone');
        Setting::setValue('currency', $validated['currency'], 'string', 'store', 'Default currency');
        Setting::setValue('default_tax_rate', (string) ($validated['default_tax_rate'] ?? 0), 'float', 'store', 'Default tax rate %');
        Setting::setValue('clock_24_hour', ($validated['clock_24_hour'] ?? '1') ? '1' : '0', 'boolean', 'store', 'Clock 24-hour format');
        Setting::setValue('date_format', $validated['date_format'] ?? 'd M Y', 'string', 'store', 'Date format for clock');
        Setting::setValue('header_clock_visible', $request->has('header_clock_visible') ? '1' : '0', 'boolean', 'store', 'Show header clock');
        Setting::setValue('header_date_visible', $request->has('header_date_visible') ? '1' : '0', 'boolean', 'store', 'Show header date');
        if (array_key_exists('cash_session_default_closing_time', $validated)) {
            $timeValue = $validated['cash_session_default_closing_time'] ?? '';
            Setting::setValue('cash_session_default_closing_time', $timeValue, 'string', 'store', 'Default planned cash session closing time (HH:MM, 24h)');
        }

        Setting::setValue(
            'sales_order_hide_serial_batch',
            $request->has('sales_order_hide_serial_batch') ? '1' : '0',
            'boolean',
            'store',
            'Hide Serial/IMEI/Batch field everywhere (Sales Orders, POS, Purchase Orders, Opening Stock, receipts, invoices)'
        );

        Setting::setValue(
            'allow_sale_below_cost',
            $request->has('allow_sale_below_cost') ? '1' : '0',
            'boolean',
            'store',
            'Allow selling products at a price below cost price in Sales Orders'
        );

        Setting::setValue(
            Setting::KEY_SALES_ORDER_SHOW_PROFIT_MARGIN,
            $request->boolean(Setting::KEY_SALES_ORDER_SHOW_PROFIT_MARGIN) ? '1' : '0',
            'boolean',
            'store',
            'Show live Profit (%) on Sales Orders (Admin and Manager roles only)'
        );

        Setting::setValue(
            'allow_backorders',
            $request->has('allow_backorders') ? '1' : '0',
            'boolean',
            'store',
            'Allow backordered sales and partial delivery when stock is insufficient'
        );

        Setting::setValue(
            'enable_wholesale_pricing',
            $request->has('enable_wholesale_pricing') ? '1' : '0',
            'boolean',
            'store',
            'Enable wholesale pricing feature'
        );

        if (! empty($validated['default_order_type'])) {
            Setting::setValue(
                'default_order_type',
                $validated['default_order_type'],
                'string',
                'store',
                'Default Sales Order Channel / Type'
            );
        }

        if (! empty($validated['default_order_status'])) {
            Setting::setValue(
                'default_order_status',
                $validated['default_order_status'],
                'string',
                'store',
                'Default Sales Order Status'
            );
        }

        return redirect()->route('settings.index')
            ->with('success', 'Store settings saved.');
    }

    /**
     * Update store profile: logo, name, address, contact.
     */
    public function updateStoreProfile(Request $request)
    {
        $validated = $request->validate([
            'store_name' => 'nullable|string|max:255',
            'store_brand' => 'nullable|string|max:255',
            'store_address' => 'nullable|string|max:500',
            'store_phone' => 'nullable|string|max:50',
            Setting::KEY_STORE_WHATSAPP => 'nullable|string|max:50',
            'store_email' => 'nullable|email|max:255',
            'store_website' => 'nullable|string|max:255',
            Setting::KEY_STORE_FACEBOOK => 'nullable|string|max:255',
            Setting::KEY_STORE_FOOTER_TAGLINE => 'nullable|string|max:500',
            'store_logo' => 'nullable|image|mimes:jpeg,png,gif,webp|max:2048',
            'store_favicon' => 'nullable|image|mimes:png,ico|max:1024',
            'store_watermark' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'store_logo_remove' => 'nullable|boolean',
            'store_favicon_remove' => 'nullable|boolean',
            'store_watermark_remove' => 'nullable|boolean',
        ], [], [
            'store_logo' => 'store logo',
            'store_favicon' => 'store favicon',
            'store_watermark' => 'invoice watermark logo',
        ]);

        foreach ([
            'store_name',
            'store_brand',
            'store_address',
            'store_phone',
            Setting::KEY_STORE_WHATSAPP,
            'store_email',
            'store_website',
            Setting::KEY_STORE_FACEBOOK,
            Setting::KEY_STORE_FOOTER_TAGLINE,
        ] as $key) {
            Setting::setValue($key, $validated[$key] ?? '', 'string', 'store', 'Store profile');
        }

        $logoRemoved = $request->boolean('store_logo_remove');
        if ($logoRemoved) {
            $oldPath = Setting::getValue('store_logo_path', '');
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            Setting::setValue('store_logo_path', '', 'string', 'store', 'Store logo path');
        } elseif ($request->hasFile('store_logo')) {
            $oldPath = Setting::getValue('store_logo_path', '');
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            $path = $request->file('store_logo')->store('store', 'public');
            Setting::setValue('store_logo_path', $path, 'string', 'store', 'Store logo path');
        }

        $faviconRemoved = $request->boolean('store_favicon_remove');
        if ($faviconRemoved) {
            $oldPath = Setting::getValue('store_favicon_path', '');
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            Setting::setValue('store_favicon_path', '', 'string', 'store', 'Store favicon path');
        } elseif ($request->hasFile('store_favicon')) {
            $oldPath = Setting::getValue('store_favicon_path', '');
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            $path = $request->file('store_favicon')->store('store', 'public');
            Setting::setValue('store_favicon_path', $path, 'string', 'store', 'Store favicon path');
        }

        $watermarkRemoved = $request->boolean('store_watermark_remove');
        if ($watermarkRemoved) {
            $oldPath = Setting::getValue('store_watermark_path', '');
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            Setting::setValue('store_watermark_path', '', 'string', 'store', 'Store watermark logo path');
        } elseif ($request->hasFile('store_watermark')) {
            $oldPath = Setting::getValue('store_watermark_path', '');
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            $path = $request->file('store_watermark')->store('store', 'public');
            Setting::setValue('store_watermark_path', $path, 'string', 'store', 'Store watermark logo path');
        }

        return redirect()->route('settings.index')->withFragment('store-profile')
            ->with('success', 'Store profile saved.');
    }

    /**
     * Update invoice colors (A4 invoice/receipt).
     */
    public function updateInvoiceColors(Request $request)
    {
        if ($request->boolean('reset_invoice_colors')) {
            Setting::setValue('invoice_header_bg', '#ea580c', 'string', 'invoice', 'Invoice header background');
            Setting::setValue('invoice_table_header_bg', '#ea580c', 'string', 'invoice', 'Invoice table header background');
            Setting::setValue('invoice_accent_color', '#ea580c', 'string', 'invoice', 'Invoice accent color');
            Setting::setValue('invoice_header_text_color', '#ffffff', 'string', 'invoice', 'Invoice header text color');
            Setting::setValue('invoice_copy_brand_name_color', '#ffffff', 'string', 'invoice', 'Invoice copy brand/store name color');
            Setting::setValue('invoice_copy_address_color', '#fff7ed', 'string', 'invoice', 'Invoice copy head office / address color');
            Setting::setValue('invoice_copy_branch_color', '#ffedd5', 'string', 'invoice', 'Invoice copy branch office color');
            Setting::setValue('invoice_show_branch_office', '1', 'boolean', 'invoice', 'Show Branch Office in Invoices and Receipts');

            return redirect()->route('settings.index')->withFragment('invoice-colors')
                ->with('success', 'Invoice colors reset to default.');
        }

        $validated = $request->validate([
            'invoice_header_bg' => ['required', 'regex:/^#([0-9a-fA-F]{6})$/'],
            'invoice_table_header_bg' => ['required', 'regex:/^#([0-9a-fA-F]{6})$/'],
            'invoice_accent_color' => ['required', 'regex:/^#([0-9a-fA-F]{6})$/'],
            'invoice_header_text_color' => ['required', 'regex:/^#([0-9a-fA-F]{6})$/'],
            'invoice_copy_brand_name_color' => ['required', 'regex:/^#([0-9a-fA-F]{6})$/'],
            'invoice_copy_address_color' => ['required', 'regex:/^#([0-9a-fA-F]{6})$/'],
            'invoice_copy_branch_color' => ['required', 'regex:/^#([0-9a-fA-F]{6})$/'],
            'invoice_show_branch_office' => ['nullable', 'boolean'],
        ]);

        Setting::setValue('invoice_header_bg', $validated['invoice_header_bg'], 'string', 'invoice', 'Invoice header background');
        Setting::setValue('invoice_table_header_bg', $validated['invoice_table_header_bg'], 'string', 'invoice', 'Invoice table header background');
        Setting::setValue('invoice_accent_color', $validated['invoice_accent_color'], 'string', 'invoice', 'Invoice accent color');
        Setting::setValue('invoice_header_text_color', $validated['invoice_header_text_color'], 'string', 'invoice', 'Invoice header text color');
        Setting::setValue('invoice_copy_brand_name_color', $validated['invoice_copy_brand_name_color'], 'string', 'invoice', 'Invoice copy brand/store name color');
        Setting::setValue('invoice_copy_address_color', $validated['invoice_copy_address_color'], 'string', 'invoice', 'Invoice copy head office / address color');
        Setting::setValue('invoice_copy_branch_color', $validated['invoice_copy_branch_color'], 'string', 'invoice', 'Invoice copy branch office color');
        Setting::setValue('invoice_show_branch_office', $request->has('invoice_show_branch_office') ? '1' : '0', 'boolean', 'invoice', 'Show Branch Office in Invoices and Receipts');

        return redirect()->route('settings.index')->withFragment('invoice-colors')
            ->with('success', 'Invoice colors and branding settings saved.');
    }
}
