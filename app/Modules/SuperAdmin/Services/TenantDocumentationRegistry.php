<?php

namespace App\Modules\SuperAdmin\Services;

use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\Route;

class TenantDocumentationRegistry
{
    public function shouldShowInSidebar(): bool
    {
        return tenant() !== null
            && auth()->check()
            && Route::has('documentation.index');
    }

    /**
     * @return list<array{id: string, title: string, icon: string, always?: bool, permissions?: list<string>, modules?: list<string>}>
     */
    public function allSections(): array
    {
        return [
            [
                'id' => 'access',
                'title' => 'Access & roles',
                'icon' => 'fa-right-to-bracket',
                'always' => true,
            ],
            [
                'id' => 'plan-modules',
                'title' => 'Plans & modules',
                'icon' => 'fa-layer-group',
                'always' => true,
            ],
            [
                'id' => 'dashboard',
                'title' => 'Dashboard',
                'icon' => 'fa-gauge-high',
                'always' => true,
            ],
            [
                'id' => 'products',
                'title' => 'Products & catalog',
                'icon' => 'fa-box',
                'permissions' => ['products.view', 'categories.view'],
                'modules' => ['master-data', 'products', 'categories', 'product-attributes', 'composite-products', 'price-tiers'],
            ],
            [
                'id' => 'customers-suppliers',
                'title' => 'Customers & suppliers',
                'icon' => 'fa-users',
                'permissions' => ['customers.view', 'suppliers.view'],
                'modules' => ['customers', 'suppliers', 'master-data'],
            ],
            [
                'id' => 'warehouses',
                'title' => 'Warehouses',
                'icon' => 'fa-warehouse',
                'permissions' => ['warehouses.view'],
                'modules' => ['warehouses', 'master-data'],
            ],
            [
                'id' => 'employees-hr',
                'title' => 'Employees & HR',
                'icon' => 'fa-user-tie',
                'permissions' => ['employees.manage', 'shifts.view'],
                'modules' => ['employees', 'master-data'],
            ],
            [
                'id' => 'pos',
                'title' => 'Point of Sale',
                'icon' => 'fa-cash-register',
                'permissions' => ['pos.access'],
                'modules' => ['orders', 'sales-orders', 'cash-register'],
            ],
            [
                'id' => 'sales',
                'title' => 'Sales orders',
                'icon' => 'fa-file-invoice-dollar',
                'permissions' => ['sales-orders.view'],
                'modules' => ['orders', 'sales-orders'],
            ],
            [
                'id' => 'emi',
                'title' => 'EMI & installments',
                'icon' => 'fa-calendar-days',
                'permissions' => ['sales-orders.view'],
                'modules' => ['orders', 'sales-orders'],
            ],
            [
                'id' => 'purchase',
                'title' => 'Purchase orders',
                'icon' => 'fa-cart-shopping',
                'permissions' => ['purchase-orders.view'],
                'modules' => ['orders', 'purchase-orders', 'po-reminders'],
            ],
            [
                'id' => 'product-warranty',
                'title' => 'Product warranty',
                'icon' => 'fa-shield-alt',
                'permissions' => ['sales-orders.view'],
                'modules' => ['product-warranty', 'orders'],
            ],
            [
                'id' => 'inventory',
                'title' => 'Inventory',
                'icon' => 'fa-boxes-stacked',
                'permissions' => ['inventory.view', 'inventory.ledger', 'inventory.adjust'],
                'modules' => ['inventory', 'stock-ledger', 'adjustments', 'batches'],
            ],
            [
                'id' => 'cash-banks',
                'title' => 'Cash register & banks',
                'icon' => 'fa-building-columns',
                'permissions' => ['cash-register.view', 'payments.view'],
                'modules' => ['cash-register', 'orders'],
            ],
            [
                'id' => 'accounting',
                'title' => 'Accounting (GL)',
                'icon' => 'fa-calculator',
                'permissions' => ['accounting.view', 'accounting.post'],
                'modules' => ['accounting'],
            ],
            [
                'id' => 'accounts',
                'title' => 'Expenses & income',
                'icon' => 'fa-wallet',
                'permissions' => ['accounting.view', 'accounting.post'],
                'modules' => ['accounts', 'expenses', 'expense-categories', 'income', 'capital-amounts'],
            ],
            [
                'id' => 'marketing',
                'title' => 'Marketing & loyalty',
                'icon' => 'fa-bullhorn',
                'permissions' => ['coupons.view'],
                'modules' => ['marketing', 'coupons', 'loyalty-points', 'store-credit'],
            ],
            [
                'id' => 'commissions',
                'title' => 'Commissions',
                'icon' => 'fa-hand-holding-dollar',
                'permissions' => ['employees.manage', 'sales-orders.view'],
                'modules' => ['marketing'],
            ],
            [
                'id' => 'reports',
                'title' => 'Reports',
                'icon' => 'fa-chart-line',
                'permissions' => ['reports.view'],
                'modules' => ['reports', 'sales-reports', 'inventory-reports', 'financial-reports', 'customer-reports', 'product-reports', 'purchase-reports'],
            ],
            [
                'id' => 'settings',
                'title' => 'Settings',
                'icon' => 'fa-gear',
                'permissions' => ['settings.manage', 'roles.manage'],
            ],
            [
                'id' => 'integrations',
                'title' => 'Integrations',
                'icon' => 'fa-plug',
                'permissions' => ['settings.manage'],
            ],
            [
                'id' => 'manager-pin',
                'title' => 'Manager PIN',
                'icon' => 'fa-key',
                'always' => true,
            ],
            [
                'id' => 'workflows',
                'title' => 'Daily workflows',
                'icon' => 'fa-list-check',
                'permissions' => ['pos.access', 'sales-orders.view', 'purchase-orders.view', 'reports.view'],
            ],
            [
                'id' => 'urls',
                'title' => 'URL reference',
                'icon' => 'fa-link',
                'always' => true,
            ],
        ];
    }

    /**
     * @return list<array{id: string, title: string, icon: string, always?: bool, permissions?: list<string>, modules?: list<string>}>
     */
    public function visibleSectionsFor(?User $user): array
    {
        if (! $user) {
            return $this->allSections();
        }

        return array_values(array_filter(
            $this->allSections(),
            fn (array $section) => $this->canAccess($user, $section['id'])
        ));
    }

    public function canAccess(?User $user, string $sectionId): bool
    {
        $section = $this->findSection($sectionId);

        if (! $section) {
            return false;
        }

        if (! $user) {
            return ! empty($section['always']);
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! empty($section['always'])) {
            return true;
        }

        if (! empty($section['modules']) && ! $this->tenantHasAnyModule($section['modules'])) {
            return false;
        }

        if (! empty($section['permissions'])) {
            return $user->hasAnyPermission($section['permissions']);
        }

        return true;
    }

    public function findSection(string $sectionId): ?array
    {
        foreach ($this->allSections() as $section) {
            if ($section['id'] === $sectionId) {
                return $section;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $moduleSlugs
     */
    private function tenantHasAnyModule(array $moduleSlugs): bool
    {
        $tenant = tenant();

        if (! $tenant || ! $tenant->hasAnyModules()) {
            return false;
        }

        if ($tenant->plan === 'enterprise') {
            return true;
        }

        return $tenant->hasAnyModuleIn($moduleSlugs);
    }
}
