<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Modular Monolith Dynamic Base Path & Feature Flags
    |--------------------------------------------------------------------------
    |
    | Controls the base modules path and feature flag migration per module.
    |
    */

    'path' => env('MODULES_BASE_PATH', base_path('app/Modules')),
    'config_path' => env('MODULES_CONFIG_PATH', base_path('config/modules.php')),

    'global_enabled' => env('MODULAR_MONOLITH_ENABLED', true),

    'modules' => [

        'crm' => [
            'enabled' => env('MODULE_CRM_ENABLED', true),
            'use_actions_for_web' => env('MODULE_CRM_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_CRM_API_ACTIONS', true),
            'fallback_to_legacy' => true,
            'requires_cash_session' => true,
            'plan_module' => null,           // CRM is core module, no plan gate
            'resource_limits' => [
                'customer_limit' => env('MODULE_CRM_CUSTOMER_LIMIT', true),
            ],
            'permissions' => [
                'customers.view',
                'customers.create',
                'customers.edit',
                'customers.delete',
            ],
        ],

        'product' => [
            'enabled' => env('MODULE_PRODUCT_ENABLED', true),
            'use_actions_for_web' => env('MODULE_PRODUCT_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_PRODUCT_API_ACTIONS', true),
            'fallback_to_legacy' => true,
            'requires_cash_session' => true,
            'plan_module' => null,
            'resource_limits' => [
                'product_limit' => env('MODULE_PRODUCT_LIMIT', true),
            ],
            'permissions' => [
                'products.view',
                'products.create',
                'products.edit',
                'products.delete',
                'categories.view',
                'categories.create',
                'categories.edit',
                'categories.delete',
                'product-attributes.manage',
                'variants.manage',
                'composite.manage',
                'brands.manage',
                'warranty.manage',
            ],
        ],

        'inventory' => [
            'enabled' => env('MODULE_INVENTORY_ENABLED', true),
            'use_actions_for_web' => env('MODULE_INVENTORY_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_INVENTORY_API_ACTIONS', true),
            'fallback_to_legacy' => true,
            'requires_cash_session' => true,
            'plan_module' => null,
            'resource_limits' => [
                'warehouse_limit' => env('MODULE_INVENTORY_WAREHOUSE_LIMIT', true),
            ],
            'permissions' => [
                'inventory.view',
                'inventory.adjust',
                'inventory.transfer',
                'warehouses.view',
                'warehouses.create',
                'warehouses.edit',
                'warehouses.delete',
            ],
        ],

        'sales' => [
            'enabled' => env('MODULE_SALES_ENABLED', true),
            'use_actions_for_web' => env('MODULE_SALES_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_SALES_API_ACTIONS', true),
            'fallback_to_legacy' => true,
            'requires_cash_session' => true,
            'plan_module' => null,
            'resource_limits' => [
                'sale_limit' => env('MODULE_SALES_SALE_LIMIT', true),
            ],
            'permissions' => [
                'sales.view',
                'sales.create',
                'sales.edit',
                'sales.delete',
                'pos.access',
                'coupons.manage',
            ],
        ],

        'purchase' => [
            'enabled' => env('MODULE_PURCHASE_ENABLED', true),
            'use_actions_for_web' => env('MODULE_PURCHASE_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_PURCHASE_API_ACTIONS', true),
            'fallback_to_legacy' => true,
            'requires_cash_session' => true,
            'plan_module' => null,
            'resource_limits' => [
                'purchase_limit' => env('MODULE_PURCHASE_LIMIT', true),
            ],
            'permissions' => [
                'purchase.view',
                'purchase.create',
                'purchase.edit',
                'purchase.delete',
                'suppliers.view',
                'suppliers.create',
                'suppliers.edit',
                'suppliers.delete',
            ],
        ],

        'accounting' => [
            'enabled' => env('MODULE_ACCOUNTING_ENABLED', true),
            'use_actions_for_web' => env('MODULE_ACCOUNTING_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_ACCOUNTING_API_ACTIONS', true),
            'fallback_to_legacy' => true,
            'requires_cash_session' => true,
            'plan_module' => null,
            'resource_limits' => [
                'expense_limit' => env('MODULE_ACCOUNTING_EXPENSE_LIMIT', true),
            ],
            'permissions' => [
                'accounting.view',
                'accounting.expenses.create',
                'accounting.expenses.edit',
                'accounting.expenses.delete',
                'accounting.accounts.view',
                'accounting.accounts.create',
                'accounting.accounts.edit',
                'accounting.accounts.delete',
            ],
        ],

        'hr' => [
            'enabled' => env('MODULE_HR_ENABLED', true),
            'use_actions_for_web' => env('MODULE_HR_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_HR_API_ACTIONS', true),
            'fallback_to_legacy' => true,
            'requires_cash_session' => true,
            'plan_module' => null,
            'resource_limits' => [
                'employee_limit' => env('MODULE_HR_EMPLOYEE_LIMIT', true),
            ],
            'permissions' => [
                'hr.view',
                'hr.employees.create',
                'hr.employees.edit',
                'hr.employees.delete',
                'hr.attendance.view',
                'hr.attendance.record',
            ],
        ],

        'banking' => [
            'enabled' => env('MODULE_BANKING_ENABLED', true),
            'use_actions_for_web' => env('MODULE_BANKING_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_BANKING_API_ACTIONS', true),
            'fallback_to_legacy' => true,
            'requires_cash_session' => true,
            'plan_module' => null,
            'resource_limits' => [
                'bank_limit' => env('MODULE_BANKING_LIMIT', true),
            ],
            'permissions' => [
                'banking.view',
                'banking.create',
                'banking.edit',
                'banking.delete',
                'banking.transfer',
            ],
        ],

        'integrations' => [
            'enabled' => env('MODULE_INTEGRATIONS_ENABLED', true),
            'use_actions_for_web' => env('MODULE_INTEGRATIONS_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_INTEGRATIONS_API_ACTIONS', true),
            'fallback_to_legacy' => true,
            'requires_cash_session' => false,
            'plan_module' => null,
            'resource_limits' => [],
            'permissions' => [
                'integrations.view',
                'integrations.woocommerce',
                'integrations.gateways',
                'integrations.apikeys',
                'integrations.accounting',
                'integrations.webhooks',
            ],
        ],

        'reports' => [
            'enabled' => env('MODULE_REPORTS_ENABLED', true),
            'use_actions_for_web' => env('MODULE_REPORTS_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_REPORTS_API_ACTIONS', true),
            'fallback_to_legacy' => true,
            'requires_cash_session' => false,
            'plan_module' => null,
            'resource_limits' => [],
            'permissions' => [
                'reports.view',
                'reports.sales',
                'reports.purchases',
                'reports.inventory',
                'reports.financial',
                'reports.scheduled',
            ],
        ],

        'settings' => [
            'enabled' => env('MODULE_SETTINGS_ENABLED', true),
            'use_actions_for_web' => env('MODULE_SETTINGS_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_SETTINGS_API_ACTIONS', true),
            'fallback_to_legacy' => true,
            'requires_cash_session' => false,
            'plan_module' => null,
            'resource_limits' => [],
            'permissions' => ['settings.manage', 'settings.backup', 'settings.security'],
        ],

        'superadmin' => [
            'enabled' => env('MODULE_SUPERADMIN_ENABLED', true),
            'use_actions_for_web' => env('MODULE_SUPERADMIN_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_SUPERADMIN_API_ACTIONS', true),
            'fallback_to_legacy' => true,
            'requires_cash_session' => false,
            'is_central' => true,
            'plan_module' => null,
            'resource_limits' => [],
            'permissions' => ['superadmin.view', 'superadmin.tenants', 'superadmin.plans', 'superadmin.settings'],
        ],

        'partner' => [
            'enabled' => env('MODULE_PARTNER_ENABLED', true),
            'use_actions_for_web' => env('MODULE_PARTNER_WEB_ACTIONS', true),
            'use_actions_for_api' => env('MODULE_PARTNER_API_ACTIONS', true),
            'fallback_to_legacy' => false,
            'requires_cash_session' => false,
            'is_central' => true,
            'plan_module' => null,
            'resource_limits' => [],
            'permissions' => [
                'partner.view',
                'partner.manage',
                'partner.billing',
                'partner.packages',
                'partner.tenants',
            ],
        ],

    ],

];
