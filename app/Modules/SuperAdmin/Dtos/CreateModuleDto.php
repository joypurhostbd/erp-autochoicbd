<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Support\Str;

class CreateModuleDto extends Dto
{
    public function __construct(
        public string $name,
        public ?string $slug = null,
        public ?int $parent_id = null,
        public ?string $icon = null,
        public ?string $description = null,
        public ?string $category = null,
        public bool $is_core = false,
        public bool $is_active = true,
        public int $sort_order = 0,
        public ?string $actions_input = null,
        public ?array $actions = null,
    ) {
        if (empty($this->slug)) {
            $this->slug = Str::slug($this->name);
        }
    }

    public static function fromValidated(array $data): static
    {
        return new static(
            name: (string) $data['name'],
            slug: ! empty($data['slug']) ? (string) $data['slug'] : null,
            parent_id: ! empty($data['parent_id']) ? (int) $data['parent_id'] : null,
            icon: ! empty($data['icon']) ? (string) $data['icon'] : null,
            description: ! empty($data['description']) ? (string) $data['description'] : null,
            category: ! empty($data['category']) ? (string) $data['category'] : null,
            is_core: (bool) ($data['is_core'] ?? false),
            is_active: (bool) ($data['is_active'] ?? true),
            sort_order: (int) ($data['sort_order'] ?? 0),
            actions_input: ! empty($data['actions_input']) ? (string) $data['actions_input'] : null,
        );
    }
}
