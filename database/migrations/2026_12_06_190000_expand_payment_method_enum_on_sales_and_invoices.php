<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE sales MODIFY COLUMN payment_method ENUM('Cash', 'Card', 'JazzCash', 'EasyPaisa', 'Bank Transfer') NOT NULL DEFAULT 'Cash'");
        DB::statement("ALTER TABLE invoices MODIFY COLUMN payment_method ENUM('Cash', 'Card', 'JazzCash', 'EasyPaisa', 'Bank Transfer') NOT NULL DEFAULT 'Cash'");
    }

    public function down(): void
    {
        DB::statement("UPDATE sales SET payment_method = 'Card' WHERE payment_method IN ('JazzCash', 'EasyPaisa', 'Bank Transfer')");
        DB::statement("UPDATE invoices SET payment_method = 'Card' WHERE payment_method IN ('JazzCash', 'EasyPaisa', 'Bank Transfer')");
        DB::statement("ALTER TABLE sales MODIFY COLUMN payment_method ENUM('Cash', 'Card') NOT NULL DEFAULT 'Cash'");
        DB::statement("ALTER TABLE invoices MODIFY COLUMN payment_method ENUM('Cash', 'Card') NOT NULL DEFAULT 'Cash'");
    }
};
