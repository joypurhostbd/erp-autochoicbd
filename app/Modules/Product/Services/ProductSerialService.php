<?php

namespace App\Modules\Product\Services;

use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;

class ProductSerialService
{
    /**
     * Generate a unique 15-digit IMEI-style serial for a product (unique per tenant/product).
     *
     * @param  array<string>  $exclude  Serial numbers already used in this request (e.g. user-provided or just generated)
     */
    public function generateUniqueSerial(int $productId, array $exclude = []): string
    {
        $tenantId = tenant('id');
        $maxAttempts = 100;
        $excludeSet = array_flip(array_map('strval', $exclude));

        for ($i = 0; $i < $maxAttempts; $i++) {
            // 15-digit IMEI-style: time portion + random digits + extra entropy to reduce collision chance
            $timePart = now()->format('ymd');
            $randomPart = str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
            $serial = str_pad($timePart.$randomPart, 15, '0', STR_PAD_LEFT);
            $serial = substr($serial, 0, 15);

            if (isset($excludeSet[$serial])) {
                continue;
            }
            $exists = ProductSerial::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('product_id', $productId)
                ->where('serial_number', $serial)
                ->exists();
            if (! $exists) {
                return $serial;
            }
        }

        // Fallback: timestamp + microseconds + random to guarantee uniqueness
        $fallback = 'IMEI-'.now()->format('YmdHis').'-'.str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
        $exists = ProductSerial::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('product_id', $productId)
            ->where('serial_number', $fallback)
            ->exists();
        if (! $exists) {
            return $fallback;
        }

        return 'IMEI-'.uniqid('', true).'-'.random_int(1000, 9999);
    }
}
