<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            if (! Schema::hasColumn('employees', 'two_factor_enabled')) {
                $table->boolean('two_factor_enabled')->default(false)->after('sidebar_collapsed');
            }
            if (! Schema::hasColumn('employees', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('two_factor_enabled');
            }
            if (! Schema::hasColumn('employees', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('email_verified_at');
            }
            if (! Schema::hasColumn('employees', 'last_login_ip')) {
                $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            }
            if (! Schema::hasColumn('employees', 'failed_login_attempts')) {
                $table->unsignedTinyInteger('failed_login_attempts')->default(0)->after('last_login_ip');
            }
            if (! Schema::hasColumn('employees', 'locked_until')) {
                $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            }
        });

        if (! Schema::hasTable('login_verifications')) {
            Schema::create('login_verifications', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('employee_id')
                    ->constrained('employees')
                    ->cascadeOnDelete();
                $table->string('token', 64)->unique();
                $table->string('code_hash');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamp('expires_at');
                $table->timestamp('verified_at')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['employee_id', 'expires_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('login_verifications');

        Schema::table('employees', function (Blueprint $table): void {
            $cols = [
                'two_factor_enabled',
                'email_verified_at',
                'last_login_at',
                'last_login_ip',
                'failed_login_attempts',
                'locked_until',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('employees', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
