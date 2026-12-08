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
        Schema::create('batches', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->string('medicine_code', 64)->default('')->index();
            $table->string('batch_id', 64)->unique();
            $table->string('batch_number', 120)->index();
            $table->date('manufacturing_date');
            $table->date('expiry_date')->index();
            $table->decimal('purchase_price', 10, 2)->default(0);
            $table->decimal('selling_price', 10, 2)->default(0);
            $table->integer('quantity')->default(0);
            $table->string('rack', 100)->default('Rack A-1');
            $table->string('shelf', 100)->default('Shelf 1');
            $table->string('location', 220)->default('Rack A-1, Shelf 1');
            $table->enum('status', PharmacyConstants::BATCH_STATUS_LIST)->default('In Stock')->index();
            $table->string('supplier')->default('');
            $table->foreignId('created_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->unique(['medicine_id', 'batch_number'], 'batches_medicine_batch_number_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
