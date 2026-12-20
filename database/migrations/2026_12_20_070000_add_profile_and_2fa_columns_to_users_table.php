<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 32)->nullable()->after('email');
            $table->boolean('marketing_opt_in')->default(false)->after('password');
            $table->timestamp('marketing_opt_in_at')->nullable()->after('marketing_opt_in');
            $table->timestamp('last_login_at')->nullable()->after('marketing_opt_in_at');
            $table->boolean('is_active')->default(true)->after('last_login_at');
            $table->text('app_authentication_secret')->nullable()->after('remember_token');
            $table->text('app_authentication_recovery_codes')->nullable()->after('app_authentication_secret');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'phone',
                'marketing_opt_in',
                'marketing_opt_in_at',
                'last_login_at',
                'is_active',
                'app_authentication_secret',
                'app_authentication_recovery_codes',
            ]);
        });
    }
};
