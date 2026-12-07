<?php

return [

    'actions' => [
        'view' => 'عرض',
        'create' => 'إضافة',
        'update' => 'تعديل',
    ],

    'groups' => [
        'البيانات' => 'fa-database',
        'المشتريات' => 'fa-file-invoice',
        'المالية' => 'fa-coins',
        'التقارير' => 'fa-chart-column',
        'النظام' => 'fa-users-gear',
    ],

    'contextual' => [
        'إضافة' => 'create',
        'تعديل' => 'update',
        'حذف' => 'update',
        'طباعة' => 'view',
    ],

    'owner_user_id' => 1,
    'owner_only' => [
        'منظومة' => 'منظومة — لمالك النظام فقط، ومنها إضافة مستخدم',
    ],

    'specials' => [],

    'public' => [
        'dashboard', 'dashboard.print', 'login', 'logout',
        'profile.edit', 'profile.update', 'profile.destroy',
        'password.*', 'verification.*',
        'sanctum.csrf-cookie',
        'attachments.preview',
    ],

    'modules' => [
        'projects' => [
            'label' => 'المشاريع', 'group' => 'البيانات',
            'actions' => ['create', 'update'],
            'controllers' => ['ProjectController'],
            'routes' => ['projects.*'],
        ],
        'suppliers' => [
            'label' => 'الموردين', 'group' => 'البيانات',
            'actions' => ['create', 'update'],
            'controllers' => ['SupplierController'],
            'routes' => ['suppliers.*'],
        ],
        'categories' => [
            'label' => 'الفئات', 'group' => 'البيانات',
            'actions' => ['create', 'update'],
            'controllers' => ['CategoryController'],
            'routes' => ['categories.*'],
        ],
        'items' => [
            'label' => 'الأصناف', 'group' => 'البيانات',
            'actions' => ['create', 'update'],
            'controllers' => ['ItemController'],
            'routes' => ['items.*'],
        ],
        'purchase_invoices' => [
            'label' => 'فواتير الشراء', 'group' => 'المشتريات',
            'actions' => ['create', 'update'],
            'controllers' => ['PurchaseInvoiceController', 'QuickStoreController'],
            'routes' => ['invoices.*', 'quick.items', 'quick.suppliers', 'quick.categories'],
        ],
        'claims' => [
            'label' => 'المطالبات والمستندات', 'group' => 'المالية',
            'actions' => ['create', 'update'],
            'controllers' => ['ClaimController'],
            'routes' => ['claims.*', 'quick.suppliers', 'quick.categories'],
        ],
        'treasury' => [
            'label' => 'الخزينة', 'group' => 'المالية',
            'actions' => ['create', 'update'],
            'controllers' => ['TreasuryController'],
            'routes' => ['treasury.*'],
        ],
        'expenses' => [
            'label' => 'المصروفات العامة', 'group' => 'المالية',
            'actions' => ['create', 'update'],
            'controllers' => ['ExpenseController'],
            'routes' => ['expenses.*'],
        ],
        'reports_project' => [
            'label' => 'تقرير المشروع', 'group' => 'التقارير',
            'actions' => [],
            'controllers' => [],
            'routes' => ['reports.project', 'reports.project.*'],
            'legacy' => ['reports.view' => ['view']],
        ],
        'reports_invoices' => [
            'label' => 'تقارير الفواتير', 'group' => 'التقارير',
            'actions' => [],
            'controllers' => [],
            'routes' => ['reports.invoices', 'reports.invoice-profit', 'reports.invoice-profit.*', 'reports.selected'],
            'legacy' => ['reports.view' => ['view']],
        ],
        'reports_items' => [
            'label' => 'تقارير الأصناف', 'group' => 'التقارير',
            'actions' => [],
            'controllers' => [],
            'routes' => [
                'reports.item-profit', 'reports.item-profit.*',
                'reports.item-balances', 'reports.item-balances.*',
                'reports.item-prices', 'reports.item-prices.*',
            ],
            'legacy' => ['reports.view' => ['view']],
        ],
        'users' => [
            'label' => 'المستخدمين', 'group' => 'النظام',
            'actions' => ['create', 'update'],
            'controllers' => ['UserController', 'Auth\\RegisteredUserController'],
            'routes' => ['users.*', 'register'],
        ],
        'permissions' => [
            'label' => 'الصلاحيات', 'group' => 'النظام',
            'actions' => ['update'],
            'controllers' => ['PermissionController'],
            'routes' => ['permissions.*'],
        ],
    ],
];
