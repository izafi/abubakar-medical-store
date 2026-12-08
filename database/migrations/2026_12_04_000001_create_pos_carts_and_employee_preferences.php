<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('employees', 'sidebar_collapsed')) {
            Schema::table('employees', function (Blueprint $table): void {
                $table->boolean('sidebar_collapsed')->default(false)->after('status');
            });
        }

        if (! Schema::hasTable('pos_carts')) {
            Schema::create('pos_carts', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('employee_id')
                    ->unique()
                    ->constrained('employees')
                    ->cascadeOnDelete();
                $table->json('items');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_carts');

        if (Schema::hasColumn('employees', 'sidebar_collapsed')) {
            Schema::table('employees', function (Blueprint $table): void {
                $table->dropColumn('sidebar_collapsed');
            });
        }
    }
};
