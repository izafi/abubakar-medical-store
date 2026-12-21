<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Setting;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SettingsController extends Controller
{
    /**
     * Map incoming camelCase or snake_case payload keys onto Setting DB columns.
     */
    protected const FIELD_MAP = [
        'storeName' => 'store_name',
        'store_name' => 'store_name',
        'branchName' => 'branch_name',
        'branch_name' => 'branch_name',
        'tagline' => 'tagline',
        'currency' => 'currency',
        'currencySymbol' => 'currency_symbol',
        'currency_symbol' => 'currency_symbol',
        'contactNumber' => 'contact_number',
        'contact_number' => 'contact_number',
        'phone' => 'phone',
        'email' => 'email',
        'address' => 'address',
        'licenseNumber' => 'license_number',
        'license_number' => 'license_number',
        'lowStockThreshold' => 'low_stock_threshold',
        'low_stock_threshold' => 'low_stock_threshold',
        'expiryWarningDays' => 'expiry_warning_days',
        'expiry_warning_days' => 'expiry_warning_days',
        'nearExpiryDays' => 'near_expiry_days',
        'near_expiry_days' => 'near_expiry_days',
        'thermalPaperWidthMm' => 'thermal_paper_width_mm',
        'thermal_paper_width_mm' => 'thermal_paper_width_mm',
        'thermalBottomFeedMm' => 'thermal_bottom_feed_mm',
        'thermal_bottom_feed_mm' => 'thermal_bottom_feed_mm',
    ];

    protected const STORE_KEYS = [
        'storeName', 'store_name',
        'branchName', 'branch_name',
        'tagline',
        'currency',
        'currencySymbol', 'currency_symbol',
        'contactNumber', 'contact_number',
        'phone',
        'email',
        'address',
        'licenseNumber', 'license_number',
        'thermalPaperWidthMm', 'thermal_paper_width_mm',
        'thermalBottomFeedMm', 'thermal_bottom_feed_mm',
    ];

    protected const INVENTORY_KEYS = [
        'lowStockThreshold', 'low_stock_threshold',
        'expiryWarningDays', 'expiry_warning_days',
        'nearExpiryDays', 'near_expiry_days',
    ];

    /**
     * Validate settings payload matching backEnd/controller/settingsController.js.
     */
    protected function validatePayload(array $body): array
    {
        $errors = [];

        foreach (['storeName', 'store_name'] as $k) {
            if (array_key_exists($k, $body) && trim((string) $body[$k]) === '') {
                $errors[] = 'Store name cannot be empty';
                break;
            }
        }

        foreach (['currency'] as $k) {
            if (array_key_exists($k, $body) && trim((string) $body[$k]) === '') {
                $errors[] = 'Currency cannot be empty';
            }
        }

        if (array_key_exists('email', $body) && trim((string) $body['email']) !== '') {
            if (! filter_var(trim((string) $body['email']), FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Invalid email format provided';
            }
        }

        foreach (['lowStockThreshold', 'low_stock_threshold'] as $k) {
            if (array_key_exists($k, $body)) {
                if (! is_numeric($body[$k]) || (int) $body[$k] < 1) {
                    $errors[] = 'Low stock threshold must be a positive number of at least 1';
                }
                break;
            }
        }

        foreach (['expiryWarningDays', 'expiry_warning_days'] as $k) {
            if (array_key_exists($k, $body)) {
                if (! is_numeric($body[$k]) || (int) $body[$k] < 1) {
                    $errors[] = 'Expiry warning days must be a positive number of at least 1';
                }
                break;
            }
        }

        foreach (['nearExpiryDays', 'near_expiry_days'] as $k) {
            if (array_key_exists($k, $body)) {
                if (! is_numeric($body[$k]) || (int) $body[$k] < 1) {
                    $errors[] = 'Near expiry days must be a positive number of at least 1';
                }
                break;
            }
        }

        foreach (['thermalPaperWidthMm', 'thermal_paper_width_mm'] as $k) {
            if (array_key_exists($k, $body)) {
                if (! in_array((int) $body[$k], [58, 80], true)) {
                    $errors[] = 'Thermal paper width must be either 58mm or 80mm';
                }
                break;
            }
        }

        foreach (['thermalBottomFeedMm', 'thermal_bottom_feed_mm'] as $k) {
            if (array_key_exists($k, $body)) {
                if (! is_numeric($body[$k]) || (int) $body[$k] < 0 || (int) $body[$k] > 40) {
                    $errors[] = 'Thermal bottom feed margin must be between 0 and 40 mm';
                }
                break;
            }
        }

        return $errors;
    }

    protected function stampActor(Setting $setting, Request $request): void
    {
        $actor = $request->user() ?? Auth::user();
        if ($actor instanceof Employee) {
            $setting->updated_by = $actor->name ?: ($actor->username ?: 'Administrator');
            $setting->updated_by_employee_id = (string) ($actor->employee_id ?: $actor->id);
        } else {
            $setting->updated_by = 'Administrator';
        }
    }

    /**
     * GET /api/v1/settings
     */
    public function show(): JsonResponse
    {
        $setting = Setting::current(autoCreate: true);

        return ApiResponse::success('Store settings retrieved successfully', $setting->toApiArray());
    }

    /**
     * PUT /api/v1/settings
     */
    public function update(Request $request): JsonResponse
    {
        $body = $request->all();
        $errors = $this->validatePayload($body);
        if (! empty($errors)) {
            return ApiResponse::error('Validation failed for settings update', $errors, 400);
        }

        $setting = Setting::current(autoCreate: true);

        foreach (self::FIELD_MAP as $inputKey => $column) {
            if (array_key_exists($inputKey, $body) && $body[$inputKey] !== null) {
                if (in_array($column, ['thermal_paper_width_mm', 'thermal_bottom_feed_mm'], true) && ! Schema::hasColumn('settings', $column)) {
                    continue;
                }
                $val = $body[$inputKey];
                $setting->{$column} = is_string($val) ? trim($val) : $val;
            }
        }

        $this->stampActor($setting, $request);
        $setting->save();

        return ApiResponse::success('Store settings updated successfully', $setting->fresh()->toApiArray());
    }

    /**
     * PATCH /api/v1/settings/store
     */
    public function updateStore(Request $request): JsonResponse
    {
        $body = $request->all();
        $errors = $this->validatePayload($body);
        if (! empty($errors)) {
            return ApiResponse::error('Validation failed for store settings update', $errors, 400);
        }

        $setting = Setting::current(autoCreate: true);
        $modified = false;

        foreach (self::STORE_KEYS as $inputKey) {
            if (array_key_exists($inputKey, $body) && $body[$inputKey] !== null) {
                $column = self::FIELD_MAP[$inputKey];
                if (in_array($column, ['thermal_paper_width_mm', 'thermal_bottom_feed_mm'], true) && ! Schema::hasColumn('settings', $column)) {
                    continue;
                }
                $val = $body[$inputKey];
                $setting->{$column} = is_string($val) ? trim($val) : $val;
                $modified = true;
            }
        }

        if (! $modified) {
            return ApiResponse::error('No store fields provided for update', ['Empty payload'], 400);
        }

        $this->stampActor($setting, $request);
        $setting->save();

        return ApiResponse::success('Store information updated successfully', $setting->fresh()->toApiArray());
    }

    /**
     * PATCH /api/v1/settings/inventory
     */
    public function updateInventory(Request $request): JsonResponse
    {
        $body = $request->all();
        $errors = $this->validatePayload($body);
        if (! empty($errors)) {
            return ApiResponse::error('Validation failed for inventory settings update', $errors, 400);
        }

        $hasAny = false;
        foreach (self::INVENTORY_KEYS as $k) {
            if (array_key_exists($k, $body) && $body[$k] !== null) {
                $hasAny = true;
                break;
            }
        }

        if (! $hasAny) {
            return ApiResponse::error(
                'Provide at least one inventory parameter (lowStockThreshold or expiryWarningDays)',
                ['No inventory fields provided'],
                400
            );
        }

        $setting = Setting::current(autoCreate: true);

        foreach (self::INVENTORY_KEYS as $inputKey) {
            if (array_key_exists($inputKey, $body) && $body[$inputKey] !== null) {
                $column = self::FIELD_MAP[$inputKey];
                $setting->{$column} = (int) $body[$inputKey];
            }
        }

        $this->stampActor($setting, $request);
        $setting->save();

        return ApiResponse::success('Inventory thresholds updated successfully', $setting->fresh()->toApiArray());
    }

    /**
     * POST /api/v1/settings/reset-demo-data
     * Safely clears transactional pharmacy tables in child-to-parent foreign-key order
     * inside a MySQL transaction while preserving employees, permissions, and settings.
     */
    public function resetDemoData(): JsonResponse
    {
        $transactionalTables = [
            'sale_items',
            'invoices',
            'sales',
            'stock_histories',
            'batches',
            'medicines',
        ];

        $clearedTables = [];

        DB::transaction(function () use ($transactionalTables, &$clearedTables): void {
            foreach ($transactionalTables as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                    $clearedTables[] = $table;
                }
            }
        });

        $setting = Setting::current(autoCreate: true);

        return ApiResponse::success('Pharmacy transactional data cleared successfully while preserving staff & store settings.', [
            'settings' => $setting->toApiArray(),
            'clearedTables' => $clearedTables,
        ]);
    }
}
