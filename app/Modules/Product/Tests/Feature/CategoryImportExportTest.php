<?php

declare(strict_types=1);

namespace App\Modules\Product\Tests\Feature;

use App\Modules\Product\Actions\ExportCategoriesAction;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Services\CategoryBulkUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class CategoryImportExportTest extends TestCase
{
    protected CategoryBulkUploadService $service;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function ($table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('name');
                $table->string('slug')->nullable();
                $table->text('description')->nullable();
                $table->string('image')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        } elseif (! Schema::hasColumn('categories', 'name')) {
            Schema::table('categories', function ($table) {
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('name')->nullable();
                $table->string('slug')->nullable();
                $table->text('description')->nullable();
                $table->string('image')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function ($table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('category_id')->nullable();
                $table->string('name')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        $this->service = app(CategoryBulkUploadService::class);
    }

    public function test_category_template_download(): void
    {
        $response = $this->service->generateTemplateStream();

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('categories_bulk_upload_template.csv', $response->headers->get('Content-Disposition'));
    }

    public function test_category_bulk_upload_processes_valid_csv_with_parent_child_hierarchy(): void
    {
        $csvContent = implode("\n", [
            'name,slug,parent_name,description,sort_order,is_active',
            'Computers,computers,,All computing devices,1,1',
            'Laptops,laptops,Computers,Portable laptop computers,2,1',
            'Desktops,desktops,Computers,Desktop workstations,3,1',
        ]);

        $file = UploadedFile::fake()->createWithContent('categories.csv', $csvContent);

        $result = $this->service->processUpload($file);

        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(3, $result->createdCount);
        $this->assertEquals(0, $result->skippedCount);

        $parent = Category::where('name', 'Computers')->first();
        $this->assertNotNull($parent);
        $this->assertNull($parent->parent_id);

        $child = Category::where('name', 'Laptops')->first();
        $this->assertNotNull($child);
        $this->assertEquals($parent->id, $child->parent_id);
    }

    public function test_category_bulk_upload_reports_errors_for_missing_required_fields_and_missing_parent(): void
    {
        $csvContent = implode("\n", [
            'name,parent_name',
            ',NonExistentParent',
            'Sub Item,NonExistentParent',
        ]);

        $file = UploadedFile::fake()->createWithContent('invalid_categories.csv', $csvContent);

        $result = $this->service->processUpload($file);

        $this->assertFalse($result->isSuccessful());
        $this->assertNotEmpty($result->errors);
        $this->assertEquals(0, $result->createdCount);
        $this->assertEquals(2, $result->skippedCount);
    }

    public function test_export_categories_action_streams_csv(): void
    {
        Category::create([
            'name' => 'Home Appliances',
            'slug' => 'home-appliances',
            'description' => 'Kitchen appliances',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $action = app(ExportCategoriesAction::class);
        $request = Request::create('/categories/export', 'GET');

        $response = $action->run($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('categories_export_', $response->headers->get('Content-Disposition'));
    }

    public function test_export_categories_action_as_controller_returns_streamed_response(): void
    {
        $action = app(ExportCategoriesAction::class);
        $request = Request::create('/categories/export', 'GET');

        $response = $action->asController($request);

        $this->assertInstanceOf(StreamedResponse::class, $response);
        $this->assertEquals(200, $response->getStatusCode());
    }
}
