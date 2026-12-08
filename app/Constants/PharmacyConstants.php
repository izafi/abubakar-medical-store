<?php

namespace App\Constants;

/**
 * Centralized Pharmacy System Constants.
 * Ported directly from admin/src/utils/constants.js and backend Mongoose schemas.
 */
final class PharmacyConstants
{
    public const APP_INFO = [
        'NAME' => 'Abu Bakar Medical Store',
        'TAGLINE' => 'PHARMACY INVENTORY SYSTEM',
        'SHORT_NAME' => 'ABM Pharmacy',
        'VERSION' => '2.0.0',
        'DEFAULT_CURRENCY' => 'Rs.',
        'CURRENCY_CODE' => 'PKR',
        'DEFAULT_TAX_RATE' => 0,
        'CONTACT_PHONE' => '+92 300 1234567',
        'STORE_ADDRESS' => 'Main Bazar, Medical Market, Pakistan',
        'DEFAULT_LICENSE' => 'PB-LHR-2026-99042',
        'DEFAULT_EMAIL' => 'info@abubakarmedical.pk',
    ];

    public const USER_ROLES = [
        'ADMIN' => 'Admin',
        'EMPLOYEE' => 'Employee',
    ];

    public const EMPLOYEE_STATUS = [
        'ACTIVE' => 'Active',
        'INACTIVE' => 'Inactive',
    ];

    public const PERMISSION_MODULES = [
        'MEDICINES' => 'medicines',
        'INVENTORY' => 'inventory',
        'SALES' => 'sales',
        'EMPLOYEES' => 'employees',
        'REPORTS' => 'reports',
    ];

    public const PERMISSION_MODULE_LIST = [
        'medicines',
        'inventory',
        'sales',
        'employees',
        'reports',
    ];

    public const PERMISSION_ACTIONS = [
        'VIEW' => 'view',
        'ADD' => 'add',
        'EDIT' => 'edit',
        'DELETE' => 'delete',
    ];

    public const PERMISSION_ACTION_LIST = [
        'view',
        'add',
        'edit',
        'delete',
    ];

    public const DEFAULT_ADMIN_PERMISSIONS = [
        'medicines' => ['view' => true, 'add' => true, 'edit' => true, 'delete' => true],
        'inventory' => ['view' => true, 'add' => true, 'edit' => true, 'delete' => true],
        'sales' => ['view' => true, 'add' => true, 'edit' => true, 'delete' => true],
        'employees' => ['view' => true, 'add' => true, 'edit' => true, 'delete' => true],
        'reports' => ['view' => true, 'add' => true, 'edit' => true, 'delete' => true],
    ];

    public const DEFAULT_EMPLOYEE_PERMISSIONS = [
        'medicines' => ['view' => true, 'add' => true, 'edit' => true, 'delete' => false],
        'inventory' => ['view' => true, 'add' => true, 'edit' => false, 'delete' => false],
        'sales' => ['view' => true, 'add' => true, 'edit' => true, 'delete' => false],
        'employees' => ['view' => false, 'add' => false, 'edit' => false, 'delete' => false],
        'reports' => ['view' => true, 'add' => false, 'edit' => false, 'delete' => false],
    ];

    public const MEDICINE_TYPES = [
        'Tablet',
        'Capsule',
        'Syrup',
        'Liquid',
        'Injection',
        'Cream',
        'Drops',
        'Inhaler',
        'Ointment',
        'Gel',
        'Other',
    ];

    /**
     * Exact 21 default therapeutic categories from admin/src/utils/constants.js.
     */
    public const DEFAULT_THERAPEUTIC_CATEGORIES = [
        'Analgesic / Anti-inflammatory',
        'Analgesics / Antipyretics',
        'Anti-inflammatory',
        'Anti-inflammatory / Antibacterial',
        'Antibacterial',
        'Antibiotics',
        'Antidiabetic',
        'Antifungal',
        'Antihistamines',
        'Antiseptics & Disinfectants',
        'Antiviral',
        'Cardiovascular',
        'Dermatological',
        'Gastrointestinal',
        'Hormones & Endocrine',
        'Neurological / Psychiatric',
        'NSAIDs',
        'Ophthalmic / Otic',
        'Respiratory',
        'Vitamins & Supplements',
        'Other',
    ];

    public const PAYMENT_METHODS = [
        'CASH' => 'Cash',
        'CARD' => 'Card',
        'JAZZCASH' => 'JazzCash',
        'EASYPAISA' => 'EasyPaisa',
        'BANK_TRANSFER' => 'Bank Transfer',
    ];

    public const PAYMENT_METHOD_LABELS = [
        'CASH' => 'Cash',
        'CARD' => 'Debit/Credit Card',
        'JAZZCASH' => 'JazzCash',
        'EASYPAISA' => 'EasyPaisa',
        'BANK_TRANSFER' => 'Bank Transfer',
    ];

    public const STOCK_STATUS = [
        'IN_STOCK' => 'in_stock',
        'LOW_STOCK' => 'low_stock',
        'OUT_OF_STOCK' => 'out_of_stock',
    ];

    /**
     * Official 5 Stock Statuses required for Batch & Inventory Management.
     */
    public const BATCH_STOCK_STATUS = [
        'IN_STOCK' => 'In Stock',
        'LOW_STOCK' => 'Low Stock',
        'OUT_OF_STOCK' => 'Out of Stock',
        'NEAR_EXPIRY' => 'Near Expiry',
        'EXPIRED' => 'Expired',
    ];

    public const BATCH_STATUS_LIST = [
        'In Stock',
        'Low Stock',
        'Out of Stock',
        'Near Expiry',
        'Expired',
    ];

    /**
     * Official Stock Movement Action Types for Stock History audit log.
     */
    public const STOCK_ACTION_TYPES = [
        'ADD_STOCK' => 'Add Stock',
        'UPDATE_STOCK' => 'Update Stock',
        'REMOVE_STOCK' => 'Remove Stock',
        'SALE_DEDUCTION' => 'Sale Deduction',
        'DISPOSAL' => 'Disposal / Waste',
        'RETURN' => 'Supplier Return',
    ];

    public const STOCK_HISTORY_CODES = [
        'ADD',
        'UPDATE',
        'REMOVE',
        'SALE',
        'RETURN',
        'Add Stock',
        'Update Stock',
        'Remove Stock',
        'Sale Deduction',
        'Disposal / Waste',
        'Supplier Return',
    ];

    public const EXPIRY_STATUS = [
        'VALID' => 'valid',
        'EXPIRING_SOON' => 'expiring_soon',
        'EXPIRED' => 'expired',
    ];

    public const SALE_STATUSES = [
        'Completed',
        'Cancelled',
        'Refunded',
    ];

    public const INVOICE_STATUSES = [
        'Issued',
        'Paid',
        'Cancelled',
        'Refunded',
    ];
}
