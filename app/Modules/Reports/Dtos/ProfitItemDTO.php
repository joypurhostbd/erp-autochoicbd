<?php

namespace App\Modules\Reports\Dtos;

class ProfitItemDTO
{
    public function __construct(
        public int|string $orderId,
        public string $orderNumber,
        public string $orderDate,
        public string $productName,
        public string $sku,
        public float $quantity,
        public float $unitCost,
        public float $unitPrice,
        public float $itemDiscount,
        public float $orderDiscount,
        public float $purItemDiscount = 0.0,
        public float $purOrderDiscount = 0.0,
        public float $netSales = 0.0,
        public float $totalCost = 0.0,
        public float $profit = 0.0,
        public float $profitMargin = 0.0,
        public ?string $customerName = null,
        public ?string $salespersonName = null,
        public ?string $paymentMethod = null,
        public ?string $warehouseName = null
    ) {}

    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'order_number' => $this->orderNumber,
            'order_date' => $this->orderDate,
            'product_name' => $this->productName,
            'sku' => $this->sku,
            'quantity' => $this->quantity,
            'unit_cost' => $this->unitCost,
            'unit_price' => $this->unitPrice,
            'item_discount' => $this->itemDiscount,
            'order_discount' => $this->orderDiscount,
            'pur_item_discount' => $this->purItemDiscount,
            'pur_order_discount' => $this->purOrderDiscount,
            'net_sales' => $this->netSales,
            'total_cost' => $this->totalCost,
            'profit' => $this->profit,
            'profit_margin' => $this->profitMargin,
            'customer_name' => $this->customerName,
            'salesperson_name' => $this->salespersonName,
            'payment_method' => $this->paymentMethod,
            'warehouse_name' => $this->warehouseName,
        ];
    }
}
