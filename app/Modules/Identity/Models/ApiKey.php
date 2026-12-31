<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $fillable = ['tenant_id', 'name', 'key_hash', 'key_prefix', 'last_used_at'];

    protected $casts = [
        'last_used_at' => 'datetime',
    ];

    public static function createKey(string $name): array
    {
        $plain = 'pos_'.Str::random(48);
        $prefix = substr($plain, 0, 8);

        self::create([
            'tenant_id' => tenant('id'),
            'name' => $name,
            'key_hash' => Hash::make($plain),
            'key_prefix' => $prefix,
        ]);

        return ['plain' => $plain, 'prefix' => $prefix];
    }

    public static function verify(?string $token): ?self
    {
        if (! $token || strlen($token) < 16) {
            return null;
        }

        $prefix = substr($token, 0, 8);
        $candidates = self::where('tenant_id', tenant('id'))->where('key_prefix', $prefix)->get();

        foreach ($candidates as $key) {
            if (Hash::check($token, $key->key_hash)) {
                $key->update(['last_used_at' => now()]);

                return $key;
            }
        }

        return null;
    }

    public function getMaskedKey(): string
    {
        return $this->key_prefix.str_repeat('*', 44);
    }
}
