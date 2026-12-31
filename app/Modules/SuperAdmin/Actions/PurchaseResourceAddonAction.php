<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\Accounting\Models\Invoice;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PurchaseResourceAddonAction extends Action
{
    /**
     * Expand tenant resource limits upon add-on purchase.
     *
     * @param  string  $addonType  ('users', 'warehouses', 'orders')
     */
    public function run(Tenant $tenant, string $addonType, int $quantity = 1, float $price = 0.0): Tenant
    {
        return DB::connection('central')->transaction(function () use ($tenant, $addonType, $quantity, $price) {
            $limits = is_array($tenant->resource_limits) ? $tenant->resource_limits : [];

            switch ($addonType) {
                case 'users':
                    $current = (int) ($limits['user_limit'] ?? 5);
                    $limits['user_limit'] = $current + $quantity;
                    $desc = "Purchased +{$quantity} Staff User Seats";
                    break;

                case 'warehouses':
                case 'outlets':
                    $current = (int) ($limits['warehouse_limit'] ?? $limits['outlet_limit'] ?? 1);
                    $limits['warehouse_limit'] = $current + $quantity;
                    $limits['outlet_limit'] = $current + $quantity;
                    $desc = "Purchased +{$quantity} Warehouse/Outlet Locations";
                    break;

                case 'orders':
                    $current = (int) ($limits['order_limit'] ?? 1000);
                    $limits['order_limit'] = $current + $quantity;
                    $desc = "Purchased +{$quantity} Monthly Sales Orders Capacity";
                    break;

                default:
                    $desc = "Purchased Addon {$addonType}";
                    break;
            }

            $tenant->resource_limits = $limits;
            $tenant->save();

            if ($price > 0) {
                Invoice::on('central')->create([
                    'tenant_id' => $tenant->id,
                    'tenant_name' => $tenant->id,
                    'plan_name' => 'Elastic Resource Addon',
                    'subtotal' => $price,
                    'total_amount' => $price,
                    'paid_amount' => $price,
                    'due_amount' => 0.0,
                    'status' => Invoice::STATUS_PAID,
                    'notes' => $desc,
                    'invoice_date' => now(),
                ]);
            }

            Log::info("PurchaseResourceAddonAction: Tenant {$tenant->id} upgraded limits for {$addonType} (+{$quantity})");

            return $tenant;
        });
    }
}
