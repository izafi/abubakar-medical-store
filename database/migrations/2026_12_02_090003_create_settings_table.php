<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('store_name')->default('Abu Bakar Medical Store');
            $table->string('branch_name')->default('Main Branch');
            $table->string('tagline')->default('PHARMACY INVENTORY SYSTEM');
            $table->string('currency', 20)->default('Rs');
            $table->string('currency_symbol', 20)->default('Rs.');
            $table->string('contact_number', 50)->default('+92 300 1234567');
            $table->string('phone', 50)->default('+92 300 1234567');
            $table->string('email', 150)->default('info@abubakarmedical.pk');
            $table->string('address', 500)->default('Main Bazar, Medical Market, Pakistan');
            $table->string('license_number', 100)->default('PB-LHR-2026-99042');
            $table->unsignedInteger('low_stock_threshold')->default(15);
            $table->unsignedInteger('expiry_warning_days')->default(60);
            $table->unsignedInteger('near_expiry_days')->default(60);
            $table->string('updated_by')->default('System Default');
            $table->string('updated_by_employee_id', 64)->default('');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
