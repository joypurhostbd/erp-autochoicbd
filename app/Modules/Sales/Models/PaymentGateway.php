<?php

namespace App\Modules\Sales\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;

class PaymentGateway extends Model
{
    use HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'gateway_name',
        'display_name',
        'is_active',
        'environment',
        'merchant_id',
        'merchant_key',
        'merchant_secret',
        'store_id',
        'api_url',
        'callback_url',
        'success_url',
        'fail_url',
        'cancel_url',
        'settings',
        'commission_rate',
        'fixed_fee',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'settings' => 'array',
        'commission_rate' => 'decimal:2',
        'fixed_fee' => 'decimal:2',
    ];

    /**
     * Gateway name constants.
     */
    const GATEWAY_BKASH = 'bkash';

    const GATEWAY_NAGAD = 'nagad';

    const GATEWAY_ROCKET = 'rocket';

    const GATEWAY_SSLCOMMERZ = 'sslcommerz';

    /**
     * Environment constants.
     */
    const ENV_SANDBOX = 'sandbox';

    const ENV_PRODUCTION = 'production';

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Encrypt sensitive fields
        static::saving(function ($gateway) {
            if ($gateway->merchant_secret) {
                $gateway->merchant_secret = Crypt::encryptString($gateway->merchant_secret);
            }
            if ($gateway->merchant_key) {
                $gateway->merchant_key = Crypt::encryptString($gateway->merchant_key);
            }
        });
    }

    /**
     * Get decrypted merchant secret.
     */
    public function getDecryptedSecret(): ?string
    {
        if (! $this->merchant_secret) {
            return null;
        }

        try {
            return Crypt::decryptString($this->merchant_secret);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get decrypted merchant key.
     */
    public function getDecryptedKey(): ?string
    {
        if (! $this->merchant_key) {
            return null;
        }

        try {
            return Crypt::decryptString($this->merchant_key);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Calculate gateway fee for an amount.
     */
    public function calculateFee(float $amount): float
    {
        $commission = ($amount * $this->commission_rate) / 100;

        return $commission + $this->fixed_fee;
    }
}
