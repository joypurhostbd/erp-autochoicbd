<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Models\Customer;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\Product;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Sales\Models\ReceiptTemplate;
use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\ManagerPinService;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Support\TenantDomain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class DuplicateStoreController extends Controller
{
    /**
     * Clone a tenant/store to create a new one with the same configuration and data.
     */
    public function duplicate(Request $request)
    {
        if ($request->filled('duplicate_domain')) {
            $request->merge([
                'duplicate_domain' => TenantDomain::normalizeForStorage((string) $request->input('duplicate_domain')),
            ]);
        }

        $validator = Validator::make($request->all(), [
            'source_tenant_id' => 'required|string|exists:tenants,id',
            'duplicate_store_id' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9_-]+$/',
                'unique:tenants,id',
            ],
            'duplicate_domain' => [
                'required',
                'string',
                'max:255',
                'unique:domains,domain',
            ],
            'duplicate_admin_name' => 'required|string|max:255',
            'duplicate_admin_email' => 'required|email|max:255',
            'duplicate_admin_password' => 'required|string|min:8|confirmed',
        ], [
            'duplicate_store_id.unique' => 'A store with this ID already exists.',
            'duplicate_store_id.regex' => 'Store ID must contain only lowercase letters, numbers, underscore, or hyphen.',
            'duplicate_domain.unique' => 'This domain is already in use.',
        ], [
            'source_tenant_id' => 'source store',
            'duplicate_store_id' => 'new store ID',
            'duplicate_domain' => 'new domain',
            'duplicate_admin_name' => 'admin name',
            'duplicate_admin_email' => 'admin email',
            'duplicate_admin_password' => 'admin password',
        ]);

        if ($validator->fails()) {
            $sourceTenant = Tenant::find($request->input('source_tenant_id'));

            return redirect()->route('super-admin.tenants')
                ->withInput()
                ->with('duplicate_source_domain', $sourceTenant ? ($sourceTenant->domains->first()->domain ?? $sourceTenant->id) : null)
                ->withErrors($validator->errors());
        }

        $validated = $validator->validated();
        $sourceTenant = Tenant::findOrFail($validated['source_tenant_id']);

        $adminData = [
            'admin_name' => $validated['duplicate_admin_name'],
            'admin_email' => $validated['duplicate_admin_email'],
            'admin_password' => Hash::make($validated['duplicate_admin_password']),
        ];

        try {
            $dbPrefix = config('tenancy.database.prefix');
            $dbName = $dbPrefix.$validated['duplicate_store_id'];

            // PostgreSQL: drop existing database if present
            try {
                $centralConnection = DB::connection('central');
                $pdo = $centralConnection->getPdo();
                $centralConnection->statement("SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = '{$dbName}' AND pid <> pg_backend_pid()");
                $stmt = $pdo->query("SELECT 1 FROM pg_database WHERE datname = '{$dbName}'");
                if ($stmt && $stmt->rowCount() > 0) {
                    $centralConnection->statement("DROP DATABASE IF EXISTS \"{$dbName}\"");
                }
            } catch (\Exception $e) {
                // Ignore; continue
            }

            // Inherit plan and limits from source tenant
            $tenantData = [
                'id' => $validated['duplicate_store_id'],
                'data' => $adminData,
                'is_active' => true,
                'is_suspended' => false,
            ];
            if ($sourceTenant->plan) {
                $tenantData['plan'] = $sourceTenant->plan;
                $tenantData['resource_limits'] = $sourceTenant->resource_limits ?? Tenant::getDefaultLimitsForPlan($sourceTenant->plan);
            }

            $newTenant = Tenant::create($tenantData);
            $newTenant->domains()->create(['domain' => $validated['duplicate_domain']]);

            // Collect data from source tenant
            $settingsData = [];
            $categoriesData = [];
            $warehousesData = [];
            $customersData = [];
            $suppliersData = [];
            $productsData = collect();
            $receiptTemplatesData = [];
            $imageFiles = [];

            $sourceTenant->run(function () use (&$settingsData, &$categoriesData, &$warehousesData, &$customersData, &$suppliersData, &$productsData, &$receiptTemplatesData, &$imageFiles) {
                $settingsData = Setting::all()->map(fn ($s) => $s->toArray())->toArray();
                $categoriesData = Category::withTrashed()->get()->map(fn ($c) => $c->toArray())->toArray();
                $warehousesData = Warehouse::withTrashed()->get()->map(fn ($w) => $w->toArray())->toArray();
                $customersData = Customer::withTrashed()->get()->map(fn ($c) => $c->toArray())->toArray();
                $suppliersData = Supplier::withTrashed()->get()->map(fn ($s) => $s->toArray())->toArray();
                $productsData = Product::withTrashed()->with('category')->get();
                $receiptTemplatesData = ReceiptTemplate::all()->map(fn ($r) => $r->toArray())->toArray();

                foreach ($productsData as $product) {
                    if ($product->image && Storage::disk('public')->exists($product->image)) {
                        $imageFiles[$product->image] = Storage::disk('public')->get($product->image);
                    }
                }
                $storeLogoPath = Setting::getValue('store_logo_path', '');
                if ($storeLogoPath && Storage::disk('public')->exists($storeLogoPath)) {
                    $imageFiles[$storeLogoPath] = Storage::disk('public')->get($storeLogoPath);
                }
                $storeWatermarkPath = Setting::getValue('store_watermark_path', '');
                if ($storeWatermarkPath && Storage::disk('public')->exists($storeWatermarkPath)) {
                    $imageFiles[$storeWatermarkPath] = Storage::disk('public')->get($storeWatermarkPath);
                }
                foreach ($warehousesData as $w) {
                    $logo = $w['logo'] ?? null;
                    if ($logo && Storage::disk('public')->exists($logo) && ! isset($imageFiles[$logo])) {
                        $imageFiles[$logo] = Storage::disk('public')->get($logo);
                    }
                }
            });

            $newTenant->run(function () use ($adminData, $newTenant, $settingsData, $categoriesData, $warehousesData, $customersData, $suppliersData, $productsData, $receiptTemplatesData, $imageFiles) {
                try {
                    Artisan::call('db:seed', [
                        '--class' => 'Database\\Seeders\\PermissionSeeder',
                        '--force' => true,
                    ]);
                } catch (\Exception $e) {
                    \Log::warning('DuplicateStore: PermissionSeeder failed', ['error' => $e->getMessage()]);
                }

                $user = User::create([
                    'tenant_id' => $newTenant->id,
                    'name' => $adminData['admin_name'],
                    'email' => $adminData['admin_email'],
                    'password' => Hash::make($adminData['admin_password']),
                    'email_verified_at' => now(),
                    'is_super_admin' => false,
                ]);
                $adminRole = Role::where('slug', 'admin')->where('is_active', true)->first();
                if ($adminRole) {
                    $user->assignRole($adminRole->id);
                }

                foreach ($settingsData as $row) {
                    unset($row['id']);
                    $row['tenant_id'] = $newTenant->id;
                    $row['created_at'] = $row['created_at'] ?? now();
                    $row['updated_at'] = $row['updated_at'] ?? now();
                    DB::table('settings')->insert($row);
                }

                try {
                    $pinService = app(ManagerPinService::class);
                    if (! Setting::getValue('manager_pin')) {
                        $pinService->setPin('1234');
                    }
                } catch (\Exception $e) {
                }

                $categoryIdMap = [];
                foreach ($categoriesData as $row) {
                    $oldId = $row['id'];
                    unset($row['id']);
                    $row['tenant_id'] = $newTenant->id;
                    $row['parent_id'] = null;
                    $row['created_at'] = $row['created_at'] ?? now();
                    $row['updated_at'] = $row['updated_at'] ?? now();
                    $row['deleted_at'] = $row['deleted_at'] ?? null;
                    $newId = DB::table('categories')->insertGetId($row);
                    $categoryIdMap[$oldId] = $newId;
                }
                foreach ($categoriesData as $row) {
                    if (! empty($row['parent_id']) && isset($categoryIdMap[$row['parent_id']], $categoryIdMap[$row['id']])) {
                        DB::table('categories')->where('id', $categoryIdMap[$row['id']])
                            ->update(['parent_id' => $categoryIdMap[$row['parent_id']]]);
                    }
                }

                $warehouseIdMap = [];
                foreach ($warehousesData as $row) {
                    $oldId = $row['id'];
                    $logoPath = $row['logo'] ?? null;
                    unset($row['id']);
                    $row['tenant_id'] = $newTenant->id;
                    $row['created_at'] = now();
                    $row['updated_at'] = now();
                    $newId = DB::table('warehouses')->insertGetId($row);
                    $warehouseIdMap[$oldId] = $newId;
                    if ($logoPath && isset($imageFiles[$logoPath])) {
                        Storage::disk('public')->put($logoPath, $imageFiles[$logoPath]);
                    }
                }

                foreach ($customersData as $row) {
                    unset($row['id']);
                    $row['tenant_id'] = $newTenant->id;
                    $row['created_at'] = $row['created_at'] ?? now();
                    $row['updated_at'] = $row['updated_at'] ?? now();
                    $row['deleted_at'] = $row['deleted_at'] ?? null;
                    DB::table('customers')->insert($row);
                }

                foreach ($suppliersData as $row) {
                    unset($row['id']);
                    $row['tenant_id'] = $newTenant->id;
                    $row['created_at'] = $row['created_at'] ?? now();
                    $row['updated_at'] = $row['updated_at'] ?? now();
                    $row['deleted_at'] = $row['deleted_at'] ?? null;
                    DB::table('suppliers')->insert($row);
                }

                foreach ($receiptTemplatesData as $row) {
                    unset($row['id']);
                    $row['tenant_id'] = $newTenant->id;
                    $row['created_at'] = $row['created_at'] ?? now();
                    $row['updated_at'] = $row['updated_at'] ?? now();
                    $row['deleted_at'] = $row['deleted_at'] ?? null;
                    DB::table('receipt_templates')->insert($row);
                }

                $productFillable = array_merge((new Product)->getFillable(), ['created_at', 'updated_at', 'deleted_at']);
                foreach ($productsData as $product) {
                    $attrs = $product->getAttributes();
                    $row = array_intersect_key($attrs, array_flip($productFillable));
                    $oldCategoryId = $row['category_id'] ?? null;
                    $oldWarehouseId = $row['warehouse_id'] ?? null;
                    unset($row['id']);
                    $row['tenant_id'] = $newTenant->id;
                    $row['category_id'] = $oldCategoryId && isset($categoryIdMap[$oldCategoryId]) ? $categoryIdMap[$oldCategoryId] : null;
                    $row['warehouse_id'] = $oldWarehouseId && isset($warehouseIdMap[$oldWarehouseId]) ? $warehouseIdMap[$oldWarehouseId] : null;
                    $row['created_at'] = $row['created_at'] ?? now();
                    $row['updated_at'] = $row['updated_at'] ?? now();
                    $imagePath = $row['image'] ?? null;
                    if ($imagePath && isset($imageFiles[$imagePath])) {
                        Storage::disk('public')->put($imagePath, $imageFiles[$imagePath]);
                    }
                    DB::table('products')->insert($row);
                }

                $storeLogoPath = null;
                $storeWatermarkPath = null;
                foreach ($settingsData as $s) {
                    if (($s['key'] ?? '') === 'store_logo_path' && ! empty($s['value'])) {
                        $storeLogoPath = $s['value'];
                    }
                    if (($s['key'] ?? '') === 'store_watermark_path' && ! empty($s['value'])) {
                        $storeWatermarkPath = $s['value'];
                    }
                }
                if ($storeLogoPath && isset($imageFiles[$storeLogoPath])) {
                    Storage::disk('public')->put($storeLogoPath, $imageFiles[$storeLogoPath]);
                }
                if ($storeWatermarkPath && isset($imageFiles[$storeWatermarkPath])) {
                    Storage::disk('public')->put($storeWatermarkPath, $imageFiles[$storeWatermarkPath]);
                }
            });

            return redirect()->route('super-admin.tenants')
                ->with('success', "Store duplicated successfully. New store: {$validated['duplicate_domain']}. Admin: {$validated['duplicate_admin_email']}");
        } catch (\Exception $e) {
            \Log::error('Duplicate store failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            if (isset($newTenant)) {
                try {
                    $newTenant->domains()->delete();
                    $newTenant->delete();
                } catch (\Exception $cleanup) {
                }
            }

            return redirect()->route('super-admin.tenants')
                ->withInput()
                ->with('duplicate_source_domain', $sourceTenant->domains->first()->domain ?? $sourceTenant->id)
                ->withErrors(['error' => 'Failed to duplicate store: '.$e->getMessage()]);
        }
    }
}
