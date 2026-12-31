<?php

namespace App\Modules\Purchase\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Purchase\Requests\StoreReceiptTemplateRequest;
use App\Modules\Purchase\Requests\UpdateReceiptTemplateRequest;
use App\Modules\Sales\Models\ReceiptTemplate;
use App\Modules\Sales\Services\ReceiptTemplatePresetRegistry;

class ReceiptTemplateController extends Controller
{
    public function __construct(
        public ReceiptTemplatePresetRegistry $presetRegistry
    ) {}

    /**
     * Display receipt templates.
     */
    public function index()
    {
        $templates = ReceiptTemplate::query()->orderBy('is_default', 'desc')
            ->orderBy('name')
            ->paginate(20);

        return view('receipt-templates.index', compact('templates'));
    }

    /**
     * Show form to create receipt template.
     */
    public function create()
    {
        $presets = $this->presetRegistry->presets();
        $variables = $this->presetRegistry->availableVariables();
        $previewSampleData = $this->presetRegistry->buildPreviewSampleData();

        return view('receipt-templates.create', compact('presets', 'variables', 'previewSampleData'));
    }

    /**
     * Store receipt template.
     */
    public function store(StoreReceiptTemplateRequest $request)
    {
        $validated = $request->validated();
        $validated['show_logo'] = $request->boolean('show_logo');
        $validated['show_qr_code'] = $request->boolean('show_qr_code');
        $validated['is_default'] = $request->boolean('is_default');
        $validated['is_active'] = $request->boolean('is_active');
        $validated['settings'] = ReceiptTemplate::normalizeSettings(
            $validated['settings'] ?? [],
            (int) ($validated['width'] ?? 80),
            [],
            ! $request->has('settings')
        );

        $template = ReceiptTemplate::query()->create($validated);

        return redirect()
            ->route('receipt-templates.show', $template->id)
            ->with('success', 'Receipt template created successfully!');
    }

    /**
     * Show receipt template.
     */
    public function show($id)
    {
        $template = ReceiptTemplate::query()->findOrFail($id);
        $previewSampleData = $this->presetRegistry->buildPreviewSampleData($template);

        return view('receipt-templates.show', compact('template', 'previewSampleData'));
    }

    /**
     * Show form to edit receipt template.
     */
    public function edit($id)
    {
        $template = ReceiptTemplate::query()->findOrFail($id);
        $presets = $this->presetRegistry->presets();
        $variables = $this->presetRegistry->availableVariables();
        $previewSampleData = $this->presetRegistry->buildPreviewSampleData($template);

        return view('receipt-templates.edit', compact('template', 'presets', 'variables', 'previewSampleData'));
    }

    /**
     * Update receipt template.
     */
    public function update(UpdateReceiptTemplateRequest $request, $id)
    {
        $template = ReceiptTemplate::query()->findOrFail($id);

        $validated = $request->validated();
        $validated['show_logo'] = $request->boolean('show_logo');
        $validated['show_qr_code'] = $request->boolean('show_qr_code');
        $validated['is_default'] = $request->boolean('is_default');
        $validated['is_active'] = $request->boolean('is_active');
        $validated['settings'] = ReceiptTemplate::normalizeSettings(
            $validated['settings'] ?? [],
            (int) ($validated['width'] ?? $template->width ?? 80),
            is_array($template->settings) ? $template->settings : [],
            ! $request->has('settings')
        );

        $template->update($validated);

        return redirect()
            ->route('receipt-templates.show', $template->id)
            ->with('success', 'Receipt template updated successfully!');
    }

    /**
     * Delete receipt template.
     */
    public function destroy($id)
    {
        $template = ReceiptTemplate::query()->findOrFail($id);

        if ($template->is_default) {
            return redirect()
                ->back()
                ->with('error', 'Cannot delete default template. Set another template as default first.');
        }

        $template->delete();

        return redirect()
            ->route('receipt-templates.index')
            ->with('success', 'Receipt template deleted successfully!');
    }
}
