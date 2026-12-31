<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductAttribute;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Storage;

class UpdateProductAttributeAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(ProductAttribute $attribute, array $data): ProductAttribute
    {
        return $this->transaction(function () use ($attribute, $data) {
            $attribute = $this->productRepository->updateProductAttribute($attribute, array_intersect_key($data, array_flip(['name', 'type', 'is_required', 'sort_order'])));

            if (isset($data['values'])) {
                $keepIds = [];
                foreach ($data['values'] as $val) {
                    $valData = [
                        'value' => $val['value'],
                        'display_value' => $val['display_value'] ?? $val['value'],
                        'color_code' => $val['color_code'] ?? null,
                        'sort_order' => $val['sort_order'] ?? 0,
                    ];

                    if (! empty($val['id'])) {
                        $attrVal = $attribute->values()->find($val['id']);
                        if ($attrVal) {
                            if (isset($val['image']) && $val['image']) {
                                if ($attrVal->image) {
                                    Storage::disk('public')->delete($attrVal->image);
                                }
                                $valData['image'] = $val['image']->store('attributes/values', 'public');
                            }
                            $attrVal = $this->productRepository->updateProductAttributeValue($attrVal, $valData);
                            $keepIds[] = $attrVal->id;
                        }
                    } else {
                        $newVal = $attribute->values()->create($valData);
                        if (isset($val['image']) && $val['image']) {
                            $path = $val['image']->store('attributes/values', 'public');
                            $this->productRepository->updateProductAttributeValue($newVal, ['image' => $path]);
                        }
                        $keepIds[] = $newVal->id;
                    }
                }
                $attribute->values()->whereNotIn('id', $keepIds)->get()->each(function ($v) {
                    if ($v->image) {
                        Storage::disk('public')->delete($v->image);
                    }
                    $this->productRepository->deleteProductAttributeValue($v);
                });
            }

            return $attribute->fresh('values');
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'in:select,text,number,color,image'],
            'is_required' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
            'values' => ['nullable', 'array'],
        ];
    }

    public function htmlResponse($attribute = null)
    {
        return redirect()
            ->route('product-attributes.show', $attribute)
            ->with('success', 'Attribute updated.');
    }

    public function jsonResponse($attribute = null, $status = 200)
    {
        return response()->json(['message' => 'Attribute updated.', 'data' => $attribute]);
    }
}
