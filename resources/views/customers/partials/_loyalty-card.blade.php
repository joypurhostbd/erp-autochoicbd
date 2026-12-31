<div class="bg-white rounded-xl shadow-2xs border border-slate-200/90 p-6">
    <div class="flex items-center space-x-3 mb-5 pb-4 border-b border-slate-100">
        <div class="w-10 h-10 bg-purple-50 text-purple-700 rounded-xl flex items-center justify-center border border-purple-200 shadow-2xs">
            <i class="fas fa-star text-sm"></i>
        </div>
        <div>
            <h2 class="text-base font-bold text-slate-900">Loyalty &amp; Tier Status</h2>
            <p class="text-2xs text-slate-500">Reward points and membership tier</p>
        </div>
    </div>
    <dl class="space-y-3.5 text-xs">
        <div>
            <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Membership Tier</dt>
            <dd class="mt-1">
                @php
                    $displayTotalSpent = $actualTotalSpent ?? $customer->total_spent;
                    $levels = ['bronze' => 0, 'silver' => 5000, 'gold' => 20000, 'platinum' => 50000];
                    $calculatedLevel = 'bronze';
                    foreach ($levels as $level => $threshold) {
                        if ($displayTotalSpent >= $threshold) { $calculatedLevel = $level; }
                    }
                @endphp
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-2xs font-bold border
                    @if($calculatedLevel === 'platinum') bg-purple-50 text-purple-800 border-purple-200
                    @elseif($calculatedLevel === 'gold') bg-amber-50 text-amber-800 border-amber-200
                    @elseif($calculatedLevel === 'silver') bg-slate-100 text-slate-800 border-slate-200
                    @else bg-orange-50 text-orange-800 border-orange-200
                    @endif">
                    <i class="fas fa-award mr-1 text-3xs"></i> {{ ucfirst($calculatedLevel) }} Member
                </span>
            </dd>
            @php
                $nextLevel = null; $nextThreshold = null;
                if ($calculatedLevel === 'bronze') { $nextLevel = 'Silver'; $nextThreshold = 5000; }
                elseif ($calculatedLevel === 'silver') { $nextLevel = 'Gold'; $nextThreshold = 20000; }
                elseif ($calculatedLevel === 'gold') { $nextLevel = 'Platinum'; $nextThreshold = 50000; }
            @endphp
            @if($nextLevel && $nextThreshold)
                <p class="mt-1 text-3xs text-slate-500">{{ number_format(max(0, $nextThreshold - $displayTotalSpent), 2) }} {{ $storeCurrency ?? 'BDT' }} more needed for {{ $nextLevel }}</p>
            @elseif($calculatedLevel === 'platinum')
                <p class="mt-1 text-3xs text-emerald-700 font-semibold"><i class="fas fa-crown text-amber-500"></i> Top tier reached</p>
            @endif
        </div>
        <div class="pt-3 border-t border-slate-100">
            <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Current Reward Points</dt>
            @php
                $customerService = app(\App\Modules\Crm\Services\CustomerService::class);
                $displayPoints = $actualLoyaltyPoints ?? $customer->loyalty_points;
                $pointsValue = $customerService->calculateAmountFromPoints((float) $displayPoints);
                $redeemRate = $customerService->getPointsRedeemRate();
            @endphp
            <dd class="mt-0.5 text-xl font-bold text-purple-700 font-mono">{{ number_format($displayPoints, 0) }} <span class="text-xs font-semibold text-slate-500">pts</span></dd>
            <p class="mt-0.5 text-3xs text-slate-400">Equivalent: {{ number_format($pointsValue, 2) }} {{ $storeCurrency ?? 'BDT' }} ({{ number_format($redeemRate, 2) }} {{ $storeCurrency ?? 'BDT' }}/pt)</p>
        </div>
        <div class="pt-3 border-t border-slate-100">
            <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Lifetime Gross Spent</dt>
            <dd class="mt-0.5 text-lg font-bold text-slate-900 font-mono">{{ number_format($actualTotalSpent ?? $customer->total_spent, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
        </div>
        <div class="pt-3 border-t border-slate-100">
            <dt class="text-2xs font-bold text-slate-500 uppercase tracking-wider">Lifetime Completed Orders</dt>
            <dd class="mt-0.5 text-lg font-bold text-slate-900 font-mono">{{ $actualTotalOrders ?? $customer->salesOrders()->where('status', 'completed')->count() }}</dd>
        </div>
        <div class="pt-3 border-t border-slate-100">
            <a href="{{ route('customers.loyalty-history', $customer->id) }}" class="inline-flex items-center text-xs font-semibold text-purple-700 hover:text-purple-900 transition-colors">
                <span>View Full Points Ledger</span>
                <i class="fas fa-arrow-right ml-1.5 text-3xs"></i>
            </a>
        </div>
    </dl>
</div>
