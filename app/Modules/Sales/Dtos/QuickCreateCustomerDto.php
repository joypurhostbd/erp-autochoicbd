<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Modules\Crm\Models\Customer;
use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class QuickCreateCustomerDto extends Dto
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $phone = null,
        public readonly ?string $email = null,
        public readonly ?string $address = null,
        public readonly ?int $assigned_employee_id = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        return new static(
            name: $request->filled('name') ? trim((string) $request->name) : null,
            phone: $request->filled('phone') ? Customer::normalizePhoneNumber((string) $request->phone) : null,
            email: $request->filled('email') ? trim((string) $request->email) : null,
            address: $request->filled('address') ? trim((string) $request->address) : null,
            assigned_employee_id: $request->filled('assigned_employee_id') ? (int) $request->assigned_employee_id : null,
        );
    }
}
