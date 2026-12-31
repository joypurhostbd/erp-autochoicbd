<?php

declare(strict_types=1);

namespace App\Modules\Product\Tests\Feature;

use App\Modules\Product\Actions\BackfillProductBrandsAction;
use App\Modules\Product\Actions\BulkAssignProductBrandAction;
use App\Modules\Product\Commands\BackfillProductBrandsCommand;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Brand;
use App\Modules\Product\Models\Product;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BackfillProductBrandsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (function_exists('tenancy') && ! tenancy()->initialized) {
            if (Schema::connection('central')->hasTable('tenants')) {
                $tenant = Tenant::find('pos')
                    ?? Tenant::first();
                if ($tenant) {
                    tenancy()->initialize($tenant);
                }
            }
        }

        if (! Schema::hasTable('brands')) {
            Schema::create('brands', function ($table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->string('slug')->nullable();
                $table->text('description')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function ($table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->string('sku')->nullable();
                $table->decimal('cost_price', 15, 4)->default(0);
                $table->decimal('selling_price', 15, 4)->default(0);
                $table->json('attributes')->nullable();
                $table->unsignedBigInteger('brand_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function test_backfill_command_and_alias_are_registered_in_artisan(): void
    {
        $command = app(BackfillProductBrandsCommand::class);
        $this->assertContains('tenants:products:backfill-brands', $command->getAliases());

        $commands = Artisan::all();
        $this->assertArrayHasKey('products:backfill-brands', $commands);
        $this->assertArrayHasKey('tenants:products:backfill-brands', $commands);
    }

    public function test_backfill_action_resolves_brand_from_json_attributes(): void
    {
        $uniqueSlug = 'test-brand-json-'.uniqid();
        $brand = Brand::create([
            'slug' => $uniqueSlug,
            'name' => 'Sony Test',
            'tenant_id' => tenant('id') ?? 'pos',
        ]);

        $product = Product::create([
            'tenant_id' => tenant('id') ?? 'pos',
            'name' => 'Sample Camera',
            'sku' => 'SKU-CAM-'.uniqid(),
            'cost_price' => 100,
            'selling_price' => 150,
            'attributes' => ['brand' => 'Sony Test'],
            'brand_id' => null,
        ]);

        $action = app(BackfillProductBrandsAction::class);
        $result = $action->run(dryRun: false, matchNames: false);

        $this->assertGreaterThanOrEqual(1, $result['matched_attribute']);

        $product->refresh();
        $this->assertSame($brand->id, $product->brand_id);

        $product->forceDelete();
        $brand->forceDelete();
    }

    public function test_backfill_action_resolves_brand_from_product_title_using_match_names(): void
    {
        $uniqueSlug = 'apple-brand-test-'.uniqid();
        $brand = Brand::create([
            'slug' => $uniqueSlug,
            'name' => 'Apple',
            'tenant_id' => tenant('id') ?? 'pos',
        ]);

        $product = Product::create([
            'tenant_id' => tenant('id') ?? 'pos',
            'name' => 'Apple iPhone 15 Pro Max',
            'sku' => 'SKU-IPHONE-'.uniqid(),
            'cost_price' => 900,
            'selling_price' => 1100,
            'attributes' => null,
            'brand_id' => null,
        ]);

        $action = app(BackfillProductBrandsAction::class);

        // Dry run test first
        $dryResult = $action->run(dryRun: true, matchNames: true);
        $product->refresh();
        $this->assertNull($product->brand_id);

        // Live run test
        $liveResult = $action->run(dryRun: false, matchNames: true);
        $this->assertGreaterThanOrEqual(1, $liveResult['matched_name']);

        $product->refresh();
        $this->assertSame($brand->id, $product->brand_id);

        $product->forceDelete();
        $brand->forceDelete();
    }

    public function test_bulk_assign_product_brand_action_updates_selected_products(): void
    {
        $uniqueSlug = 'bulk-brand-test-'.uniqid();
        $brand = Brand::create([
            'slug' => $uniqueSlug,
            'name' => 'Bulk Brand Test',
            'tenant_id' => tenant('id') ?? 'pos',
        ]);

        $product1 = Product::create([
            'tenant_id' => tenant('id') ?? 'pos',
            'name' => 'Product Alpha',
            'sku' => 'SKU-A-'.uniqid(),
            'cost_price' => 10,
            'selling_price' => 20,
            'brand_id' => null,
        ]);

        $product2 = Product::create([
            'tenant_id' => tenant('id') ?? 'pos',
            'name' => 'Product Beta',
            'sku' => 'SKU-B-'.uniqid(),
            'cost_price' => 10,
            'selling_price' => 20,
            'brand_id' => null,
        ]);

        $action = app(BulkAssignProductBrandAction::class);
        $result = $action->run([$product1->id, $product2->id], $brand->id);

        $this->assertTrue($result['success']);
        $this->assertSame(2, $result['assigned_count']);

        $product1->refresh();
        $product2->refresh();

        $this->assertSame($brand->id, $product1->brand_id);
        $this->assertSame($brand->id, $product2->brand_id);

        $product1->forceDelete();
        $product2->forceDelete();
        $brand->forceDelete();
    }

    public function test_product_repository_filters_unassigned_brand(): void
    {
        $uniqueSlug = 'filter-brand-test-'.uniqid();
        $brand = Brand::create([
            'slug' => $uniqueSlug,
            'name' => 'Filter Brand',
            'tenant_id' => tenant('id') ?? 'pos',
        ]);

        $withBrand = Product::create([
            'tenant_id' => tenant('id') ?? 'pos',
            'name' => 'With Brand Product',
            'sku' => 'SKU-WB-'.uniqid(),
            'cost_price' => 10,
            'selling_price' => 20,
            'brand_id' => $brand->id,
        ]);

        $noBrand = Product::create([
            'tenant_id' => tenant('id') ?? 'pos',
            'name' => 'No Brand Product',
            'sku' => 'SKU-NB-'.uniqid(),
            'cost_price' => 10,
            'selling_price' => 20,
            'brand_id' => null,
        ]);

        $repo = app(ProductRepositoryInterface::class);
        $results = $repo->search(['brand_id' => 'unassigned']);

        $ids = collect($results->items())->pluck('id')->all();

        $this->assertContains($noBrand->id, $ids);
        $this->assertNotContains($withBrand->id, $ids);

        $withBrand->forceDelete();
        $noBrand->forceDelete();
        $brand->forceDelete();
    }
}
