<?php

declare(strict_types=1);

namespace App\Modules\Reports\Dtos;

class AuditLogFilterDto
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?string $userId = null,
        public readonly ?string $action = null,
        public readonly ?string $modelType = null,
        public readonly ?string $status = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly int $perPage = 50,
        public readonly int $page = 1,
    ) {}

    public static function fromRequest(array $validatedData): self
    {
        return new self(
            search: ! empty($validatedData['search']) ? trim((string) $validatedData['search']) : null,
            userId: ! empty($validatedData['user_id']) ? (string) $validatedData['user_id'] : null,
            action: ! empty($validatedData['action']) ? (string) $validatedData['action'] : null,
            modelType: ! empty($validatedData['model_type']) ? (string) $validatedData['model_type'] : null,
            status: ! empty($validatedData['status']) ? (string) $validatedData['status'] : null,
            dateFrom: ! empty($validatedData['date_from']) ? (string) $validatedData['date_from'] : null,
            dateTo: ! empty($validatedData['date_to']) ? (string) $validatedData['date_to'] : null,
            perPage: isset($validatedData['per_page']) ? (int) $validatedData['per_page'] : 50,
            page: isset($validatedData['page']) ? (int) $validatedData['page'] : 1,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'search' => $this->search,
            'user_id' => $this->userId,
            'action' => $this->action,
            'model_type' => $this->modelType,
            'status' => $this->status,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'per_page' => $this->perPage,
            'page' => $this->page,
        ], fn ($val) => $val !== null && $val !== '');
    }
}
