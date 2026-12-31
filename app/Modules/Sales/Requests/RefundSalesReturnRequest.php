<?php

declare(strict_types=1);

namespace App\Modules\Sales\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RefundSalesReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('refund', $this->route('return')) ?? false;
    }

    public function rules(): array
    {
        return [
            'refund_splits' => 'required|array|min:1',
            'refund_splits.*.payment_method' => 'required|string|in:cash,bank,mobile_wallet,store_credit,adjust_due',
            'refund_splits.*.amount' => 'required|numeric|min:0.01',
            'refund_splits.*.bank_id' => 'nullable|exists:banks,id',
            'refund_splits.*.reference_no' => 'nullable|string|max:128',
            'refund_splits.*.original_payment_id' => 'nullable|exists:payments,id',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $return = $this->route('return');
            if ($return && ! $return->customer_id) {
                $splits = $this->input('refund_splits', []);
                if (is_array($splits)) {
                    foreach ($splits as $index => $split) {
                        if (($split['payment_method'] ?? null) === 'store_credit') {
                            $validator->errors()->add(
                                "refund_splits.{$index}.payment_method",
                                'Store credit refund is only available for registered customers. Please select Cash or Bank for Walk-in Customers.'
                            );
                        }
                    }
                }
            }
        });
    }
}
