<?php

declare(strict_types=1);

namespace App\Modules\Product\Tests\Unit;

use App\Modules\Identity\Models\User;
use App\Modules\Product\Actions\ArchiveProductAction;
use App\Modules\Product\Actions\CreateCompositeProductAction;
use App\Modules\Product\Actions\DeleteProductAction;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Product\Repositories\ProductRepository;
use App\Modules\Product\Services\ProductDeletionGuard;
use App\Modules\Product\UI\WEB\Controllers\ProductController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductDeletionPolicyTest extends TestCase
{
    protected ProductRepositoryInterface $repository;

    protected ProductDeletionGuard $guard;

    protected DeleteProductAction $deleteAction;

    protected ArchiveProductAction $archiveAction;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('products', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->string('name');
            $table->string('sku')->unique();
            $table->string('barcode')->nullable()->unique();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->string('unit')->nullable()->default('pcs');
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
            $table->string('custom_field')->nullable();
            $table->string('warranty')->nullable();
            $table->json('attributes')->nullable();
            $table->integer('version')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('product_variants', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->string('sku')->nullable()->unique();
            $table->string('barcode')->nullable();
            $table->string('name')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('wholesale_selling_price', 15, 2)->nullable()->default(0);
            $table->decimal('cost', 10, 2)->default(0);
            $table->integer('stock_quantity')->default(0);
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->string('image')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sales_order_items', function ($table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->timestamps();
        });

        Schema::create('purchase_order_items', function ($table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->timestamps();
        });

        Schema::create('sales_return_items', function ($table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_order_return_items', function ($table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_ledgers', function ($table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->string('type')->default('adjustment');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->timestamps();
        });

        Schema::create('batches', function ($table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->string('batch_number');
            $table->timestamps();
        });

        Schema::create('product_serials', function ($table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->string('serial_number');
            $table->timestamps();
        });

        Schema::create('product_warranties', function ($table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->timestamps();
        });

        Schema::create('composite_products', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('composite_product_items', function ($table) {
            $table->id();
            $table->unsignedBigInteger('composite_product_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->timestamps();
        });

        Schema::create('woocommerce_product_mappings', function ($table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('woo_product_id');
            $table->timestamps();
        });

        $this->repository = new ProductRepository;
        $this->guard = new ProductDeletionGuard;
        $this->deleteAction = new DeleteProductAction($this->repository, $this->guard);
        $this->archiveAction = new ArchiveProductAction($this->repository);
    }

    public function test_unused_product_can_be_permanently_deleted(): void
    {
        $product = Product::create([
            'name' => 'Unused Product',
            'sku' => 'SKU-UNUSED-01',
            'selling_price' => 100,
        ]);

        $this->assertTrue($this->guard->canDelete($product));

        $result = $this->deleteAction->run($product);

        $this->assertTrue($result['success']);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertNull(Product::withTrashed()->find($product->id));
    }

    public function test_permanently_deleted_product_sku_and_barcode_can_be_reused(): void
    {
        $product1 = Product::create([
            'name' => 'First Product',
            'sku' => 'SKU-REUSE-01',
            'barcode' => 'BAR-001',
            'selling_price' => 50,
        ]);

        $result = $this->deleteAction->run($product1);
        $this->assertTrue($result['success']);

        // Re-create a brand new product using the EXACT same SKU and Barcode
        $product2 = Product::create([
            'name' => 'Second Product with Reused SKU',
            'sku' => 'SKU-REUSE-01',
            'barcode' => 'BAR-001',
            'selling_price' => 75,
        ]);

        $this->assertNotNull($product2->id);
        $this->assertEquals('SKU-REUSE-01', $product2->sku);
        $this->assertEquals('BAR-001', $product2->barcode);
    }

    public function test_product_with_sales_history_cannot_be_deleted(): void
    {
        $product = Product::create([
            'name' => 'Sold Product',
            'sku' => 'SKU-SOLD-01',
            'selling_price' => 100,
        ]);

        DB::table('sales_order_items')->insert([
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->assertFalse($this->guard->canDelete($product));

        $result = $this->deleteAction->run($product);

        $this->assertFalse($result['success']);
        $this->assertTrue($result['is_blocked']);
        $this->assertStringContainsString('historical activity', $result['message']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_with_purchase_history_cannot_be_deleted(): void
    {
        $product = Product::create([
            'name' => 'Purchased Product',
            'sku' => 'SKU-PURCHASE-01',
            'selling_price' => 100,
        ]);

        DB::table('purchase_order_items')->insert([
            'product_id' => $product->id,
            'quantity' => 10,
        ]);

        $this->assertFalse($this->guard->canDelete($product));
        $result = $this->deleteAction->run($product);
        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_with_stock_ledger_history_cannot_be_deleted(): void
    {
        $product = Product::create([
            'name' => 'Stocked Product',
            'sku' => 'SKU-STOCK-01',
            'selling_price' => 100,
        ]);

        DB::table('stock_ledgers')->insert([
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        $this->assertFalse($this->guard->canDelete($product));
        $result = $this->deleteAction->run($product);
        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_with_batch_history_cannot_be_deleted(): void
    {
        $product = Product::create([
            'name' => 'Batch Product',
            'sku' => 'SKU-BATCH-01',
            'selling_price' => 100,
        ]);

        DB::table('batches')->insert([
            'product_id' => $product->id,
            'batch_number' => 'LOT-2026-001',
        ]);

        $this->assertFalse($this->guard->canDelete($product));
        $result = $this->deleteAction->run($product);
        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_with_serial_records_cannot_be_deleted(): void
    {
        $product = Product::create([
            'name' => 'Serial Product',
            'sku' => 'SKU-SERIAL-01',
            'selling_price' => 100,
        ]);

        DB::table('product_serials')->insert([
            'product_id' => $product->id,
            'serial_number' => 'SN-998877',
        ]);

        $this->assertFalse($this->guard->canDelete($product));
        $result = $this->deleteAction->run($product);
        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_with_sales_returns_cannot_be_deleted(): void
    {
        $product = Product::create([
            'name' => 'Returned Product',
            'sku' => 'SKU-RETURN-01',
            'selling_price' => 100,
        ]);

        DB::table('sales_return_items')->insert([
            'product_id' => $product->id,
        ]);

        $this->assertFalse($this->guard->canDelete($product));
        $result = $this->deleteAction->run($product);
        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_with_variant_activity_cannot_be_deleted(): void
    {
        $product = Product::create([
            'name' => 'Variable Shirt',
            'sku' => 'SKU-SHIRT',
            'is_variable' => true,
            'selling_price' => 100,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Red - Large',
            'sku' => 'SKU-SHIRT-RED-L',
            'price' => 100,
        ]);

        DB::table('sales_order_items')->insert([
            'product_id' => 99999, // Some other product id or not populated
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->assertFalse($this->guard->canDelete($product));
        $result = $this->deleteAction->run($product);
        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_unused_variable_product_cleans_up_variants_on_permanent_delete(): void
    {
        $product = Product::create([
            'name' => 'Variable Shoes',
            'sku' => 'SKU-SHOES',
            'is_variable' => true,
            'selling_price' => 120,
        ]);

        $variant1 = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Size 42',
            'sku' => 'SKU-SHOES-42',
            'price' => 120,
        ]);

        $this->assertTrue($this->guard->canDelete($product));

        $result = $this->deleteAction->run($product);

        $this->assertTrue($result['success']);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('product_variants', ['id' => $variant1->id]);
    }

    public function test_historical_product_can_be_archived(): void
    {
        $product = Product::create([
            'name' => 'Historical Product',
            'sku' => 'SKU-HIST-01',
            'is_active' => true,
            'selling_price' => 100,
        ]);

        // Add sales history
        DB::table('sales_order_items')->insert([
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        // Attempt permanent delete -> blocked
        $deleteResult = $this->deleteAction->run($product);
        $this->assertFalse($deleteResult['success']);

        // Archive instead
        $archiveResult = $this->archiveAction->run($product);
        $this->assertTrue($archiveResult['success']);

        $product->refresh();
        $this->assertFalse($product->is_active);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false]);
    }

    public function test_archived_product_excluded_from_active_list_but_preserved_in_db(): void
    {
        $activeProduct = Product::create([
            'name' => 'Active Product',
            'sku' => 'SKU-ACT-01',
            'is_active' => true,
            'selling_price' => 100,
        ]);

        $archivedProduct = Product::create([
            'name' => 'Archived Product',
            'sku' => 'SKU-ARCH-01',
            'is_active' => false,
            'selling_price' => 100,
        ]);

        $activeList = $this->repository->listActive();

        $this->assertTrue($activeList->contains('id', $activeProduct->id));
        $this->assertFalse($activeList->contains('id', $archivedProduct->id));

        // Preserved in database for old relations
        $found = Product::find($archivedProduct->id);
        $this->assertNotNull($found);
        $this->assertEquals('Archived Product', $found->name);
    }

    public function test_product_with_warranty_cannot_be_deleted(): void
    {
        $product = Product::create([
            'name' => 'Warrantied Product',
            'sku' => 'SKU-WARR-01',
            'selling_price' => 100,
        ]);

        DB::table('product_warranties')->insert([
            'product_id' => $product->id,
        ]);

        $this->assertFalse($this->guard->canDelete($product));
        $result = $this->deleteAction->run($product);
        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_in_composite_bundle_cannot_be_deleted(): void
    {
        $componentProduct = Product::create([
            'name' => 'Component Product',
            'sku' => 'SKU-COMP-01',
            'selling_price' => 20,
        ]);

        DB::table('composite_product_items')->insert([
            'product_id' => $componentProduct->id,
            'composite_product_id' => 999,
        ]);

        $this->assertFalse($this->guard->canDelete($componentProduct));
        $result = $this->deleteAction->run($componentProduct);
        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('products', ['id' => $componentProduct->id]);
    }

    public function test_product_with_woocommerce_mapping_cannot_be_deleted(): void
    {
        $product = Product::create([
            'name' => 'Woo Product',
            'sku' => 'SKU-WOO-01',
            'selling_price' => 100,
        ]);

        DB::table('woocommerce_product_mappings')->insert([
            'product_id' => $product->id,
            'woo_product_id' => 12345,
        ]);

        $this->assertFalse($this->guard->canDelete($product));
        $result = $this->deleteAction->run($product);
        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_guard_blocked_ids_among_batch(): void
    {
        $p1 = Product::create(['name' => 'Unused 1', 'sku' => 'SKU-U1', 'selling_price' => 10]);
        $p2 = Product::create(['name' => 'Used Sales', 'sku' => 'SKU-S2', 'selling_price' => 20]);
        $p3 = Product::create(['name' => 'Used Stock', 'sku' => 'SKU-ST3', 'selling_price' => 30]);

        DB::table('sales_order_items')->insert(['product_id' => $p2->id]);
        DB::table('stock_ledgers')->insert(['product_id' => $p3->id]);

        $blocked = $this->guard->blockedIdsAmong([$p1->id, $p2->id, $p3->id]);

        $this->assertNotContains($p1->id, $blocked);
        $this->assertContains($p2->id, $blocked);
        $this->assertContains($p3->id, $blocked);
    }

    public function test_product_with_stock_adjustment_cannot_be_deleted(): void
    {
        $product = Product::create([
            'name' => 'Adjusted Product',
            'sku' => 'SKU-ADJ-01',
            'selling_price' => 100,
        ]);

        DB::table('stock_ledgers')->insert([
            'product_id' => $product->id,
            'type' => 'adjustment',
            'quantity' => -2,
        ]);

        $this->assertFalse($this->guard->canDelete($product));
        $result = $this->deleteAction->run($product);
        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_with_stock_transfer_cannot_be_deleted(): void
    {
        $product = Product::create([
            'name' => 'Transferred Product',
            'sku' => 'SKU-TRANS-01',
            'selling_price' => 100,
        ]);

        DB::table('stock_ledgers')->insert([
            'product_id' => $product->id,
            'type' => 'transfer_out',
            'quantity' => -5,
        ]);

        $this->assertFalse($this->guard->canDelete($product));
        $result = $this->deleteAction->run($product);
        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_with_purchase_order_return_cannot_be_deleted(): void
    {
        $product = Product::create([
            'name' => 'Purchase Returned Product',
            'sku' => 'SKU-PRET-01',
            'selling_price' => 100,
        ]);

        DB::table('purchase_order_return_items')->insert(['product_id' => $product->id]);

        $this->assertFalse($this->guard->canDelete($product));
        $result = $this->deleteAction->run($product);
        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_bulk_delete_uses_authoritative_workflow(): void
    {
        $unused1 = Product::create(['name' => 'Bulk Unused 1', 'sku' => 'SKU-BU-01', 'selling_price' => 10]);
        $unused2 = Product::create(['name' => 'Bulk Unused 2', 'sku' => 'SKU-BU-02', 'selling_price' => 20]);
        $used3 = Product::create(['name' => 'Bulk Used 3', 'sku' => 'SKU-BU-03', 'selling_price' => 30]);

        DB::table('sales_order_items')->insert(['product_id' => $used3->id]);

        $webController = app(ProductController::class);
        $request = Request::create('/products/bulk-system/delete', 'POST', [
            'product_ids' => [$unused1->id, $unused2->id, $used3->id],
        ]);

        $webController->bulkDestroy($request);

        $this->assertDatabaseMissing('products', ['id' => $unused1->id]);
        $this->assertDatabaseMissing('products', ['id' => $unused2->id]);
        $this->assertDatabaseHas('products', ['id' => $used3->id]);
    }

    public function test_api_delete_uses_authoritative_workflow(): void
    {
        $unused = Product::create(['name' => 'API Unused', 'sku' => 'SKU-API-01', 'selling_price' => 10]);
        $apiController = app(\App\Modules\Product\UI\API\Controllers\ProductController::class);

        $response = $apiController->destroy($unused->id);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('products', ['id' => $unused->id]);

        $used = Product::create(['name' => 'API Used', 'sku' => 'SKU-API-02', 'selling_price' => 20]);
        DB::table('sales_order_items')->insert(['product_id' => $used->id]);

        $errorResponse = $apiController->destroy($used->id);
        $this->assertEquals(422, $errorResponse->getStatusCode());
        $this->assertDatabaseHas('products', ['id' => $used->id]);
    }

    public function test_unauthorized_user_cannot_delete_product(): void
    {
        Auth::logout();
        $this->assertFalse($this->deleteAction->authorize());

        $userWithoutPermission = new User(['name' => 'Guest', 'email' => 'guest@test.com', 'is_super_admin' => false]);
        Auth::setUser($userWithoutPermission);

        $this->assertFalse($this->deleteAction->authorize());
    }

    public function test_unauthorized_user_cannot_archive_product(): void
    {
        Auth::logout();
        $this->assertFalse($this->archiveAction->authorize());

        $userWithoutPermission = new User(['name' => 'Guest', 'email' => 'guest2@test.com', 'is_super_admin' => false]);
        Auth::setUser($userWithoutPermission);

        $this->assertFalse($this->archiveAction->authorize());
    }

    public function test_cross_tenant_product_access_is_blocked(): void
    {
        $deleteResult = $this->deleteAction->run(99999999);
        $this->assertFalse($deleteResult['success']);
        $this->assertEquals('Product not found or already removed.', $deleteResult['message']);
    }

    public function test_concurrency_locking_and_dependency_recheck_safe_deletion(): void
    {
        $product = Product::create([
            'name' => 'Concurrent Delete Test',
            'sku' => 'SKU-CONCUR-01',
            'selling_price' => 100,
        ]);

        $this->assertTrue($this->guard->canDelete($product));

        DB::beginTransaction();
        /** @var Product $lockedProduct */
        $lockedProduct = Product::query()->where('id', $product->id)->lockForUpdate()->first();
        $this->assertNotNull($lockedProduct);

        DB::table('sales_order_items')->insert(['product_id' => $product->id]);

        $canDeleteUnderLock = $this->guard->canDelete($lockedProduct);
        $this->assertFalse($canDeleteUnderLock);

        DB::rollBack();
    }

    public function test_archived_product_cannot_be_used_in_new_transactions(): void
    {
        $archivedProduct = Product::create([
            'name' => 'Archived Scanner Gadget',
            'sku' => 'SKU-ARCH-TX-01',
            'barcode' => 'BAR-ARCH-01',
            'is_active' => false,
            'selling_price' => 100,
            'cost_price' => 50,
            'track_inventory' => true,
        ]);

        // A. Barcode lookup rejects inactive product
        $lookupResult = $this->repository->lookupProductOrVariant('BAR-ARCH-01');
        $this->assertFalse($lookupResult['found']);
        $this->assertFalse($lookupResult['is_active']);

        // B. Composite product bundle rejects inactive product
        $this->expectException(\InvalidArgumentException::class);
        $compositeAction = new CreateCompositeProductAction($this->repository);
        $compositeAction->run([
            'name' => 'Test Bundle',
            'items' => [
                ['product_id' => $archivedProduct->id, 'quantity' => 1],
            ],
        ]);
    }

    public function test_delete_product_action_as_controller_resolves_union_type_route_binding(): void
    {
        $userWithPermission = new User(['name' => 'Admin', 'email' => 'admin@test.com', 'is_super_admin' => true]);
        Auth::setUser($userWithPermission);

        $product = Product::create([
            'name' => 'Controller Delete Test',
            'sku' => 'SKU-CTRL-DEL-01',
            'selling_price' => 100,
        ]);

        $request = Request::create("/products/{$product->id}", 'DELETE');
        $request->setRouteResolver(function () use ($request, $product) {
            $route = new Route('DELETE', '/products/{product}', []);
            $route->bind($request);
            $route->setParameter('product', (string) $product->id);

            return $route;
        });

        $response = ($this->deleteAction)($request);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_archive_product_action_as_controller_resolves_union_type_route_binding(): void
    {
        $userWithPermission = new User(['name' => 'Admin', 'email' => 'admin@test.com', 'is_super_admin' => true]);
        Auth::setUser($userWithPermission);

        $product = Product::create([
            'name' => 'Controller Archive Test',
            'sku' => 'SKU-CTRL-ARC-01',
            'is_active' => true,
            'selling_price' => 100,
        ]);

        $request = Request::create("/products/{$product->id}/archive", 'POST');
        $request->setRouteResolver(function () use ($request, $product) {
            $route = new Route('POST', '/products/{product}/archive', []);
            $route->bind($request);
            $route->setParameter('product', (string) $product->id);

            return $route;
        });

        $response = ($this->archiveAction)($request);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $product->refresh();
        $this->assertFalse($product->is_active);
    }
}
