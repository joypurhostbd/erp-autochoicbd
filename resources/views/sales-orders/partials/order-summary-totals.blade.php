@php
    $currency = $currency ?? ($storeCurrency ?? 'BDT');
    $roundOff = $salesOrder->roundOffAmount();
    $grossTotal = $salesOrder->grossTotalBeforeRoundOff();
    $lineItemDiscount = (float) ($salesOrder->totalLineItemDiscount() ?? 0);
    $orderDiscount = (float) ($salesOrder->totalOrderDiscount() ?? 0);
    $couponDiscount = (float) ($salesOrder->totalCouponDiscount() ?? 0);
    $totalDiscount = (float) ($salesOrder->totalAllDiscounts() ?? 0);
    $discountLabel = 'Order Discount';
    if (($salesOrder->discount_type ?? 'percentage') === 'percentage' && ($salesOrder->discount_rate ?? 0) > 0) {
        $discountLabel .= ' (' . (float)$salesOrder->discount_rate . '%)';
    } elseif ($lineItemDiscount <= 0 && $couponDiscount <= 0) {
        $discountLabel = 'Discount';
    }
    $taxLabel = 'Tax';
    if (($salesOrder->tax_rate ?? 0) > 0) {
        $taxLabel .= ' (' . $salesOrder->tax_rate . '%)';
    }
    $totalRefunded = $totalRefunded ?? $salesOrder->totalRefundedAmount();
@endphp
<div class="flex justify-between text-sm">
    <dt class="text-gray-500">Subtotal</dt>
    <dd class="text-gray-900">{{ number_format($salesOrder->subtotal, 2) }} {{ $currency }}</dd>
</div>
@if($lineItemDiscount > 0)
<div class="flex justify-between text-sm">
    <dt class="text-gray-500">Item Discount</dt>
    <dd class="text-red-600">-{{ number_format($lineItemDiscount, 2) }} {{ $currency }}</dd>
</div>
@endif
@if($orderDiscount > 0)
<div class="flex justify-between text-sm">
    <dt class="text-gray-500">{{ $discountLabel }}</dt>
    <dd class="text-red-600">-{{ number_format($orderDiscount, 2) }} {{ $currency }}</dd>
</div>
@endif
@if($couponDiscount > 0)
<div class="flex justify-between text-sm">
    <dt class="text-gray-500">Coupon ({{ $salesOrder->coupon_code }})</dt>
    <dd class="text-red-600">-{{ number_format($couponDiscount, 2) }} {{ $currency }}</dd>
</div>
@endif
@if($totalDiscount > 0 && (($lineItemDiscount > 0 && $orderDiscount > 0) || ($couponDiscount > 0 && ($lineItemDiscount > 0 || $orderDiscount > 0))))
<div class="flex justify-between text-2xs text-red-700 bg-red-50/70 px-2 py-1 rounded font-semibold border border-red-100">
    <dt>Total Savings / Discount</dt>
    <dd>-{{ number_format($totalDiscount, 2) }} {{ $currency }}</dd>
</div>
@endif
@if($salesOrder->tax_amount > 0)
<div class="flex justify-between text-sm">
    <dt class="text-gray-500">{{ $taxLabel }}</dt>
    <dd class="text-gray-900">{{ number_format($salesOrder->tax_amount, 2) }} {{ $currency }}</dd>
</div>
@endif
@if($salesOrder->shipping_cost > 0)
<div class="flex justify-between text-sm">
    <dt class="text-gray-500">Shipping</dt>
    <dd class="text-gray-900">{{ number_format($salesOrder->shipping_cost, 2) }} {{ $currency }}</dd>
</div>
@endif
@if($salesOrder->loyalty_points_used > 0)
<div class="flex justify-between text-sm">
    <dt class="text-gray-500">Loyalty Points Used</dt>
    <dd class="text-red-600">-{{ number_format($salesOrder->loyalty_points_used, 2) }} {{ $currency }}</dd>
</div>
@endif
@if($roundOff > 0)
<div class="flex justify-between text-sm">
    <dt class="text-gray-500">Bill Amount</dt>
    <dd class="text-gray-900">{{ number_format($grossTotal, 2) }} {{ $currency }}</dd>
</div>
<div class="flex justify-between text-sm">
    <dt class="text-gray-500">Round Off</dt>
    <dd class="text-red-600">{{ number_format($roundOff, 2) }} {{ $currency }}</dd>
