<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Models\Plan;
use Illuminate\Support\Facades\Storage;

class LandingController extends Controller
{
    public function index()
    {
        $plans = collect();
        try {
            if (class_exists(Plan::class)) {
                $plans = Plan::active()
                    ->with('modules')
                    ->get();
            }
        } catch (\Throwable $e) {
            // Graceful fallback if database/table is not yet initialized
            $plans = collect();
        }

        return view('landing', [
            'plans' => $plans,
        ]);
    }

    public function tenantLanding()
    {
        $tenant = tenant();
        $tenantName = $tenant ? $tenant->name : 'Business';

        $storeName = '';
        $storeLogoPath = '';
        $storeAddress = '';
        $storePhone = '';
        $storeEmail = '';
        $storeWebsite = '';
        $storeLogoUrl = null;

        $storeTagline = '';
        $storeBusinessHours = '';
        $storeCurrency = 'BDT';

        if ($tenant) {
            $storeName = Setting::getValue('store_name', '') ?: $tenantName;
            $storeTagline = Setting::getValue('store_tagline', '') ?: 'Enterprise Point of Sale & Retail Operations';
            $storeLogoPath = Setting::getValue('store_logo_path', '');
            if ($storeLogoPath && Storage::disk('public')->exists($storeLogoPath)) {
                $storeLogoUrl = url('storage/'.$storeLogoPath);
            }
            $storeAddress = Setting::getValue('store_address', '');
            $storePhone = Setting::getValue('store_phone', '');
            $storeEmail = Setting::getValue('store_email', '');
            $storeWebsite = Setting::getValue('store_website', '');
            $storeBusinessHours = Setting::getValue('store_business_hours', '') ?: 'Saturday – Thursday: 9:00 AM – 10:00 PM';
            $storeCurrency = Setting::getValue('currency_code', 'BDT');
        }

        return view('tenant-landing', [
            'tenantName' => $tenantName,
            'tenant' => $tenant,
            'storeName' => $storeName,
            'storeTagline' => $storeTagline,
            'storeLogoUrl' => $storeLogoUrl,
            'storeAddress' => $storeAddress,
            'storePhone' => $storePhone,
            'storeEmail' => $storeEmail,
            'storeWebsite' => $storeWebsite,
            'storeBusinessHours' => $storeBusinessHours,
            'storeCurrency' => $storeCurrency,
        ]);
    }
}
