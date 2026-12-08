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
        Schema::create('stock_histories', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('stock_history_id', 80)->unique();
            $table->string('medicine_id', 64)->index();
            $table->string('batch_id', 64)->index();
            $table->integer('previous_quantity');
            $table->integer('changed_quantity');
            $table->integer('new_quantity');
            $table->string('action_type', 50)->index();
            $table->string('employee_id', 100)->default('STAFF-01')->index();
            $table->string('employee_name', 150)->default('Staff Pharmacist');
            $table->string('reason', 500)->default('');
            $table->dateTime('date_time')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_histories');
    }
};
