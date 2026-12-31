<?php

declare(strict_types=1);

namespace App\Modules\Product\Tests\Feature;

use App\Modules\Product\Actions\PreviewProductAiImageAction;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PreviewProductAiImageActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_it_executes_preview_action_directly(): void
    {
        $file = UploadedFile::fake()->image('camera.png', 500, 500);
        $action = app(PreviewProductAiImageAction::class);

        $result = $action->run($file, 'white');

        $this->assertTrue($result['success']);
        $this->assertStringStartsWith('prev_', $result['preview_token']);
        $this->assertStringStartsWith('data:image/webp;base64,', $result['preview_url']);
        $this->assertSame('white', $result['studio_background']);
    }

    public function test_it_executes_preview_with_studio_black(): void
    {
        $file = UploadedFile::fake()->image('camera.png', 500, 500);
        $action = app(PreviewProductAiImageAction::class);

        $result = $action->run($file, 'black');

        $this->assertTrue($result['success']);
        $this->assertStringStartsWith('prev_', $result['preview_token']);
        $this->assertStringStartsWith('data:image/webp;base64,', $result['preview_url']);
        $this->assertSame('black', $result['studio_background']);
    }

    public function test_it_validates_required_image(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $action = app(PreviewProductAiImageAction::class);
        $action->run(null, 'white');
    }

    public function test_as_controller_returns_422_when_image_missing(): void
    {
        $action = app(PreviewProductAiImageAction::class);
        $request = Request::create('/products/preview-ai-image', 'POST');

        $response = $action->asController($request);

        $this->assertSame(422, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertFalse($data['success']);
        $this->assertStringContainsString('valid image file', $data['message']);
    }

    public function test_as_controller_returns_success_json_with_valid_image(): void
    {
        $action = app(PreviewProductAiImageAction::class);
        $file = UploadedFile::fake()->image('shoe.png', 400, 400);
        $request = Request::create(
            '/products/preview-ai-image',
            'POST',
            ['studio_background' => 'transparent'],
            [],
            ['image' => $file]
        );

        $response = $action->asController($request);

        $this->assertSame(200, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertNotEmpty($data['preview_token']);
    }
}