</div>
@endif
<div class="border-t border-gray-200 pt-4">
    @if(($totalRefunded ?? 0) > 0)
    <div class="space-y-2">
        <div class="flex justify-between text-sm">
            <dt class="text-gray-500">Original Total</dt>
            <dd class="text-gray-900 font-semibold">{{ number_format($salesOrder->payableTotal(), 2) }} {{ $currency }}</dd>
        </div>
        <div class="flex justify-between text-sm">
            <dt class="text-gray-500">Paid Amount</dt>
            <dd class="text-gray-900 font-semibold">{{ number_format($salesOrder->paid_amount, 2) }} {{ $currency }}</dd>
        </div>
        <div class="flex justify-between text-sm">
            <dt class="text-gray-500">
                Refunded Amount
                @if($salesOrder->refundMethodsSummary())
                    <span class="text-xs font-medium text-orange-700 bg-orange-50 px-1.5 py-0.5 rounded border border-orange-200/60 inline-block ml-1">({{ $salesOrder->refundMethodsSummary() }})</span>
                @endif
            </dt>
            <dd class="text-orange-600 font-semibold">−{{ number_format($totalRefunded, 2) }} {{ $currency }}</dd>
        </div>
        <div class="flex justify-between text-sm pt-2 border-t border-gray-100">
            <dt class="text-gray-700 font-semibold">Net Paid Amount</dt>
            <dd class="text-emerald-700 font-bold">{{ number_format($salesOrder->netPaidAmount(), 2) }} {{ $currency }}</dd>
        </div>
        <div class="flex justify-between pt-1 border-t border-gray-200">
            <dt class="text-base font-semibold text-gray-900">Net Sales / Net Amount</dt>
            <dd class="text-base font-bold text-gray-900">{{ number_format($salesOrder->netTotalAmount(), 2) }} {{ $currency }}</dd>
        </div>
        @if(($salesOrder->due_amount ?? 0) > 0)
        <div class="flex justify-between text-sm mt-1">
            <dt class="text-red-500 font-medium">Due Amount</dt>
            <dd class="text-red-600 font-semibold">{{ number_format($salesOrder->due_amount, 2) }} {{ $currency }}</dd>
        </div>
        @endif
    </div>
    @else
    <div class="flex justify-between">
        <dt class="text-base font-semibold text-gray-900">{{ $roundOff > 0 ? 'Final Payable' : 'Total Amount' }}</dt>
        <dd class="text-base font-semibold text-gray-900">{{ number_format($salesOrder->payableTotal(), 2) }} {{ $currency }}</dd>
    </div>
    <div class="flex justify-between text-sm mt-2 pt-2 border-t border-gray-100">
        <dt class="text-gray-500">Paid Amount</dt>
        <dd class="text-gray-900 font-medium">{{ number_format($salesOrder->paid_amount, 2) }} {{ $currency }}</dd>
    </div>
    @if(($salesOrder->due_amount ?? 0) > 0)
    <div class="flex justify-between text-sm mt-1">
        <dt class="text-red-500 font-medium">Due Amount</dt>
        <dd class="text-red-600 font-semibold">{{ number_format($salesOrder->due_amount, 2) }} {{ $currency }}</dd>
    </div>
    @endif
    @endif

    @if($salesOrder->customer_id)
        @php
            $customerService = app(\App\Modules\Crm\Services\CustomerService::class);
            $wallet = $customerService->getCustomerWalletSummary($salesOrder->customer);
            
            $totalOutstandingDue = (float) ($wallet['total_due'] ?? 0);
            $currentDue = (float) ($salesOrder->due_amount ?? 0);
            $excessAllocations = $salesOrder ? $salesOrder->getExcessPaymentAllocations() : [];
            $excessToPastOrders = (float) ($excessAllocations['total_excess'] ?? 0);
            
            if ($salesOrder->status === \App\Modules\Sales\Models\SalesOrder::STATUS_COMPLETED) {
                $previousDue = max(0, $totalOutstandingDue - $currentDue + $excessToPastOrders);
                $presentDue = $totalOutstandingDue;
            } else {
                $previousDue = $totalOutstandingDue;
                $presentDue = $previousDue + $currentDue;
            }
        @endphp

        @if($previousDue > 0 || $presentDue > 0)
            <div class="mt-4 pt-4 border-t border-gray-200 space-y-2">
                @if($previousDue > 0)
                    <div class="flex justify-between text-sm text-gray-500">
                        <dt>Previous Due</dt>
                        <dd class="font-mono font-medium">{{ number_format($previousDue, 2) }} {{ $currency }}</dd>
                    </div>
                @endif
                @if($currentDue > 0)
                    <div class="flex justify-between text-sm text-gray-500">
                        <dt>Present Invoice Due</dt>
                        <dd class="font-mono font-medium">{{ number_format($currentDue, 2) }} {{ $currency }}</dd>
                    </div>
                @endif
                @if($presentDue > 0)
                    <div class="flex justify-between text-base font-bold text-red-600 pt-1 border-t border-gray-100">
                        <dt>Present Due</dt>
                        <dd class="font-mono">{{ number_format($presentDue, 2) }} {{ $currency }}</dd>
                    </div>
                @endif
            </div>
        @endif
    @endif
</div>
