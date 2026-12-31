<?php

namespace App\Modules\Sales\Dtos;

use App\Modules\Sales\Requests\POS\QuickCheckoutRequest;

class CheckoutData
{
    public function __construct(public readonly array $data) {}

    public static function fromRequest(QuickCheckoutRequest $request): self
    {
        return new self($request->validated());
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function all(): array
    {
        return $this->data;
    }
}
