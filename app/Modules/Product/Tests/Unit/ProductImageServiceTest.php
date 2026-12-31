<?php

declare(strict_types=1);

namespace App\Modules\Product\Tests\Unit;

use App\Modules\Product\Services\ProductImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageServiceTest extends TestCase
{
    protected ProductImageService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->service = new ProductImageService;
    }

    public function test_it_stores_product_image(): void
    {
        $file = UploadedFile::fake()->image('product.jpg', 600, 600);
        $path = $this->service->storeProductImage($file);

        $this->assertStringStartsWith('products/', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_it_stores_attribute_image(): void
    {
        $file = UploadedFile::fake()->image('attribute.png', 200, 200);
        $path = $this->service->storeAttributeImage($file);

        $this->assertStringStartsWith('products/attributes/', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_it_deletes_product_image(): void
    {
        $file = UploadedFile::fake()->image('product.jpg', 600, 600);
        $path = $this->service->storeProductImage($file);

        Storage::disk('public')->assertExists($path);

        $deleted = $this->service->deleteProductImage($path);
        $this->assertTrue($deleted);
        Storage::disk('public')->assertMissing($path);

        // Deleting non-existent or null returns false without error
        $this->assertFalse($this->service->deleteProductImage(null));
        $this->assertFalse($this->service->deleteProductImage('non/existent.jpg'));
    }

    public function test_it_syncs_attribute_images(): void
    {
        $oldPath = 'products/attributes/old_spec.jpg';
        Storage::disk('public')->put($oldPath, 'old content');

        $existing = ['1' => $oldPath];
        $newFile = UploadedFile::fake()->image('new_spec.png', 300, 300);

        // Upload new image for attribute 2, remove attribute 1
        $result = $this->service->syncAttributeImages(
            existingImages: $existing,
            submittedFiles: ['2' => $newFile],
            removeFlags: ['1' => true]
        );

        $this->assertArrayNotHasKey('1', $result);
        $this->assertArrayHasKey('2', $result);
        $this->assertStringStartsWith('products/attributes/', $result['2']);

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($result['2']);
    }

    public function test_it_previews_ai_image(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 400, 400);
        $preview = $this->service->previewAiImage($file, 'white');

        $this->assertTrue($preview['success']);
        $this->assertStringStartsWith('prev_', $preview['preview_token']);
        $this->assertStringStartsWith('data:image/webp;base64,', $preview['preview_url']);
        $this->assertSame('white', $preview['studio_background']);
        Storage::disk('public')->assertExists("products/temp/{$preview['preview_token']}_master.png");
    }

    public function test_it_stores_product_image_reusing_preview_token(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 400, 400);
        $preview = $this->service->previewAiImage($file, 'transparent');

        $storedPath = $this->service->storeProductImage($file, [
            'ai_preview_token' => $preview['preview_token'],
            'studio_background' => 'transparent',
        ]);

        $this->assertStringStartsWith('products/', $storedPath);
        $this->assertStringEndsWith('.webp', $storedPath);
        Storage::disk('public')->assertExists($storedPath);
        // Master temp should be cleaned up
        Storage::disk('public')->assertMissing("products/temp/{$preview['preview_token']}_master.png");
    }

    public function test_it_previews_ai_image_with_studio_black(): void
    {
        $file = UploadedFile::fake()->image('phone.jpg', 400, 400);
        $preview = $this->service->previewAiImage($file, 'black');

        $this->assertTrue($preview['success']);
        $this->assertStringStartsWith('prev_', $preview['preview_token']);
        $this->assertStringStartsWith('data:image/webp;base64,', $preview['preview_url']);
        $this->assertSame('black', $preview['studio_background']);
        Storage::disk('public')->assertExists("products/temp/{$preview['preview_token']}_master.png");
    }

    public function test_it_stores_product_image_reusing_preview_token_with_black_background(): void
    {
        $file = UploadedFile::fake()->image('watch.jpg', 400, 400);
        $preview = $this->service->previewAiImage($file, 'black');

        $storedPath = $this->service->storeProductImage($file, [
            'ai_preview_token' => $preview['preview_token'],
            'studio_background' => 'black',
        ]);

        $this->assertStringStartsWith('products/', $storedPath);
        $this->assertStringEndsWith('.webp', $storedPath);
        Storage::disk('public')->assertExists($storedPath);
        Storage::disk('public')->assertMissing("products/temp/{$preview['preview_token']}_master.png");
    }
}
