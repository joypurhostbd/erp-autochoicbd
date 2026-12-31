<?php

declare(strict_types=1);

namespace App\Modules\Hr\Contracts;

use App\Modules\Hr\Dtos\CommissionSettingsDto;
use Illuminate\Support\Collection;

interface CommissionSettingsServiceInterface
{
    /**
     * Retrieve all commission settings formatted for view rendering, including resolved selected products, categories, and customer groups.
     *
     * @return array{settings: array<string, mixed>, selectedProducts: Collection, categories: Collection, customerGroups: array<int, string>}
     */
    public function getSettingsForView(): array;

    /**
     * Retrieve current settings as a strongly typed DTO.
     */
    public function getSettingsDto(): CommissionSettingsDto;

    /**
     * Save/persist commission settings from a DTO.
     */
    public function updateSettings(CommissionSettingsDto $dto): void;

    /**
     * Search active products for commission configuration autocompletion.
     *
     * @return array<int, array{id: int, name: string, sku: ?string, label: string, price: float}>
     */
    public function searchProducts(string $query, int $limit = 20): array;
}
