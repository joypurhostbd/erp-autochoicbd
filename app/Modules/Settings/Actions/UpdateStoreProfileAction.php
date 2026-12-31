<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;

class UpdateStoreProfileAction extends Action
{
    public function run(array $data): array
    {
        return $this->transaction(function () use ($data) {
            $fields = ['store_name', 'store_address', 'store_phone', 'store_email', 'store_website', 'store_tagline'];

            foreach ($fields as $key) {
                if (array_key_exists($key, $data)) {
                    Setting::setValue($key, $data[$key]);
                }
            }

            if (array_key_exists('store_logo', $data) && $data['store_logo']) {
                Setting::setValue('store_logo_path', $data['store_logo']->store('store', 'public'));
            }

            if (array_key_exists('store_favicon', $data) && $data['store_favicon']) {
                Setting::setValue('store_favicon_path', $data['store_favicon']->store('store', 'public'));
            }

            if (array_key_exists('store_watermark', $data) && $data['store_watermark']) {
                Setting::setValue('store_watermark_path', $data['store_watermark']->store('store', 'public'));
            }

            return Setting::getValues($fields);
        });
    }

    public function rules(): array
    {
        return [
            'store_name' => ['nullable', 'string', 'max:255'],
            'store_address' => ['nullable', 'string', 'max:500'],
            'store_phone' => ['nullable', 'string', 'max:50'],
            'store_email' => ['nullable', 'email', 'max:255'],
            'store_website' => ['nullable', 'url', 'max:255'],
            'store_tagline' => ['nullable', 'string', 'max:255'],
            'store_logo' => ['nullable', 'image', 'max:2048'],
            'store_favicon' => ['nullable', 'image', 'max:512'],
            'store_watermark' => ['nullable', 'image', 'max:2048'],
        ];
    }

    public function htmlResponse($settings = null)
    {
        return redirect()
            ->route('settings.store')
            ->with('success', 'Store profile updated successfully.');
    }

    public function jsonResponse($settings = null, $status = 200)
    {
        return response()->json([
            'message' => 'Store profile updated.',
            'data' => $settings,
        ]);
    }
}
