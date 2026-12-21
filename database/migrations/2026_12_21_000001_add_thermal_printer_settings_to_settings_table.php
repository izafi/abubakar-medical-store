<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'thermal_paper_width_mm')) {
                $table->unsignedSmallInteger('thermal_paper_width_mm')->default(80)->after('near_expiry_days');
            }
            if (! Schema::hasColumn('settings', 'thermal_bottom_feed_mm')) {
                $table->unsignedSmallInteger('thermal_bottom_feed_mm')->default(8)->after('thermal_paper_width_mm');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (Schema::hasColumn('settings', 'thermal_bottom_feed_mm')) {
                $table->dropColumn('thermal_bottom_feed_mm');
            }
            if (Schema::hasColumn('settings', 'thermal_paper_width_mm')) {
                $table->dropColumn('thermal_paper_width_mm');
            }
        });
    }
};
