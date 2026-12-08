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
        Schema::create('medicines', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('medicine_id', 64)->unique();
            $table->string('name')->index();
            $table->string('generic_name')->index();
            $table->string('brand')->default('');
            $table->string('formula')->default('');
            $table->string('strength', 100);
            $table->enum('type', PharmacyConstants::MEDICINE_TYPES)->default('Tablet')->index();
            $table->string('category', 150)->default('General')->index();
            $table->text('usage')->nullable();
            $table->string('manufacturer')->default('');
            $table->boolean('is_active')->default(true)->index();
            $table->decimal('selling_price', 10, 2)->default(0);
            $table->decimal('purchase_price', 10, 2)->default(0);
            $table->string('rack', 100)->default('Rack A-1');
            $table->string('shelf', 100)->default('Shelf 1');
            $table->unsignedInteger('min_stock_alert')->default(15);
            $table->foreignId('created_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->fullText(
                ['name', 'generic_name', 'brand', 'formula', 'category'],
                'medicines_catalog_fulltext'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicines');
    }
};
