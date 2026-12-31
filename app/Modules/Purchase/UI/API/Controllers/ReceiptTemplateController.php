<?php

namespace App\Modules\Purchase\UI\API\Controllers;

use App\Modules\Purchase\Requests\StoreReceiptTemplateRequest;
use App\Modules\Purchase\Requests\UpdateReceiptTemplateRequest;
use App\Modules\Sales\Models\ReceiptTemplate;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;

class ReceiptTemplateController extends BaseController
{
    /**
     * Display a listing of receipt templates.
     */
    public function index(Request $request)
    {
        $query = ReceiptTemplate::query()->when(
            $request->has('is_active') && $request->input('is_active') !== null && $request->input('is_active') !== '',
            fn ($q) => $q->where('is_active', $request->boolean('is_active'))
        );

        if ($request->per_page) {
            $templates = $query->orderBy('is_default', 'desc')->orderBy('name')->paginate($request->per_page);

            return $this->sendPaginatedResponse($templates, 'Receipt templates retrieved successfully');
        }

        $templates = $query->orderBy('is_default', 'desc')->orderBy('name')->get();

        return $this->sendResponse($templates, 'Receipt templates retrieved successfully');
    }

    /**
     * Store a newly created receipt template.
     */
    public function store(StoreReceiptTemplateRequest $request)
    {
        $validated = $request->validated();
        if (array_key_exists('settings', $validated) && is_array($validated['settings'])) {
            $validated['settings'] = ReceiptTemplate::normalizeSettings(
                $validated['settings'],
                (int) ($validated['width'] ?? 80),
                [],
                true
            );
        }

        $template = ReceiptTemplate::query()->create($validated);

        return $this->sendResponse($template, 'Receipt template created successfully', 201);
    }

    /**
     * Display the specified receipt template.
     */
    public function show($id)
    {
        $template = ReceiptTemplate::query()->findOrFail($id);

        return $this->sendResponse($template, 'Receipt template retrieved successfully');
    }

    /**
     * Update the specified receipt template.
     */
    public function update(UpdateReceiptTemplateRequest $request, $id)
    {
        $template = ReceiptTemplate::query()->findOrFail($id);

        $validated = $request->validated();
        if (array_key_exists('settings', $validated) && is_array($validated['settings'])) {
            $validated['settings'] = ReceiptTemplate::normalizeSettings(
                $validated['settings'],
                (int) ($validated['width'] ?? $template->width ?? 80),
                is_array($template->settings) ? $template->settings : [],
                true
            );
        }

        $template->update($validated);

        return $this->sendResponse($template, 'Receipt template updated successfully');
    }

    /**
     * Remove the specified receipt template.
     */
    public function destroy($id)
    {
        $template = ReceiptTemplate::query()->findOrFail($id);

        if ($template->is_default) {
            return $this->sendError('Cannot delete default template. Set another template as default first.', [], 403);
        }

        $template->delete();

        return $this->sendResponse([], 'Receipt template deleted successfully');
    }
}
