<?php

namespace App\Models;

use App\Constants\PharmacyConstants;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Setting extends Model
{
    protected $table = 'settings';

    protected $fillable = [
        'store_name',
        'branch_name',
        'tagline',
        'currency',
        'currency_symbol',
        'contact_number',
        'phone',
        'email',
        'address',
        'license_number',
        'low_stock_threshold',
        'expiry_warning_days',
        'near_expiry_days',
        'thermal_paper_width_mm',
        'thermal_bottom_feed_mm',
        'updated_by',
        'updated_by_employee_id',
    ];

    protected function casts(): array
    {
        return [
            'low_stock_threshold' => 'integer',
            'expiry_warning_days' => 'integer',
            'near_expiry_days' => 'integer',
            'thermal_paper_width_mm' => 'integer',
            'thermal_bottom_feed_mm' => 'integer',
        ];
    }

    /**
     * Default factory attributes matching seedData.js & Setting.js.
     */
    public static function defaultAttributes(): array
    {
        return [
            'store_name' => PharmacyConstants::APP_INFO['NAME'],
            'branch_name' => 'Main Branch',
            'tagline' => PharmacyConstants::APP_INFO['TAGLINE'],
            'currency' => 'Rs',
            'currency_symbol' => PharmacyConstants::APP_INFO['DEFAULT_CURRENCY'],
            'contact_number' => PharmacyConstants::APP_INFO['CONTACT_PHONE'],
            'phone' => PharmacyConstants::APP_INFO['CONTACT_PHONE'],
            'email' => PharmacyConstants::APP_INFO['DEFAULT_EMAIL'],
            'address' => PharmacyConstants::APP_INFO['STORE_ADDRESS'],
            'license_number' => PharmacyConstants::APP_INFO['DEFAULT_LICENSE'],
            'low_stock_threshold' => 15,
            'expiry_warning_days' => 60,
            'near_expiry_days' => 60,
            'thermal_paper_width_mm' => 80,
            'thermal_bottom_feed_mm' => 8,
            'updated_by' => 'System Default',
            'updated_by_employee_id' => '',
        ];
    }

    /**
     * Keep reciprocal fields synchronized on save (mirrors Setting.js pre-save hook).
     */
    protected static function booted(): void
    {
        static::saving(function (self $setting): void {
            // 1. Synchronize contact_number <-> phone
            if ($setting->isDirty('phone') && ! $setting->isDirty('contact_number')) {
                $setting->contact_number = (string) $setting->phone;
            } elseif ($setting->isDirty('contact_number') && ! $setting->isDirty('phone')) {
                $setting->phone = (string) $setting->contact_number;
            } elseif (! empty($setting->contact_number) && empty($setting->phone)) {
                $setting->phone = (string) $setting->contact_number;
            } elseif (! empty($setting->phone) && empty($setting->contact_number)) {
                $setting->contact_number = (string) $setting->phone;
            }

            // 2. Synchronize expiry_warning_days <-> near_expiry_days
            if ($setting->isDirty('near_expiry_days') && ! $setting->isDirty('expiry_warning_days')) {
                $setting->expiry_warning_days = max(1, (int) $setting->near_expiry_days);
            } elseif ($setting->isDirty('expiry_warning_days') && ! $setting->isDirty('near_expiry_days')) {
                $setting->near_expiry_days = max(1, (int) $setting->expiry_warning_days);
            } else {
                $days = max(1, (int) ($setting->near_expiry_days ?? $setting->expiry_warning_days ?? 60));
                $setting->near_expiry_days = $days;
                $setting->expiry_warning_days = $days;
            }

            $setting->low_stock_threshold = max(1, (int) ($setting->low_stock_threshold ?? 15));

            if (array_key_exists('thermal_paper_width_mm', $setting->attributes)) {
                $setting->thermal_paper_width_mm = ((int) $setting->thermal_paper_width_mm === 58) ? 58 : 80;
            }
            if (array_key_exists('thermal_bottom_feed_mm', $setting->attributes)) {
                $setting->thermal_bottom_feed_mm = max(0, min(40, (int) $setting->thermal_bottom_feed_mm));
            }

            // 3. Synchronize currency -> currency_symbol
            if (! empty($setting->currency)) {
                $curr = trim((string) $setting->currency);
                $setting->currency = $curr;
                if (empty($setting->currency_symbol) || ($setting->isDirty('currency') && ! $setting->isDirty('currency_symbol'))) {
                    $setting->currency_symbol = str_ends_with($curr, '.') ? $curr : "{$curr}.";
                }
            }

            if (! empty($setting->email)) {
                $setting->email = strtolower(trim((string) $setting->email));
            }
        });
    }

    /**
     * Retrieve the singleton Setting row (auto-creating if table exists and is empty),
     * or return an unsaved default instance during pre-migration CLI commands.
     */
    public static function current(bool $autoCreate = false): self
    {
        try {
            if (! Schema::hasTable('settings')) {
                return new self(self::defaultAttributes());
            }

            $row = self::query()->first();
            if ($row) {
                return $row;
            }

            if ($autoCreate) {
                return self::query()->create(self::defaultAttributes());
            }

            return new self(self::defaultAttributes());
        } catch (Throwable) {
            return new self(self::defaultAttributes());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CamelCase Attribute Accessors for Seamless Blade & Template Access
    |--------------------------------------------------------------------------
    */
    public function getStoreNameAttribute(): string
    {
        return (string) ($this->attributes['store_name'] ?? PharmacyConstants::APP_INFO['NAME']);
    }

    public function getBranchNameAttribute(): string
    {
        return (string) ($this->attributes['branch_name'] ?? 'Main Branch');
    }

    public function getCurrencySymbolAttribute(): string
    {
        return (string) ($this->attributes['currency_symbol'] ?? PharmacyConstants::APP_INFO['DEFAULT_CURRENCY']);
    }

    public function getContactNumberAttribute(): string
    {
        return (string) ($this->attributes['contact_number'] ?? ($this->attributes['phone'] ?? ''));
    }

    public function getLicenseNumberAttribute(): string
    {
        return (string) ($this->attributes['license_number'] ?? PharmacyConstants::APP_INFO['DEFAULT_LICENSE']);
    }

    public function getLowStockThresholdAttribute(): int
    {
        return (int) ($this->attributes['low_stock_threshold'] ?? 15);
    }

    public function getExpiryWarningDaysAttribute(): int
    {
        return (int) ($this->attributes['expiry_warning_days'] ?? 60);
    }

    public function getNearExpiryDaysAttribute(): int
    {
        return (int) ($this->attributes['near_expiry_days'] ?? 60);
    }

    public function getThermalPaperWidthMmAttribute(): int
    {
        return ((int) ($this->attributes['thermal_paper_width_mm'] ?? 80) === 58) ? 58 : 80;
    }

    public function getThermalBottomFeedMmAttribute(): int
    {
        return max(0, min(40, (int) ($this->attributes['thermal_bottom_feed_mm'] ?? 8)));
    }

    public function getUpdatedByAttribute(): string
    {
        return (string) ($this->attributes['updated_by'] ?? 'System Default');
    }

    public function getUpdatedByEmployeeIdAttribute(): string
    {
        return (string) ($this->attributes['updated_by_employee_id'] ?? '');
    }

    /**
     * Standardized camelCase JSON payload matching backEnd/models/Setting.js.
     */
    public function toApiArray(): array
    {
        return [
            '_id' => $this->id,
            'id' => $this->id,
            'storeName' => $this->store_name,
            'branchName' => $this->branch_name,
            'tagline' => $this->tagline,
            'currency' => $this->currency,
            'currencySymbol' => $this->currency_symbol,
            'contactNumber' => $this->contact_number,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'licenseNumber' => $this->license_number,
            'lowStockThreshold' => (int) $this->low_stock_threshold,
            'expiryWarningDays' => (int) $this->expiry_warning_days,
            'nearExpiryDays' => (int) $this->near_expiry_days,
            'thermalPaperWidthMm' => (int) $this->thermal_paper_width_mm,
            'thermalBottomFeedMm' => (int) $this->thermal_bottom_feed_mm,
            'updatedBy' => $this->updated_by,
            'updatedByEmployeeId' => $this->updated_by_employee_id,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
