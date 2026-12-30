<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'admin_note')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->text('admin_note')->nullable()->after('customer_note');
            });
        }

        // Safely clean any orphaned return_id references before adding FK constraint
        DB::table('refunds')
            ->whereNotNull('return_id')
            ->whereNotIn('return_id', DB::table('order_returns')->select('id'))
            ->update(['return_id' => null]);

        Schema::table('refunds', function (Blueprint $table): void {
            $table->foreign('return_id')
                ->references('id')
                ->on('order_returns')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->dropForeign(['return_id']);
        });

        if (Schema::hasColumn('orders', 'admin_note')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropColumn('admin_note');
            });
        }
    }
};
