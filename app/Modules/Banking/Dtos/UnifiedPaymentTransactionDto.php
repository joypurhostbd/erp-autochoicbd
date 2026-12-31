<?php

declare(strict_types=1);

namespace App\Modules\Banking\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Carbon\CarbonInterface;

class UnifiedPaymentTransactionDto extends Dto
{
    public function __construct(
        public readonly string $id, // composite key: 'cust_12' or 'supp_34'
        public readonly int $rawId,
        public readonly string $type, // 'customer' or 'supplier'
        public readonly string $direction, // 'inflow' (customer received) or 'outflow' (supplier paid)
        public readonly string $paymentNumber,
        public readonly ?string $orderNumber,
        public readonly ?int $orderId,
        public readonly ?string $orderUrl,
        public readonly string $partyType, // 'Customer' or 'Supplier'
        public readonly string $partyName,
        public readonly ?string $partyPhone,
        public readonly ?string $partyEmail,
        public readonly ?int $partyId,
        public readonly ?string $partyUrl,
        public readonly string $paymentMethod,
        public readonly string $paymentMethodLabel,
        public readonly float $amount,
        public readonly string $status,
        public readonly string $statusLabel,
        public readonly ?string $transactionId,
        public readonly ?string $referenceNumber,
        public readonly ?CarbonInterface $paidAt,
        public readonly ?string $processedByName,
        public readonly ?string $notes,
        public readonly ?string $bankName,
        public readonly ?string $warehouseName,
        public readonly int $itemsCount = 0,
        public readonly ?array $rawModel = null,
    ) {}
}
