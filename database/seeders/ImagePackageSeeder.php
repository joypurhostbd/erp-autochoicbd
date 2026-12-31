<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\SuperAdmin\Models\ImagePackage;
use Illuminate\Database\Seeder;

class ImagePackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Starter Pack',
                'credits' => 50,
                'price' => 250.00,
                'cost_per_image' => 5.0000,
                'badge' => null,
                'features' => [
                    '50 Image Optimization Credits',
                    'AI Background Removal (Studio White)',
                    'Aspect Ratio Preservation (1200x900)',
                    'WebP Ultra Compression (~100KB)',
                ],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Standard Pack',
                'credits' => 200,
                'price' => 800.00,
                'cost_per_image' => 4.0000,
                'badge' => 'Popular',
                'features' => [
                    '200 Image Optimization Credits',
                    'Save 20% compared to Starter',
                    'AI Background Removal (Studio White)',
                    'Aspect Ratio Preservation (1200x900)',
                    'Priority AI Processing',
                ],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Business Pack',
                'credits' => 500,
                'price' => 1500.00,
                'cost_per_image' => 3.0000,
                'badge' => 'Best Value',
                'features' => [
                    '500 Image Optimization Credits',
                    'Save 40% compared to Starter',
                    'AI Background Removal (Studio White)',
                    'Aspect Ratio Preservation (1200x900)',
                    'Bulk Processing Ready',
                ],
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Enterprise Pack',
                'credits' => 1000,
                'price' => 2500.00,
                'cost_per_image' => 2.5000,
                'badge' => 'Enterprise',
                'features' => [
                    '1,000 Image Optimization Credits',
                    'Lowest Rate (2.50 ৳ / image)',
                    'AI Background Removal (Studio White)',
                    'Full API & Bulk Import Support',
                ],
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($packages as $pkg) {
            ImagePackage::on('central')->updateOrCreate(
                ['name' => $pkg['name']],
                $pkg
            );
        }
    }
}
