<?php

declare(strict_types=1);

namespace App\Modules\Product\Services;

use App\Modules\Integrations\Services\AiImageBackgroundRemovalService;
use App\Ship\Contracts\ImageOptimizerInterface;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use App\Ship\Storage\Contracts\TenantStorageInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ProductImageService
{
    public const FREE_TIER_SIZE_LIMIT_BYTES = 153600; // 150 KB (150 * 1024)

    public const SUPPORTED_STUDIO_BACKGROUNDS = ['white', 'transparent', 'black'];

    protected ?TenantStorageInterface $tenantStorage;

    protected ImageOptimizerInterface $optimizer;

    protected ?AiImageBackgroundRemovalService $aiService;

    public function __construct(
        ?TenantStorageInterface $tenantStorage = null,
        ?ImageOptimizerInterface $optimizer = null,
        ?AiImageBackgroundRemovalService $aiService = null
    ) {
        $this->tenantStorage = $tenantStorage ?? (app()->bound(TenantStorageInterface::class) ? app(TenantStorageInterface::class) : null);
        $this->optimizer = $optimizer ?? app(ImageOptimizerService::class);
        $this->aiService = $aiService ?? app(AiImageBackgroundRemovalService::class);
    }

    /**
     * Store an uploaded product main image with optional AI & aspect ratio optimization.
     *
     * @param  array<string, mixed>  $options
     */
    public function storeProductImage(UploadedFile $file, array $options = []): string
    {
        // Check for an idempotent pre-computed AI preview token to avoid duplicate processing and duplicate billing
        $previewToken = isset($options['ai_preview_token']) ? (string) $options['ai_preview_token'] : null;
        if ($previewToken && preg_match('/^prev_[a-f0-9]{32}$/', $previewToken)) {
            $masterPath = "products/temp/{$previewToken}_master.png";
            $masterExists = $this->tenantStorage
                ? $this->tenantStorage->exists($masterPath)
                : Storage::disk('public')->exists($masterPath);

            if ($masterExists) {
                $masterBytes = (string) ($this->tenantStorage
                    ? $this->tenantStorage->get($masterPath)
                    : Storage::disk('public')->get($masterPath));

                $studioBg = (string) ($options['studio_background'] ?? 'white');

                $renderedBytes = $this->applyStudioBackground($masterBytes, $studioBg);

                $optimizedWebp = $this->optimizer->optimize(
                    imageBinaryRaw: $renderedBytes,
                    maxDimension: 1200,
                    quality: 80
                );

                // Clean up temporary preview master and rendered assets
                if ($this->tenantStorage) {
                    $this->tenantStorage->delete($masterPath);
                    $this->tenantStorage->delete("products/temp/{$previewToken}_rendered.webp");
                } else {
                    Storage::disk('public')->delete($masterPath);
                    Storage::disk('public')->delete("products/temp/{$previewToken}_rendered.webp");
                }

                // Return final stored binary without second wallet deduction
                return $this->storeBinary($optimizedWebp, 'products', 'webp');
            }
        }

        $fileSize = $file->getSize() ?: 0;
        $wantsAi = filter_var($options['use_ai_studio'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $wantsOptimize = filter_var($options['optimize_with_credit'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $studioBg = (string) ($options['studio_background'] ?? 'white');

        // Case 1: Free Tier (<= 150 KB and NO AI requested)
        if ($fileSize <= self::FREE_TIER_SIZE_LIMIT_BYTES && ! $wantsAi) {
            return $this->storeFile($file, 'products');
        }

        // Case 2: Gated Tier (> 150 KB OR AI requested)
        $realPath = $file->getRealPath();
        $rawBytes = ($realPath && file_exists($realPath)) ? (file_get_contents($realPath) ?: '') : '';

        if (empty($rawBytes)) {
            return $this->storeFile($file, 'products');
        }

        // Deduct 1 credit or perform AI background removal if tenant context exists
        $tenantId = function_exists('tenant') && tenant() ? (string) tenant('id') : null;
        $centralClient = app(CentralPlatformClientInterface::class);

        if ($wantsAi) {
            if ($tenantId) {
                $aiResult = $centralClient->removeImageBackground($rawBytes, 'png', $tenantId);
                if (($aiResult['success'] ?? false) && ! empty($aiResult['cutout_binary'])) {
                    $rawBytes = $this->applyStudioBackground((string) $aiResult['cutout_binary'], $studioBg);
                } else {
                    Log::warning('ProductImageService: AI background removal failed: '.($aiResult['message'] ?? 'Unknown error'));
                }
            } elseif ($this->aiService) {
                try {
                    $cutoutBytes = $this->aiService->removeBackground($rawBytes, 'png');
                    $rawBytes = $this->applyStudioBackground($cutoutBytes, $studioBg);
                } catch (\Throwable $e) {
                    Log::warning('ProductImageService: AI background removal failed: '.$e->getMessage());
                }
            }
        } elseif ($tenantId && ($wantsOptimize || $fileSize > self::FREE_TIER_SIZE_LIMIT_BYTES)) {
            $deducted = $centralClient->deductImageCredit(
                credits: 1,
                description: 'Image Optimization (Aspect Ratio + WebP)',
                referenceId: $file->getClientOriginalName(),
                tenantId: $tenantId
            );

            if (! $deducted) {
                Log::warning("ProductImageService: Tenant {$tenantId} had insufficient credits, proceeding with standard compression.");
            }
        }

        try {
            // Always optimize to aspect-ratio preserved max 1200px and ~100KB WebP
            $optimizedWebp = $this->optimizer->optimize(
                imageBinaryRaw: $rawBytes,
                maxDimension: 1200,
                quality: 80
            );

            return $this->storeBinary($optimizedWebp, 'products', 'webp');
        } catch (\Throwable $e) {
            Log::error('ProductImageService optimization pipeline error: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            // Fallback to standard raw file store if pipeline fails
            return $this->storeFile($file, 'products');
        }
    }

    /**
     * Preview an image with AI background removal and return base64 data URL + preview token.
     * Deducts exactly 1 credit from the tenant's central image wallet upon successful cutout.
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
    public function previewAiImage(UploadedFile $file, string $studioBg = 'white'): array
    {
        $realPath = $file->getRealPath();
        $rawBytes = ($realPath && file_exists($realPath)) ? (file_get_contents($realPath) ?: '') : '';
        if (empty($rawBytes)) {
            throw new \RuntimeException('Failed to read image file content.');
        }

        $tenantId = function_exists('tenant') && tenant() ? (string) tenant('id') : null;
        $centralClient = app(CentralPlatformClientInterface::class);

        $remainingCredits = 999;
        if ($tenantId) {
            $result = $centralClient->removeImageBackground($rawBytes, 'png', $tenantId);
            if (($result['success'] ?? false) && ! empty($result['cutout_binary'])) {
                $masterCutoutBytes = (string) $result['cutout_binary'];
                $remainingCredits = (int) ($result['remaining_credits'] ?? 0);
            } else {
                $localCutout = null;
                if ($this->aiService && config('services.ai_image.enabled', false)) {
                    try {
                        $localCutout = $this->aiService->removeBackground($rawBytes, 'png');
                    } catch (\Throwable $localEx) {
                        Log::warning('ProductImageService: Local AI fallback failed: '.$localEx->getMessage());
                    }
                }

                if (! empty($localCutout)) {
                    $masterCutoutBytes = $localCutout;
                    $remainingCredits = (int) ($result['remaining_credits'] ?? 0);
                } else {
                    $errorMsg = (string) ($result['message'] ?? 'Failed to remove image background via AI Studio.');
                    throw new HttpException(422, $errorMsg);
                }
            }
        } else {
            if (! $this->aiService) {
                throw new HttpException(422, 'AI Background Removal service is not available.');
            }

            try {
                $masterCutoutBytes = $this->aiService->removeBackground($rawBytes, 'png');
            } catch (\Throwable $e) {
                throw new HttpException(422, 'AI background removal failed: '.$e->getMessage());
            }
        }

        // 2. Generate secure idempotent preview token
        $previewToken = 'prev_'.bin2hex(random_bytes(16));

        // 3. Cache the transparent master cutout in temporary storage
        $masterPath = "products/temp/{$previewToken}_master.png";
        if ($this->tenantStorage) {
            $this->tenantStorage->put($masterPath, $masterCutoutBytes);
        } else {
            Storage::disk('public')->put($masterPath, $masterCutoutBytes);
        }

        // 4. Render target background
        $renderedBytes = $this->applyStudioBackground($masterCutoutBytes, $studioBg);

        // 5. Optimize to high-speed WebP
        $optimizedWebp = $this->optimizer->optimize(
            imageBinaryRaw: $renderedBytes,
            maxDimension: 1200,
            quality: 80
        );

        $renderedPath = "products/temp/{$previewToken}_rendered.webp";
        if ($this->tenantStorage) {
            $this->tenantStorage->put($renderedPath, $optimizedWebp);
        } else {
            Storage::disk('public')->put($renderedPath, $optimizedWebp);
        }

        return [
            'success' => true,
            'preview_token' => $previewToken,
            'preview_url' => 'data:image/webp;base64,'.base64_encode($optimizedWebp),
            'master_url' => 'data:image/png;base64,'.base64_encode($masterCutoutBytes),
            'studio_background' => $studioBg,
            'remaining_credits' => $remainingCredits,
        ];
    }

    /**
     * Composite transparent image bytes onto the chosen studio background canvas.
     */
    protected function applyStudioBackground(string $imageBytes, string $studioBg): string
    {
        return match (strtolower(trim($studioBg))) {
            'black' => method_exists($this->optimizer, 'applyStudioBlackBackground')
                ? $this->optimizer->applyStudioBlackBackground($imageBytes)
                : $imageBytes,
            'white' => $this->optimizer->applyStudioWhiteBackground($imageBytes),
            default => $imageBytes, // 'transparent' or unrecognized preserves alpha channel
        };
    }

    /**
     * Store an uploaded product specification attribute image.
     */
    public function storeAttributeImage(UploadedFile $file): string
    {
        return $this->storeFile($file, 'products/attributes');
    }

    /**
     * Delete a product image from storage if it exists.
     */
    public function deleteProductImage(?string $path): bool
    {
        return $this->deleteFile($path);
    }

    /**
     * Delete an attribute image from storage if it exists.
     */
    public function deleteAttributeImage(?string $path): bool
    {
        return $this->deleteFile($path);
    }

    /**
     * Store raw binary data directly into tenant or public storage.
     */
    public function storeBinary(string $binaryData, string $directory, string $extension = 'webp'): string
    {
        $filename = Str::random(40).'.'.ltrim($extension, '.');
        $relativePath = trim($directory, '/').'/'.$filename;

        if ($this->tenantStorage) {
            $this->tenantStorage->put($relativePath, $binaryData);

            return $relativePath;
        }

        Storage::disk('public')->put($relativePath, $binaryData);

        return $relativePath;
    }

    /**
     * Internal file storing logic ensuring unique names and proper storage adapters.
     */
    protected function storeFile(UploadedFile $file, string $directory): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png');
        $filename = Str::random(40).'.'.$extension;
        $relativePath = trim($directory, '/').'/'.$filename;

        if ($this->tenantStorage) {
            $realPath = $file->getRealPath();
            if ($realPath && file_exists($realPath)) {
                $stream = fopen($realPath, 'r');
                if ($stream) {
                    try {
                        $this->tenantStorage->writeStream($relativePath, $stream);

                        return $relativePath;
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                }
            }
        }

        // Fallback to standard public disk
        return $file->storeAs($directory, $filename, 'public');
    }

    /**
     * Internal secure file deletion logic.
     */
    protected function deleteFile(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        $clean = ltrim(str_replace(['\\', '..'], ['/', ''], $path), '/');

        try {
            if ($this->tenantStorage && $this->tenantStorage->exists($clean)) {
                return $this->tenantStorage->delete($clean);
            }

            if (Storage::disk('public')->exists($clean)) {
                return Storage::disk('public')->delete($clean);
            }
        } catch (\Throwable $e) {
            Log::warning("ProductImageService: failed to delete file '{$clean}': ".$e->getMessage());
        }

        return false;
    }

    /**
     * Synchronize dynamic specification attribute images.
     */
    public function syncAttributeImages(
        array $existingImages,
        array $submittedFiles = [],
        array $removeFlags = []
    ): array {
        $result = $existingImages;

        // 1. Process removals
        foreach ($removeFlags as $attrId => $shouldRemove) {
            $key = (string) $attrId;
            if ($shouldRemove && isset($result[$key])) {
                $this->deleteAttributeImage((string) $result[$key]);
                unset($result[$key]);
            }
        }

        // 2. Process new uploads
        foreach ($submittedFiles as $attrId => $file) {
            $key = (string) $attrId;
            if ($file instanceof UploadedFile && $file->isValid()) {
                if (isset($result[$key])) {
                    $this->deleteAttributeImage((string) $result[$key]);
                }
                $result[$key] = $this->storeAttributeImage($file);
            }
        }

        return $result;
    }
}
