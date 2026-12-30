<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'is_food_product')) {
                $table->boolean('is_food_product')->default(false)->index()->after('is_featured');
            }
            if (! Schema::hasColumn('products', 'ingredients')) {
                $table->text('ingredients')->nullable()->after('description');
            }
            if (! Schema::hasColumn('products', 'country_of_origin')) {
                $table->string('country_of_origin', 120)->nullable()->after('brand');
            }
            if (! Schema::hasColumn('products', 'manufacturer')) {
                $table->string('manufacturer', 191)->nullable()->after('country_of_origin');
            }
            if (! Schema::hasColumn('products', 'storage_instructions')) {
                $table->text('storage_instructions')->nullable()->after('ingredients');
            }
            if (! Schema::hasColumn('products', 'preparation_instructions')) {
                $table->text('preparation_instructions')->nullable()->after('storage_instructions');
            }
            if (! Schema::hasColumn('products', 'nutritional_info')) {
                $table->text('nutritional_info')->nullable()->after('preparation_instructions');
            }
            if (! Schema::hasColumn('products', 'net_weight')) {
                $table->string('net_weight', 64)->nullable()->after('weight_grams');
            }
            if (! Schema::hasColumn('products', 'allergens')) {
                $table->json('allergens')->nullable()->after('nutritional_info');
            }
        });

        if (! Schema::hasTable('product_batches')) {
            Schema::create('product_batches', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
                $table->string('batch_number', 100)->index();
                $table->date('manufacturing_date')->nullable();
                $table->date('best_before_date')->nullable()->index();
                $table->date('use_by_date')->nullable()->index();
                $table->integer('quantity')->default(0);
                $table->string('status', 24)->default('active')->index();
                $table->string('storage_location', 120)->nullable();
                $table->timestamps();

                $table->unique(['product_id', 'batch_number']);
            });
        }

        Schema::table('size_guides', function (Blueprint $table): void {
            if (! Schema::hasColumn('size_guides', 'description')) {
                $table->text('description')->nullable()->after('slug');
            }
            if (! Schema::hasColumn('size_guides', 'measurement_unit')) {
                $table->string('measurement_unit', 16)->default('cm')->after('content');
            }
            if (! Schema::hasColumn('size_guides', 'is_active')) {
                $table->boolean('is_active')->default(true)->index()->after('measurement_unit');
            }
            if (! Schema::hasColumn('size_guides', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('is_active');
            }
        });

        Schema::table('contact_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('contact_messages', 'admin_notes')) {
                $table->text('admin_notes')->nullable()->after('status');
            }
            if (! Schema::hasColumn('contact_messages', 'reply_history')) {
                $table->json('reply_history')->nullable()->after('admin_notes');
            }
            if (! Schema::hasColumn('contact_messages', 'replied_at')) {
                $table->timestamp('replied_at')->nullable()->after('reply_history');
            }
        });

        Schema::table('webhook_events', function (Blueprint $table): void {
            if (! Schema::hasColumn('webhook_events', 'payment_reference')) {
                $table->string('payment_reference', 191)->nullable()->index()->after('type');
            }
            if (! Schema::hasColumn('webhook_events', 'status')) {
                $table->string('status', 24)->default('received')->index()->after('payment_reference');
            }
            if (! Schema::hasColumn('webhook_events', 'error_message')) {
                $table->text('error_message')->nullable()->after('payload');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_batches');

        Schema::table('products', function (Blueprint $table): void {
            $cols = array_filter([
                'is_food_product', 'ingredients', 'country_of_origin', 'manufacturer',
                'storage_instructions', 'preparation_instructions', 'nutritional_info',
                'net_weight', 'allergens',
            ], fn (string $c): bool => Schema::hasColumn('products', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('size_guides', function (Blueprint $table): void {
            $cols = array_filter([
                'description', 'measurement_unit', 'is_active', 'sort_order',
            ], fn (string $c): bool => Schema::hasColumn('size_guides', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('contact_messages', function (Blueprint $table): void {
            $cols = array_filter([
                'admin_notes', 'reply_history', 'replied_at',
            ], fn (string $c): bool => Schema::hasColumn('contact_messages', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('webhook_events', function (Blueprint $table): void {
            $cols = array_filter([
                'payment_reference', 'status', 'error_message',
            ], fn (string $c): bool => Schema::hasColumn('webhook_events', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
