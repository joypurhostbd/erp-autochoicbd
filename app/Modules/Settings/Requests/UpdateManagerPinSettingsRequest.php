<?php

declare(strict_types=1);

namespace App\Modules\Settings\Requests;

use App\Modules\Accounting\Models\ManagerPinOverride;
use Illuminate\Foundation\Http\FormRequest;

class UpdateManagerPinSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'current_pin' => ['nullable', 'string'],
            'new_pin' => ['nullable', 'string', 'min:4', 'max:8'],
            'confirm_pin' => ['nullable', 'string', 'same:new_pin'],
            'lock_timeout' => ['nullable', 'integer', 'in:-2,-1,0,15,30,60,120,300,600'],
            'restricted_actions' => ['nullable', 'array'],
            'restricted_actions.*' => ['string', 'in:'.implode(',', [
                ManagerPinOverride::ACTION_DISCOUNT,
                ManagerPinOverride::ACTION_REFUND,
                ManagerPinOverride::ACTION_DELETE_ITEM,
                ManagerPinOverride::ACTION_PRICE_CHANGE,
                ManagerPinOverride::ACTION_FORCE_CHECKOUT,
                ManagerPinOverride::ACTION_OVERRIDE_LIMIT,
            ])],
        ];
    }
}
