<?php

declare(strict_types=1);

namespace App\Modules\Settings\Repositories;

use App\Modules\Settings\Contracts\SettingsRepositoryInterface;
use App\Modules\Settings\Models\Setting;
use Illuminate\Database\Eloquent\Collection;

class SettingsRepository implements SettingsRepositoryInterface
{
    public function getSetting(string $key, mixed $default = null): mixed
    {
        $setting = Setting::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public function setSetting(string $key, mixed $value): Setting
    {
        return Setting::updateOrCreate(
            ['key' => $key],
            ['value' => is_array($value) ? json_encode($value) : $value]
        );
    }

    public function allSettings(): Collection
    {
        return Setting::all();
    }

    public function listCurrencies(): Collection
    {
        return new Collection;
    }

    public function listTaxes(): Collection
    {
        return new Collection;
    }

    public function listUnits(): Collection
    {
        return new Collection;
    }
}
