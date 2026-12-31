<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Services\ProductImageService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PreviewProductAiImageAction extends Action
{
    public function __construct(
        protected ProductImageService $productImageService,
    ) {}

    /**
     * Single-action controller invocation with defensive exception handling.
     */
    public function asController(Request $request): JsonResponse
    {
        try {
            $file = $request->file('image');
            if (! $file instanceof UploadedFile) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please select a valid image file (PNG, JPG, WebP) to remove background.',
                ], 422);
            }

            $studioBg = (string) $request->input('studio_background', 'white');
            $result = $this->run($file, $studioBg);

            return response()->json($result);
        } catch (HttpException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('PreviewProductAiImageAction failed: '.$e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Failed to process AI background removal. Please check connection.',
            ], 422);
        }
    }

    /**
     * Execute AI background removal preview pipeline.
     *
     * @return array{
     *     success: bool,
     *     preview_token: string,
     *     preview_url: string,
     *     master_url: string,
     *     studio_background: string,
     *     remaining_credits: int
     * }
     */
    public function run(?UploadedFile $image = null, string $studio_background = 'white'): array
    {
        $file = $image ?? request()->file('image');

        if (! $file instanceof UploadedFile) {
            throw new \InvalidArgumentException('No valid image file uploaded for AI preview.');
        }

        return $this->productImageService->previewAiImage(
            file: $file,
            studioBg: $studio_background
        );
    }

    /**
     * Validation rules for the incoming preview request.
     */
    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:10240'],
            'studio_background' => ['nullable', 'string', 'in:white,transparent,black'],
        ];
    }

    /**
     * Standardized JSON response for client AJAX caller.
     */
    public function jsonResponse($data = null, $status = 200): JsonResponse
    {
        return response()->json($data, $status);
    }
}
