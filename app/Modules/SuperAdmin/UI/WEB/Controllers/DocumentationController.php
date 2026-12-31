<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Services\TenantDocumentationRegistry;

class DocumentationController extends Controller
{
    /**
     * @return list<array{label: string, route: string, icon: string, description: string}>
     */
    public static function guideLinks(): array
    {
        return [
            [
                'label' => 'Installation',
                'route' => 'super-admin.documentation.installation',
                'icon' => 'fa-server',
                'description' => 'Deploy, configure, migrate, and maintain the platform.',
            ],
            [
                'label' => 'Super Admin',
                'route' => 'super-admin.documentation.super-admin',
                'icon' => 'fa-shield-halved',
                'description' => 'Tenants, plans, modules, billing, settings, and security.',
            ],
            [
                'label' => 'Tenant Guide',
                'route' => 'super-admin.documentation.tenant',
                'icon' => 'fa-store',
                'description' => 'Store operations: POS, orders, inventory, accounting, and HR.',
            ],
            [
                'label' => 'Database',
                'route' => 'super-admin.documentation.database',
                'icon' => 'fa-database',
                'description' => 'Central and tenant schema, tables, and relationships.',
            ],
        ];
    }

    public function index()
    {
        return view('super-admin.documentation.index', [
            'guideLinks' => self::guideLinks(),
        ]);
    }

    public function installation()
    {
        return $this->renderGuide('docs.installation');
    }

    public function superAdmin()
    {
        return $this->renderGuide('docs.super-admin');
    }

    public function tenant(TenantDocumentationRegistry $registry)
    {
        return $this->renderGuide('docs.tenant', [
            'sections' => $registry->allSections(),
            'fullCatalog' => true,
        ]);
    }

    public function database()
    {
        return $this->renderGuide('docs.database');
    }

    private function renderGuide(string $view, array $data = [])
    {
        return view($view, array_merge($data, [
            'docLayout' => 'super-admin.documentation.layout',
            'docLinks' => self::guideLinks(),
        ]));
    }
}
