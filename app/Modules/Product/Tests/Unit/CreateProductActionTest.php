<?php

declare(strict_types=1);

namespace App\Modules\Product\Tests\Unit;

use App\Modules\Product\Actions\CreateProductAction;
use App\Modules\Product\Dtos\CreateProductDto;
use App\Modules\Product\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreateProductActionTest extends TestCase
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
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_it_creates_a_product(): void
    {
        $dto = new CreateProductDto(
            name: 'Test Product',
            sku: 'SKU-001',
            barcode: '1234567890',
            selling_price: 100.00,
            cost_price: 50.00,
            stock_quantity: 10.0,
        );

        $product = CreateProductAction::make()->run($dto);

        $this->assertInstanceOf(Product::class, $product);
        $this->assertEquals('Test Product', $product->name);
        $this->assertEquals(100.00, $product->selling_price);
        $this->assertEquals(10.0, $product->stock_quantity);
    }

    public function test_it_creates_a_product_with_brand_id(): void
    {
        $dto = new CreateProductDto(
            name: 'Branded Product',
            sku: 'SKU-BRAND-01',
            brand_id: 42,
            selling_price: 250.00,
        );

        $product = CreateProductAction::make()->run($dto);

        $this->assertInstanceOf(Product::class, $product);
        $this->assertEquals(42, $product->brand_id);
    }

    public function test_it_normalizes_brand_name_or_id_in_dto(): void
    {
        $dtoFromId = CreateProductDto::fromArray([
            'name' => 'Brand Test 1',
            'sku' => 'SKU-BT-1',
            'brand' => '55',
        ]);
        $this->assertEquals(55, $dtoFromId->brand_id);
    }

    public function test_dto_defaults(): void
    {
        $dto = new CreateProductDto(name: 'Test', sku: 'SKU-001');

        $this->assertEquals('fifo', $dto->inventory_method);
        $this->assertEquals('simple', $dto->product_type);
        $this->assertTrue($dto->track_inventory);
        $this->assertTrue($dto->manage_stock);
    }

    public function test_validation_rules(): void
    {
        $action = CreateProductAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('name', $rules);
        $this->assertArrayHasKey('barcode', $rules);
        $this->assertArrayHasKey('selling_price', $rules);
        $this->assertArrayHasKey('track_batch', $rules);
        $this->assertArrayHasKey('track_manufacturing_date', $rules);
        $this->assertArrayHasKey('default_manufacturing_date', $rules);
        $this->assertArrayHasKey('track_expiry_date', $rules);
        $this->assertArrayHasKey('auto_calculate_expiry', $rules);
        $this->assertArrayHasKey('require_batch_on_purchase', $rules);
        $this->assertArrayHasKey('require_batch_on_sale', $rules);
    }

    public function test_batch_tracking_configuration_in_create_product(): void
    {
        $dto = CreateProductDto::fromArray([
            'name' => 'Batch Test Product',
            'sku' => 'BATCH-001',
            'track_batch' => true,
            'track_manufacturing_date' => true,
            'default_manufacturing_date' => '2026-01-01',
            'track_expiry_date' => true,
            'auto_calculate_expiry' => true,
            'batch_number_prefix' => 'LOT',
            'require_batch_on_purchase' => true,
            'require_batch_on_sale' => true,
            'default_expiry_days' => 180,
        ]);

        $this->assertIsArray($dto->attributes);
        $this->assertTrue($dto->attributes['batch_tracking']['enabled']);
        $this->assertTrue($dto->attributes['batch_tracking']['track_manufacturing_date']);
        $this->assertEquals('2026-01-01', $dto->attributes['batch_tracking']['default_manufacturing_date']);
        $this->assertTrue($dto->attributes['batch_tracking']['track_expiry_date']);
        $this->assertTrue($dto->attributes['batch_tracking']['auto_calculate_expiry']);
        $this->assertEquals('LOT', $dto->attributes['batch_tracking']['batch_number_prefix']);
        $this->assertTrue($dto->attributes['batch_tracking']['require_batch_on_purchase']);
        $this->assertTrue($dto->attributes['batch_tracking']['require_batch_on_sale']);
        $this->assertEquals(180, $dto->attributes['batch_tracking']['default_expiry_days']);

        $product = CreateProductAction::make()->run($dto);
        $this->assertTrue($product->hasBatchTracking());
        $this->assertTrue($product->trackManufacturingDate());
        $this->assertTrue($product->autoCalculateExpiry());
        $this->assertTrue($product->trackExpiryDate());
        $this->assertTrue($product->requireBatchOnPurchase());
        $this->assertTrue($product->requireBatchOnSale());
    }

    public function test_it_creates_a_product_with_wholesale_selling_price(): void
    {
        $dto = new CreateProductDto(
            name: 'Wholesale Test Product',
            sku: 'WS-001',
            barcode: '987654321',
            selling_price: 150.00,
            wholesale_selling_price: 120.00,
            cost_price: 90.00,
            stock_quantity: 25.0,
        );

        $product = CreateProductAction::make()->run($dto);

        $this->assertInstanceOf(Product::class, $product);
        $this->assertEquals('Wholesale Test Product', $product->name);
        $this->assertEquals(150.00, $product->selling_price);
        $this->assertEquals(120.00, $product->wholesale_selling_price);
    }

    public function test_batch_tracking_with_expiry_and_mfg_disabled(): void
    {
        $dto = CreateProductDto::fromArray([
            'name' => 'Non-Expiring Batch Product',
            'sku' => 'BATCH-NO-EXP',
            'track_batch' => true,
            'track_manufacturing_date' => false,
            'track_expiry_date' => false,
            'auto_calculate_expiry' => false,
            'batch_number_prefix' => 'HARDWARE',
            'require_batch_on_purchase' => true,
            'require_batch_on_sale' => true,
        ]);

        $this->assertIsArray($dto->attributes);
        $this->assertTrue($dto->attributes['batch_tracking']['enabled']);
        $this->assertFalse($dto->attributes['batch_tracking']['track_manufacturing_date']);
        $this->assertFalse($dto->attributes['batch_tracking']['track_expiry_date']);
        $this->assertFalse($dto->attributes['batch_tracking']['auto_calculate_expiry']);

        $product = CreateProductAction::make()->run($dto);
        $this->assertTrue($product->hasBatchTracking());
        $this->assertFalse($product->trackManufacturingDate());
        $this->assertFalse($product->autoCalculateExpiry());
        $this->assertFalse($product->trackExpiryDate());
    }

    public function test_batch_tracking_defaults_to_uncheck_for_mfg_and_expiry(): void
    {
        $dto = CreateProductDto::fromArray([
            'name' => 'Default Dates Unchecked Batch Product',
            'sku' => 'BATCH-DEF-UNCHECK',
            'track_batch' => true,
        ]);

        $this->assertIsArray($dto->attributes);
        $this->assertTrue($dto->attributes['batch_tracking']['enabled']);
        $this->assertFalse($dto->attributes['batch_tracking']['track_manufacturing_date']);
        $this->assertFalse($dto->attributes['batch_tracking']['track_expiry_date']);
        $this->assertFalse($dto->attributes['batch_tracking']['auto_calculate_expiry']);

        $product = CreateProductAction::make()->run($dto);
        $this->assertTrue($product->hasBatchTracking());
        $this->assertFalse($product->trackManufacturingDate());
        $this->assertFalse($product->autoCalculateExpiry());
        $this->assertFalse($product->trackExpiryDate());
    }

    public function test_it_creates_a_product_with_uploaded_image_file(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('test_product.jpg', 600, 600);

        $dto = CreateProductDto::fromArray([
            'name' => 'Image Product',
            'sku' => 'IMG-001',
            'image' => $file,
        ]);

        $this->assertNotNull($dto->image);
        $this->assertStringStartsWith('products/', $dto->image);

        $product = CreateProductAction::make()->run($dto);

        $this->assertEquals($dto->image, $product->image);
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_it_creates_a_product_with_string_image_path(): void
    {
        $dto = CreateProductDto::fromArray([
            'name' => 'Legacy Image Product',
            'sku' => 'LEG-001',
            'image' => 'products/existing.jpg',
        ]);

        $this->assertEquals('products/existing.jpg', $dto->image);

        $product = CreateProductAction::make()->run($dto);
        $this->assertEquals('products/existing.jpg', $product->image);
    }

    public function test_image_validation_rules_include_10mb_limit(): void
    {
        $file = UploadedFile::fake()->image('test.jpg');
        request()->files->set('image', $file);

        $rules = CreateProductAction::make()->rules();

        $this->assertContains('max:10240', $rules['image']);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('products');
        parent::tearDown();
    }
}
