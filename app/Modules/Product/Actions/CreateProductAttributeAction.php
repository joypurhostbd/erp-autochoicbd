<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductAttribute;
use App\Ship\Abstracts\Actions\Action;

class CreateProductAttributeAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(array $data): ProductAttribute
    {
        return $this->transaction(function () use ($data) {
            $attribute = $this->productRepository->createProductAttribute([
                'name' => $data['name'],
                'type' => $data['type'] ?? 'select',
                'is_required' => $data['is_required'] ?? false,
                'sort_order' => $data['sort_order'] ?? 0,
            ]);

            if (! empty($data['values'])) {
                foreach ($data['values'] as $val) {
                    $attrVal = $attribute->values()->create([
                        'value' => $val['value'],
                        'display_value' => $val['display_value'] ?? $val['value'],
                        'color_code' => $val['color_code'] ?? null,
                        'sort_order' => $val['sort_order'] ?? 0,
                    ]);

                    if (isset($val['image']) && $val['image']) {
                        $path = $val['image']->store('attributes/values', 'public');
                        $this->productRepository->updateProductAttributeValue($attrVal, ['image' => $path]);
                    }
                }
            }

            return $attribute->load('values');
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'in:select,text,number,color,image'],
            'is_required' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
            'values' => ['nullable', 'array'],
            'values.*.value' => ['required', 'string'],
            'values.*.display_value' => ['nullable', 'string'],
            'values.*.color_code' => ['nullable', 'string'],
            'values.*.sort_order' => ['nullable', 'integer'],
            'values.*.image' => ['nullable', 'image'],
        ];
    }

    public function htmlResponse($attribute = null)
    {
        return redirect()
            ->route('product-attributes.index')
            ->with('success', 'Attribute created successfully.');
    }

    public function jsonResponse($attribute = null, $status = 200)
    {
        return response()->json(['message' => 'Attribute created.', 'data' => $attribute], 201);
    }
}
