<?php

declare(strict_types=1);

namespace App\Modules\Product\Tests\Unit;

use App\Modules\Product\Actions\UpdateProductAction;
use App\Modules\Product\Dtos\UpdateProductDto;
use App\Modules\Product\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UpdateProductActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('products');
        Schema::create('products', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->string('barcode')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->string('unit')->nullable()->default('pcs');
            $table->unsignedBigInteger('tax_id')->nullable();
            $table->decimal('cost_price', 15, 2)->default(0);
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->decimal('wholesale_selling_price', 15, 2)->nullable()->default(0);
            $table->decimal('stock_quantity', 15, 2)->default(0);
            $table->decimal('min_stock_level', 15, 2)->default(0);
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('track_inventory')->default(true);
            $table->string('inventory_method')->default('fifo');
            $table->string('product_type')->default('simple');
            $table->boolean('is_variable')->default(false);
            $table->boolean('is_composite')->default(false);
            $table->boolean('is_service')->default(false);
            $table->boolean('manage_stock')->default(true);
            $table->text('description')->nullable();
            $table->string('warranty')->nullable();
            $table->string('custom_field')->nullable();
            $table->json('attributes')->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_it_updates_product_basic_fields(): void
    {
        $product = Product::create([
            'name' => 'Original Name',
            'sku' => 'SKU-001',
            'selling_price' => 100.00,
        ]);

        $dto = UpdateProductDto::fromArray([
            'name' => 'Updated Name',
            'selling_price' => 150.00,
        ]);

        $updated = UpdateProductAction::make()->run($product, $dto);

        $this->assertEquals('Updated Name', $updated->name);
        $this->assertEquals(150.00, $updated->selling_price);
        $this->assertEquals('SKU-001', $updated->sku);
    }

    public function test_it_updates_product_brand_id(): void
    {
        $product = Product::create([
            'name' => 'Original Name',
            'sku' => 'SKU-001',
            'selling_price' => 100.00,
            'brand_id' => 10,
        ]);

        $dto = UpdateProductDto::fromArray([
            'brand_id' => 20,
        ]);

        $updated = UpdateProductAction::make()->run($product, $dto);

        $this->assertEquals(20, $updated->brand_id);
    }

    public function test_it_updates_product_with_new_uploaded_image_and_deletes_old_image(): void
    {
        Storage::fake('public');

        // Put an initial image on fake storage
        $oldImagePath = 'products/old_image.jpg';
        Storage::disk('public')->put($oldImagePath, 'old image content');
        Storage::disk('public')->assertExists($oldImagePath);

        $product = Product::create([
            'name' => 'Product With Image',
            'sku' => 'SKU-IMG',
            'image' => $oldImagePath,
        ]);

        $newFile = UploadedFile::fake()->image('new_product.png', 400, 400);

        $dto = UpdateProductDto::fromArray([
            'image' => $newFile,
        ]);

        $this->assertNotNull($dto->image);
        $this->assertNotEquals($oldImagePath, $dto->image);

        $updated = UpdateProductAction::make()->run($product, $dto);

        $this->assertEquals($dto->image, $updated->image);
        Storage::disk('public')->assertExists($updated->image);
        Storage::disk('public')->assertMissing($oldImagePath);
    }

    public function test_it_removes_product_image_when_remove_image_is_true(): void
    {
        Storage::fake('public');

        $oldImagePath = 'products/to_remove.jpg';
        Storage::disk('public')->put($oldImagePath, 'image content');
        Storage::disk('public')->assertExists($oldImagePath);

        $product = Product::create([
            'name' => 'Product To Remove Image',
            'sku' => 'SKU-REM',
            'image' => $oldImagePath,
        ]);

        $dto = UpdateProductDto::fromArray([
            'remove_image' => true,
        ]);

        $updated = UpdateProductAction::make()->run($product, $dto);

        $this->assertNull($updated->image);
        Storage::disk('public')->assertMissing($oldImagePath);
    }

    public function test_it_preserves_existing_image_when_image_is_not_provided(): void
    {
        Storage::fake('public');

        $oldImagePath = 'products/preserve.jpg';
        Storage::disk('public')->put($oldImagePath, 'preserve content');

        $product = Product::create([
            'name' => 'Preserve Image Product',
            'sku' => 'SKU-PRES',
            'image' => $oldImagePath,
        ]);

        $dto = UpdateProductDto::fromArray([
            'name' => 'Preserve Image New Name',
        ]);

        $updated = UpdateProductAction::make()->run($product, $dto);

        $this->assertEquals('Preserve Image New Name', $updated->name);
        $this->assertEquals($oldImagePath, $updated->image);
        Storage::disk('public')->assertExists($oldImagePath);
    }

    public function test_update_image_validation_rules_include_10mb_limit(): void
    {
        $file = UploadedFile::fake()->image('test.jpg');
        request()->files->set('image', $file);

        $rules = UpdateProductAction::make()->rules();

        $this->assertContains('max:10240', $rules['image']);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('products');
        parent::tearDown();
    }
}
