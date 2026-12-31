<?php

namespace App\Modules\Sales\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Models\Customer;
use App\Modules\Sales\Models\Coupon;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Database\Query\Expression;
use Illuminate\Http\Request;

class CouponReportingController extends Controller
{
    /**
     * Coupon usage analytics dashboard.
     */
    public function analytics(Request $request)
    {
        $dateFrom = $request->date_from ?? now()->startOfMonth()->format('Y-m-d');
        $dateTo = $request->date_to ?? now()->format('Y-m-d');
        $couponId = $request->coupon_id;

        // Overall coupon statistics
        $totalCoupons = Coupon::query()->count();
        $activeCoupons = Coupon::query()->where('is_active', true)->count();
        $expiredCoupons = Coupon::query()->where('valid_until', '<', now())->count();
        $totalDiscountGiven = SalesOrder::query()->whereNotNull('coupon_code')
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->where('status', '!=', SalesOrder::STATUS_CANCELLED)
            ->sum('coupon_discount') ?? 0;

        // Top performing coupons
        $topCoupons = SalesOrder::query()->whereNotNull('coupon_code')
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->where('status', '!=', SalesOrder::STATUS_CANCELLED)
            ->when($couponId, fn ($q) => $q->where('coupon_id', $couponId))
            ->select('coupon_code', 'coupon_id', new Expression('COUNT(*) as usage_count'), new Expression('SUM(coupon_discount) as total_discount'), new Expression('SUM(total_amount) as total_revenue'))
            ->groupBy('coupon_code', 'coupon_id')
            ->orderBy('usage_count', 'desc')
            ->limit(10)
            ->get();

        // Usage by date (for chart)
        $usageByDate = SalesOrder::query()->whereNotNull('coupon_code')
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->where('status', '!=', SalesOrder::STATUS_CANCELLED)
            ->when($couponId, fn ($q) => $q->where('coupon_id', $couponId))
            ->select(new Expression('DATE(order_date) as date'), new Expression('COUNT(*) as count'), new Expression('SUM(coupon_discount) as discount'))
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        // Customer statistics
        $uniqueCustomers = SalesOrder::query()->whereNotNull('coupon_code')
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->where('status', '!=', SalesOrder::STATUS_CANCELLED)
            ->when($couponId, fn ($q) => $q->where('coupon_id', $couponId))
            ->distinct('customer_id')
            ->count('customer_id');

        // All coupons for filter
        $coupons = Coupon::query()->orderBy('code')->get();

        // Hide layout alerts since analytics page has custom alerts
        $hideLayoutAlerts = true;

        return view('coupons.analytics', compact(
            'totalCoupons',
            'activeCoupons',
            'expiredCoupons',
            'totalDiscountGiven',
            'topCoupons',
            'usageByDate',
            'uniqueCustomers',
            'coupons',
            'dateFrom',
            'dateTo',
            'couponId',
            'hideLayoutAlerts'
        ));
    }

    /**
     * Coupon performance report.
     */
    public function performance(Request $request)
    {
        $dateFrom = $request->date_from ?? now()->startOfMonth()->format('Y-m-d');
        $dateTo = $request->date_to ?? now()->format('Y-m-d');
        $couponId = $request->coupon_id;

        $query = Coupon::query()->withCount([
            'salesOrders as successful_usage' => function ($q) use ($dateFrom, $dateTo) {
                $q->whereBetween('order_date', [$dateFrom, $dateTo])
                    ->where('status', '!=', SalesOrder::STATUS_CANCELLED);
            },
        ])
            ->withSum([
                'salesOrders as total_discount_given' => function ($q) use ($dateFrom, $dateTo) {
                    $q->whereBetween('order_date', [$dateFrom, $dateTo])
                        ->where('status', '!=', SalesOrder::STATUS_CANCELLED);
                },
            ], 'coupon_discount')
            ->withSum([
                'salesOrders as total_revenue' => function ($q) use ($dateFrom, $dateTo) {
                    $q->whereBetween('order_date', [$dateFrom, $dateTo])
                        ->where('status', '!=', SalesOrder::STATUS_CANCELLED);
                },
            ], 'total_amount')
            ->when($couponId, fn ($q) => $q->where('id', $couponId))
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active))
            ->orderBy('successful_usage', 'desc');

        $coupons = $query->paginate(20);

        // All coupons for filter
        $allCoupons = Coupon::query()->orderBy('code')->get();

        // Hide layout alerts since performance page has custom alerts
        $hideLayoutAlerts = true;

        return view('coupons.performance', compact('coupons', 'allCoupons', 'dateFrom', 'dateTo', 'couponId', 'hideLayoutAlerts'));
    }

    /**
     * Individual coupon usage details.
     */
    public function usageDetails($id, Request $request)
    {
        $coupon = Coupon::query()->findOrFail($id);
        $dateFrom = $request->date_from ?? now()->startOfMonth()->format('Y-m-d');
        $dateTo = $request->date_to ?? now()->format('Y-m-d');

        $query = SalesOrder::query()->where('coupon_id', $coupon->id)
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->where('status', '!=', SalesOrder::STATUS_CANCELLED)
            ->with(['customer', 'warehouse'])
            ->orderBy('order_date', 'desc');

        $orders = $query->paginate(20);

        // Summary statistics
        $totalUsage = $orders->total();
        $totalDiscount = $orders->sum('coupon_discount');
        $totalRevenue = $orders->sum('total_amount');
        $averageDiscount = $totalUsage > 0 ? $totalDiscount / $totalUsage : 0;
        $averageOrderValue = $totalUsage > 0 ? $totalRevenue / $totalUsage : 0;

        // Usage by customer
        $usageByCustomer = SalesOrder::query()->where('coupon_id', $coupon->id)
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->where('status', '!=', SalesOrder::STATUS_CANCELLED)
            ->select('customer_id', new Expression('COUNT(*) as usage_count'), new Expression('SUM(coupon_discount) as total_discount'), new Expression('SUM(total_amount) as total_spent'))
            ->groupBy('customer_id')
            ->orderBy('usage_count', 'desc')
            ->limit(10)
            ->with('customer')
            ->get();

        // Hide layout alerts since usage-details page has custom alerts
        $hideLayoutAlerts = true;

        return view('coupons.usage-details', compact(
            'coupon',
            'orders',
            'totalUsage',
            'totalDiscount',
            'totalRevenue',
            'averageDiscount',
            'averageOrderValue',
            'usageByCustomer',
            'dateFrom',
            'dateTo',
            'hideLayoutAlerts'
        ));
    }
}
