<?php

declare(strict_types=1);

namespace App\Modules\Settings\Contracts;

use App\Modules\Settings\Models\Setting;
use Illuminate\Database\Eloquent\Collection;

interface SettingsRepositoryInterface
{
    public function getSetting(string $key, mixed $default = null): mixed;

    public function setSetting(string $key, mixed $value): Setting;

    public function allSettings(): Collection;

    public function listCurrencies(): Collection;

    public function listTaxes(): Collection;

    public function listUnits(): Collection;
}
