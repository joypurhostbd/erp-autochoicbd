<?php

declare(strict_types=1);

namespace App\Modules\Product\Tests\Feature;

use App\Modules\Product\Actions\ExportBrandsAction;
use App\Modules\Product\Models\Brand;
use App\Modules\Product\Services\BrandBulkUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class BrandImportExportTest extends TestCase
{
    protected BrandBulkUploadService $service;

    protected function setUp(): void
    {
        parent::setUp();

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

        $this->service = app(BrandBulkUploadService::class);
    }

    public function test_brand_template_download(): void
    {
        $response = $this->service->generateTemplateStream();

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('brands_bulk_upload_template.csv', $response->headers->get('Content-Disposition'));
    }

    public function test_brand_bulk_upload_processes_valid_csv(): void
    {
        $csvContent = implode("\n", [
            'name,slug,description,sort_order,is_active',
            'Logitech,logitech,Computer peripherals and accessories,1,1',
            'Razer,razer,High performance gaming hardware,2,1',
        ]);

        $file = UploadedFile::fake()->createWithContent('brands.csv', $csvContent);

        $result = $this->service->processUpload($file);

        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(2, $result->createdCount);
        $this->assertEquals(0, $result->skippedCount);

        $this->assertDatabaseHas('brands', ['name' => 'Logitech', 'slug' => 'logitech']);
        $this->assertDatabaseHas('brands', ['name' => 'Razer', 'slug' => 'razer']);
    }

    public function test_brand_bulk_upload_reports_errors_for_empty_name(): void
    {
        $csvContent = implode("\n", [
            'name,description',
            ',Brand with no name',
            'Valid Brand,Normal description',
        ]);

        $file = UploadedFile::fake()->createWithContent('invalid_brands.csv', $csvContent);

        $result = $this->service->processUpload($file);

        $this->assertTrue($result->isPartial());
        $this->assertEquals(1, $result->createdCount);
        $this->assertEquals(1, $result->skippedCount);
        $this->assertNotEmpty($result->errors);
    }

    public function test_export_brands_action_streams_csv(): void
    {
        Brand::create([
            'name' => 'Asus ROG',
            'slug' => 'asus-rog',
            'description' => 'Republic of Gamers',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $action = app(ExportBrandsAction::class);
        $request = Request::create('/brands/export', 'GET');

        $response = $action->run($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('brands_export_', $response->headers->get('Content-Disposition'));
    }

    public function test_export_brands_action_as_controller_returns_streamed_response(): void
    {
        $action = app(ExportBrandsAction::class);
        $request = Request::create('/brands/export', 'GET');

        $response = $action->asController($request);

        $this->assertInstanceOf(StreamedResponse::class, $response);
        $this->assertEquals(200, $response->getStatusCode());
    }
}
