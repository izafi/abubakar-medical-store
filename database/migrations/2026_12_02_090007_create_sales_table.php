<?php

use App\Constants\PharmacyConstants;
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
        Schema::create('sales', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('invoice_number', 64)->unique();
            $table->string('patient_name', 180)->default('Walk-in Customer')->index();
            $table->string('doctor_name', 180)->default('Self / Counter')->index();
            $table->string('prescription', 255)->default('Counter dispensing');
            $table->string('prescription_ref', 120)->default('N/A');
            $table->string('employee_id', 64)->index();
            $table->string('employee_name', 150)->default('Staff Pharmacist');
            $table->string('employee_username', 100)->default('');
            $table->enum('payment_method', ['Cash', 'Card'])->default('Cash')->index();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('total_discount', 12, 2)->default(0);
            $table->decimal('final_amount', 12, 2)->default(0);
            $table->decimal('amount_received', 12, 2)->default(0);
            $table->decimal('change_returned', 12, 2)->default(0);
            $table->dateTime('sale_date_time')->index();
            $table->enum('status', PharmacyConstants::SALE_STATUSES)->default('Completed')->index();
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
