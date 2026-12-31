<?php

namespace App\Modules\Reports\Dtos;

class ProfitReturnItemDTO
{
    public function __construct(
        public int|string $returnId,
        public string $returnNumber,
        public int|string $orderId,
        public string $orderNumber,
        public string $customerName,
        public string $productName,
        public string $sku,
        public float $returnQuantity,
        public float $unitPrice,
        public float $itemDiscount,
        public float $netReturn,
        public float $cogsReversed,
        public float $profitImpact,
        public string $settlementMethod,
        public string $status,
        public string $returnDate,
        public ?string $warehouseName = null
    ) {}

    public function toArray(): array
    {
        return [
            'return_id' => $this->returnId,
            'return_number' => $this->returnNumber,
            'order_id' => $this->orderId,
            'order_number' => $this->orderNumber,
            'customer_name' => $this->customerName,
            'product_name' => $this->productName,
            'sku' => $this->sku,
            'return_quantity' => $this->returnQuantity,
            'unit_price' => $this->unitPrice,
            'item_discount' => $this->itemDiscount,
            'net_return' => $this->netReturn,
            'cogs_reversed' => $this->cogsReversed,
            'profit_impact' => $this->profitImpact,
            'settlement_method' => $this->settlementMethod,
            'status' => $this->status,
            'return_date' => $this->returnDate,
            'warehouse_name' => $this->warehouseName,
        ];
    }
}
