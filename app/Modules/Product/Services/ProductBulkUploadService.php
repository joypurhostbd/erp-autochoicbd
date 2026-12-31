<?php

declare(strict_types=1);

namespace App\Modules\Product\Services;

use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Dtos\BulkProductRowDto;
use App\Modules\Product\Dtos\BulkUploadResultDto;
use App\Modules\Product\Models\Brand;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Services\Concerns\HandlesCsvStreams;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use SplFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductBulkUploadService
{
    use HandlesCsvStreams;

    public function __construct(
        protected ProductRepositoryInterface $productRepository,
        protected StockService $stockService,
        protected ProductSerialService $productSerialService,
    ) {}

    /**
     * Process product bulk upload from an uploaded CSV/TXT file.
     */
    public function processUpload(UploadedFile $file): BulkUploadResultDto
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            throw new InvalidArgumentException('Uploaded file could not be read.');
        }

        $delimiter = $this->detectDelimiter($realPath);
        $fileObject = new SplFileObject($realPath, 'r');
        $fileObject->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
        $fileObject->setCsvControl($delimiter);

        $headers = [];
        $headerMap = [];
        $categoriesByName = Category::query()->where('is_active', true)->get()->keyBy(fn ($c) => strtolower(trim((string) $c->name)));
        $brandsByName = Brand::query()->get()->keyBy(fn ($b) => strtolower(trim((string) $b->name)));
        $warehousesByName = Warehouse::query()->where('is_active', true)->get()->keyBy(fn ($w) => strtolower(trim((string) $w->name)));
        $defaultWarehouse = Warehouse::query()->where('is_active', true)->first();

        $maxQtyAllowed = (float) config('app.max_quantity_per_add', 1000);
        $created = 0;
        $skipped = 0;
        $errors = [];
        $failedRows = [];
        $seenSkusInFile = [];
        $seenBarcodesInFile = [];
        $rowNumber = 0;
        $isFirstRow = true;

        foreach ($fileObject as $row) {
            if ($this->isEmptyRow($row)) {
                continue;
            }

            $rowNumber++;

            // Handle Header Row on first non-empty line
            if ($isFirstRow) {
                $isFirstRow = false;
                $headers = array_map([$this, 'normalizeHeaderCell'], $row);
                $headerMap = array_flip($headers);

                $requiredCols = ['name', 'sku'];
                foreach ($requiredCols as $col) {
                    if (! isset($headerMap[$col])) {
                        $found = implode(', ', array_slice(array_keys($headerMap), 0, 8));
                        throw new InvalidArgumentException("CSV must have a '{$col}' column. Found headers: ".($found ?: '(none)'));
                    }
                }

                continue;
            }

            $data = [];
            foreach ($headers as $idx => $col) {
                $data[$col] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            }

            $name = $data['name'] ?? '';
            $sku = $data['sku'] ?? '';

            // Row validation
            if ($name === '' || $sku === '') {
                $errMsg = "Row {$rowNumber}: 'name' and 'sku' are required.";
                $errors[] = $errMsg;
                $failedRows[] = ['row' => $rowNumber, 'sku' => $sku, 'error' => $errMsg];
                $skipped++;

                continue;
            }

            // Duplicate in current upload
            $skuLower = strtolower($sku);
            if (isset($seenSkusInFile[$skuLower])) {
                $errMsg = "Row {$rowNumber} (SKU: {$sku}): Duplicate SKU found in this upload file.";
                $errors[] = $errMsg;
                $failedRows[] = ['row' => $rowNumber, 'sku' => $sku, 'error' => $errMsg];
                $skipped++;

                continue;
            }
            $seenSkusInFile[$skuLower] = true;

            // Duplicate in database
            if (Product::where('sku', $sku)->exists()) {
                $errMsg = "Row {$rowNumber} (SKU: {$sku}): SKU already exists in database.";
                $errors[] = $errMsg;
                $failedRows[] = ['row' => $rowNumber, 'sku' => $sku, 'error' => $errMsg];
                $skipped++;

                continue;
            }

            $barcode = ! empty($data['barcode']) ? $data['barcode'] : null;
            if ($barcode !== null) {
                $barcodeLower = strtolower($barcode);
                if (isset($seenBarcodesInFile[$barcodeLower])) {
                    $errMsg = "Row {$rowNumber} (SKU: {$sku}): Duplicate Barcode '{$barcode}' in this file.";
                    $errors[] = $errMsg;
                    $failedRows[] = ['row' => $rowNumber, 'sku' => $sku, 'error' => $errMsg];
                    $skipped++;

                    continue;
                }
                $seenBarcodesInFile[$barcodeLower] = true;

                if (Product::where('barcode', $barcode)->exists()) {
                    $errMsg = "Row {$rowNumber} (SKU: {$sku}): Barcode '{$barcode}' already exists in database.";
                    $errors[] = $errMsg;
                    $failedRows[] = ['row' => $rowNumber, 'sku' => $sku, 'error' => $errMsg];
                    $skipped++;

                    continue;
                }
            }

            $categoryId = null;
            $catName = $data['category_name'] ?? ($data['category'] ?? '');
            if ($catName !== '') {
                $category = $categoriesByName->get(strtolower($catName));
                $categoryId = $category?->id;
            }

            $brandId = null;
            $brandName = $data['brand_name'] ?? ($data['brand'] ?? '');
            if ($brandName !== '') {
                $brand = $brandsByName->get(strtolower($brandName));
                $brandId = $brand?->id;
            }

            $warehouse = $defaultWarehouse;
            $whName = $data['warehouse_name'] ?? ($data['warehouse'] ?? '');
            if ($whName !== '') {
                $wh = $warehousesByName->get(strtolower($whName));
                if ($wh) {
                    $warehouse = $wh;
                }
            }

            $costPrice = isset($data['cost_price']) && $data['cost_price'] !== '' ? (float) $data['cost_price'] : 0.0;
            $sellingPrice = isset($data['selling_price']) && $data['selling_price'] !== '' ? (float) $data['selling_price'] : 0.0;
            $unit = ! empty($data['unit']) ? $data['unit'] : 'pcs';
            $stockQuantity = isset($data['stock_quantity']) && $data['stock_quantity'] !== '' ? (float) $data['stock_quantity'] : 0.0;
            $minStockLevel = isset($data['min_stock_level']) && $data['min_stock_level'] !== '' ? (float) $data['min_stock_level'] : 0.0;

            if ($stockQuantity > $maxQtyAllowed) {
                $errMsg = "Row {$rowNumber} (SKU: {$sku}): Stock quantity ({$stockQuantity}) exceeds maximum allowed per row ({$maxQtyAllowed}).";
                $errors[] = $errMsg;
                $failedRows[] = ['row' => $rowNumber, 'sku' => $sku, 'error' => $errMsg];
                $skipped++;

                continue;
            }

            $isActive = $this->parseBoolean($data['is_active'] ?? '1');
            $trackSerial = $this->parseBoolean($data['track_serial'] ?? '0');
            $warranty = ! empty($data['warranty']) ? trim((string) $data['warranty']) : null;
            $description = ! empty($data['description']) ? (string) $data['description'] : null;

            $rowDto = new BulkProductRowDto(
                rowNumber: $rowNumber,
                name: $name,
                sku: $sku,
                barcode: $barcode,
                categoryId: $categoryId,
                brandId: $brandId,
                costPrice: $costPrice,
                sellingPrice: $sellingPrice,
                unit: $unit,
                stockQuantity: $stockQuantity,
                minStockLevel: $minStockLevel,
                warehouseId: $warehouse?->id,
                description: $description,
                warranty: $warranty,
                isActive: $isActive,
                trackInventory: true,
                trackSerial: $trackSerial,
            );

            try {
                $this->createProductFromRow($rowDto, $warehouse);
                $created++;
            } catch (\Throwable $e) {
                Log::error("Bulk product upload row {$rowNumber} failed: ".$e->getMessage(), ['exception' => $e]);
                $errMsg = "Row {$rowNumber} (SKU: {$sku}): ".$e->getMessage();
                $errors[] = $errMsg;
                $failedRows[] = ['row' => $rowNumber, 'sku' => $sku, 'error' => $errMsg];
                $skipped++;
            }
        }

        if ($isFirstRow) {
            throw new InvalidArgumentException('The CSV file is empty or missing headers.');
        }

        return new BulkUploadResultDto(
            totalRows: max(0, $rowNumber - 1),
            createdCount: $created,
            skippedCount: $skipped,
            errors: $errors,
            failedRows: $failedRows,
        );
    }

    /**
     * Create single product row and its corresponding stock transactions atomically.
     */
    protected function createProductFromRow(BulkProductRowDto $dto, ?Warehouse $warehouse): Product
    {
        return DB::transaction(function () use ($dto, $warehouse) {
            $productData = [
                'tenant_id' => tenant('id'),
                'category_id' => $dto->categoryId,
                'name' => $dto->name,
                'sku' => $dto->sku,
                'barcode' => $dto->barcode,
                'description' => $dto->description,
                'warranty' => $dto->warranty,
                'cost_price' => $dto->costPrice,
                'selling_price' => $dto->sellingPrice,
                'unit' => $dto->unit,
                'stock_quantity' => 0,
                'min_stock_level' => $dto->minStockLevel,
                'is_active' => $dto->isActive,
                'track_inventory' => $dto->trackInventory,
                'manage_stock' => true,
                'inventory_method' => 'fifo',
                'product_type' => Product::TYPE_SIMPLE,
                'is_variable' => false,
                'is_composite' => false,
                'is_service' => false,
            ];

            if ($dto->brandId) {
                $productData['brand_id'] = $dto->brandId;
            }

            /** @var Product $product */
            $product = $this->productRepository->create($productData);

            // If initial stock is specified, record stock ledger and increment stock
            if ($warehouse && $dto->trackInventory && $dto->stockQuantity > 0) {
                $unitCost = (float) $dto->costPrice;
                $createdBy = auth()->id() ? (string) auth()->id() : null;

                $this->stockService->recordTransaction(
                    $product,
                    $warehouse,
                    StockLedger::TYPE_IN,
                    (float) $dto->stockQuantity,
                    $unitCost,
                    null,
                    null,
                    'Initial stock - Bulk upload',
                    $createdBy
                );

                // Generate serial/IMEI only if trackSerial is explicitly requested
                if ($dto->trackSerial) {
                    $qty = (int) round($dto->stockQuantity);
                    $usedSerials = [];
                    for ($u = 0; $u < $qty; $u++) {
                        $sn = $this->productSerialService->generateUniqueSerial($product->id, $usedSerials);
                        $usedSerials[] = $sn;
                        ProductSerial::query()->create([
                            'tenant_id' => tenant('id'),
                            'product_id' => $product->id,
                            'serial_number' => $sn,
                            'status' => ProductSerial::STATUS_AVAILABLE,
                            'warehouse_id' => $warehouse->id,
                        ]);
                    }
                }
            }

            return $product;
        });
    }

    /**
     * Generate standard CSV template stream download.
     */
    public function generateTemplateStream(): StreamedResponse
    {
        $headers = [
            'name',
            'sku',
            'barcode',
            'category_name',
            'brand_name',
            'description',
            'warranty',
            'cost_price',
            'selling_price',
            'unit',
            'stock_quantity',
            'min_stock_level',
            'is_active',
            'track_serial',
            'warehouse_name',
        ];

        $example1 = [
            'Sample Product A',
            'SKU-001',
            '8901234567890',
            'General',
            '',
            'High quality product',
            '1 Year',
            '50.00',
            '75.00',
            'pcs',
            '100',
            '10',
            '1',
            '0',
            '',
        ];

        $example2 = [
            'Smartphone Model X',
            'SKU-002',
            '',
            'Electronics',
            '',
            '128GB Storage, 8GB RAM',
            '2 Years',
            '350.00',
            '450.00',
            'pcs',
            '5',
            '2',
            '1',
            '1',
            '',
        ];

        $callback = function () use ($headers, $example1, $example2) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM for Excel compatibility
            fputcsv($out, $headers);
            fputcsv($out, $example1);
            fputcsv($out, $example2);
            fclose($out);
        };

        return response()->streamDownload($callback, 'products_bulk_upload_template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="products_bulk_upload_template.csv"',
        ]);
    }
}
