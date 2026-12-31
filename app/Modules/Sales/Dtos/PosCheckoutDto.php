<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Modules\Crm\Models\Customer;
use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

/**
 * POS-specific checkout DTO that captures all POS parameters
 * beyond the standard CreateSalesOrderDto fields.
 *
 * This DTO is used to pass structured
 * POS data (store credit, EMI, loyalty, split payments, etc.)
 * into CreateSalesOrderAction.
 */
class PosCheckoutDto extends Dto
{
    /**
     * @param  int  $customer_id  Customer placing the order
     * @param  int  $warehouse_id  POS warehouse
     * @param  array  $items  Line items [{product_id, variant_id?, quantity, unit_price, serial_imei?, ...}]
     * @param  string  $payment_method  Primary payment method (cash, card, bank_transfer, etc.)
     * @param  float  $payment_amount  Tendered amount
     * @param  float  $discount_rate  Order-level discount %
     * @param  float  $tax_rate  Tax rate %
     * @param  float  $loyalty_points_used  Loyalty points redeemed
     * @param  float  $store_credit_used  Wallet/store-credit amount to deduct
     * @param  float  $change_to_wallet  Excess change returned as store credit
     * @param  string  $payment_type  'full' or 'emi'
     * @param  int|null  $emi_plan_id  EMI plan (when payment_type=emi)
     * @param  float  $down_payment  EMI down payment
     * @param  array  $payments  Split-payment array [{method, amount, bank_id?, reference?}]
     * @param  bool  $is_due_sale  Whether this is a due/partial sale
     * @param  float  $round_off_amount  Round-off adjustment
     * @param  string|null  $notes  Optional notes
     * @param  int|null  $salesperson_id  Override salesperson (Head of Sales)
     */
    public function __construct(
        public readonly ?int $customer_id = null,
        public readonly int $warehouse_id = 0,
        public readonly array $items = [],
        public readonly string $payment_method = 'cash',
        public readonly float $payment_amount = 0.0,
        public readonly float $discount_rate = 0.0,
        public readonly float $tax_rate = 0.0,
        public readonly float $loyalty_points_used = 0.0,
        public readonly float $store_credit_used = 0.0,
        public readonly float $change_to_wallet = 0.0,
        public readonly string $payment_type = 'full',
        public readonly ?int $emi_plan_id = null,
        public readonly float $down_payment = 0.0,
        public readonly array $payments = [],
        public readonly bool $is_due_sale = false,
        public readonly ?float $round_off_amount = null,
        public readonly ?string $notes = null,
        public readonly ?int $salesperson_id = null,
        public readonly ?string $coupon_code = null,
        public readonly ?int $exchange_return_id = null,
    ) {}

    /**
     * Construct from HTTP request with proper type casting.
     */
    public static function fromRequest(Request $request): static
    {
        $data = method_exists($request, 'validated') ? ($request->validated() ?? $request->all()) : $request->all();

        return new static(
            customer_id: ! empty($data['customer_id']) ? (int) $data['customer_id'] : null,
            warehouse_id: (int) ($data['warehouse_id'] ?? 0),
            items: (array) ($data['items'] ?? []),
            payment_method: (string) ($data['payment_method'] ?? 'cash'),
            payment_amount: (float) ($data['payment_amount'] ?? 0),
            discount_rate: (float) ($data['discount_rate'] ?? 0),
            tax_rate: (float) ($data['tax_rate'] ?? 0),
            loyalty_points_used: (float) ($data['loyalty_points_used'] ?? 0),
            store_credit_used: (float) ($data['store_credit_used'] ?? 0),
            change_to_wallet: (float) ($data['change_to_wallet'] ?? 0),
            payment_type: (string) ($data['payment_type'] ?? 'full'),
            emi_plan_id: isset($data['emi_plan_id']) ? (int) $data['emi_plan_id'] : null,
            down_payment: (float) ($data['down_payment'] ?? 0),
            payments: (array) ($data['payments'] ?? []),
            is_due_sale: (bool) ($data['is_due_sale'] ?? false),
            round_off_amount: isset($data['round_off_amount']) ? (float) $data['round_off_amount'] : null,
            notes: $data['notes'] ?? null,
            salesperson_id: isset($data['salesperson_id']) ? (int) $data['salesperson_id'] : null,
            coupon_code: $data['coupon_code'] ?? null,
            exchange_return_id: ! empty($data['exchange_return_id']) ? (int) $data['exchange_return_id'] : null,
        );
    }

    /**
     * Map to CreateSalesOrderDto fields for the Sales Action.
     */
    public function toCreateSalesOrderArray(): array
    {
        return [
            'customer_id' => $this->customer_id,
            'warehouse_id' => $this->warehouse_id,
            'order_type' => 'pos',
            'discount_rate' => $this->discount_rate,
            'tax_rate' => $this->tax_rate,
            'payment_method' => $this->payment_method,
            'payment_type' => $this->payment_type,
            'paid_amount' => $this->payment_amount,
            'notes' => $this->notes,
            'items' => $this->items,
        ];
    }
}
