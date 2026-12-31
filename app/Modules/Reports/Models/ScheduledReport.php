<?php

namespace App\Modules\Reports\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class ScheduledReport extends Model
{
    protected $fillable = [
        'tenant_id',
        'name',
        'report_type',
        'frequency',
        'send_time',
        'day_of_week',
        'day_of_month',
        'recipients',
        'is_active',
        'last_sent_at',
    ];

    protected $casts = [
        'recipients' => 'array',
        'is_active' => 'boolean',
        'last_sent_at' => 'datetime',
    ];

    public const FREQUENCY_DAILY = 'daily';

    public const FREQUENCY_WEEKLY = 'weekly';

    public const FREQUENCY_MONTHLY = 'monthly';

    public const TYPE_SALES = 'sales';

    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_WAREHOUSE_STOCK = 'warehouse-stock';

    public const TYPE_PRODUCT_PERFORMANCE = 'product-performance';

    public const TYPE_STOCK_AGEING = 'stock-ageing';

    public const TYPE_TOP_CUSTOMERS_STAFF = 'top-customers-staff';

    public const TYPE_PURCHASE_VS_SALE = 'purchase-vs-sale';

    public static function reportTypes(): array
    {
        return [
            self::TYPE_SALES => 'Sales Report',
            self::TYPE_PURCHASE => 'Purchase Report',
            self::TYPE_WAREHOUSE_STOCK => 'Warehouse Stock',
            self::TYPE_PRODUCT_PERFORMANCE => 'Product Performance',
            self::TYPE_STOCK_AGEING => 'Stock Ageing',
            self::TYPE_TOP_CUSTOMERS_STAFF => 'Top Customers & Staff',
            self::TYPE_PURCHASE_VS_SALE => 'Purchase vs Sale',
        ];
    }

    public static function frequencies(): array
    {
        return [
            self::FREQUENCY_DAILY => 'Daily',
            self::FREQUENCY_WEEKLY => 'Weekly',
            self::FREQUENCY_MONTHLY => 'Monthly',
        ];
    }

    public function isDue(?\DateTimeInterface $at = null): bool
    {
        $at = $at ? Carbon::parse($at) : now();
        $timeStr = $this->send_time instanceof Carbon
            ? $this->send_time->format('H:i')
            : $this->send_time;
        $scheduledTime = Carbon::parse($at->format('Y-m-d').' '.$timeStr);

        if ($at->lt($scheduledTime)) {
            return false;
        }
        if ($at->diffInMinutes($scheduledTime) > 60) {
            return false;
        }

        switch ($this->frequency) {
            case self::FREQUENCY_DAILY:
                return true;
            case self::FREQUENCY_WEEKLY:
                return (int) $at->format('w') === (int) $this->day_of_week;
            case self::FREQUENCY_MONTHLY:
                return (int) $at->format('j') === (int) $this->day_of_month;
        }

        return false;
    }

    public function wasAlreadySentToday(): bool
    {
        if (! $this->last_sent_at) {
            return false;
        }

        return $this->last_sent_at->isToday();
    }
}
