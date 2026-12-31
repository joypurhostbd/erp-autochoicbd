<?php

declare(strict_types=1);

namespace App\Modules\Product\Tests\Unit;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Repositories\ProductRepository;
use Tests\TestCase;

class ProductRepositoryTest extends TestCase
{
    public function test_product_repository_instance_bound(): void
    {
        $repo = app(ProductRepositoryInterface::class);
        $this->assertInstanceOf(ProductRepository::class, $repo);
    }
}
