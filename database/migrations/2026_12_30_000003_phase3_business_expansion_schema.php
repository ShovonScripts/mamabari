<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('brands')) {
            Schema::create('brands', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 191);
                $table->string('slug', 191)->unique();
                $table->string('logo', 255)->nullable();
                $table->text('description')->nullable();
                $table->string('country_of_origin', 120)->nullable();
                $table->string('website_url', 255)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->boolean('is_featured')->default(false)->index();
                $table->integer('sort_order')->default(0);
                $table->string('meta_title', 191)->nullable();
                $table->string('meta_description', 320)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('warehouses')) {
            Schema::create('warehouses', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 191);
                $table->string('code', 40)->unique();
                $table->string('address_line_1', 191)->nullable();
                $table->string('city', 120)->nullable();
                $table->string('postcode', 16)->nullable();
                $table->string('country', 80)->default('United Kingdom');
                $table->boolean('is_default')->default(false)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 191);
                $table->string('company_name', 191)->nullable();
                $table->string('contact_person', 191)->nullable();
                $table->string('email', 191)->nullable();
                $table->string('phone', 40)->nullable();
                $table->text('address')->nullable();
                $table->string('country', 80)->default('United Kingdom');
                $table->string('postcode', 16)->nullable();
                $table->string('reference_code', 64)->nullable()->unique();
                $table->string('payment_terms', 120)->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table): void {
                $table->id();
                $table->string('number', 32)->unique();
                $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
                $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 32)->default('draft')->index();
                $table->unsignedInteger('total_cost_pence')->default(0);
                $table->date('expected_delivery_date')->nullable();
                $table->string('supplier_invoice_ref', 120)->nullable();
                $table->string('invoice_path', 255)->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('purchase_order_items')) {
            Schema::create('purchase_order_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
                $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
                $table->unsignedInteger('ordered_quantity');
                $table->unsignedInteger('received_quantity')->default(0);
                $table->unsignedInteger('unit_cost_pence');
                $table->unsignedInteger('line_total_pence');
                $table->string('batch_number', 100)->nullable();
                $table->date('best_before_date')->nullable();
                $table->date('use_by_date')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('blog_posts')) {
            Schema::create('blog_posts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title', 191);
                $table->string('slug', 191)->unique();
                $table->string('category', 80)->default('Grocery Guides')->index();
                $table->json('tags')->nullable();
                $table->text('excerpt')->nullable();
                $table->longText('content');
                $table->string('featured_image', 255)->nullable();
                $table->string('og_image', 255)->nullable();
                $table->string('status', 24)->default('draft')->index();
                $table->timestamp('published_at')->nullable()->index();
                $table->string('meta_title', 191)->nullable();
                $table->string('meta_description', 320)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'brand_id')) {
                $table->foreignId('brand_id')->nullable()->after('category_id')->constrained('brands')->nullOnDelete();
            }
            if (! Schema::hasColumn('products', 'cost_price_pence')) {
                $table->unsignedInteger('cost_price_pence')->nullable()->after('compare_at_price_pence');
            }
        });

        Schema::table('product_batches', function (Blueprint $table): void {
            if (! Schema::hasColumn('product_batches', 'warehouse_id')) {
                $table->foreignId('warehouse_id')->nullable()->after('variant_id')->constrained('warehouses')->nullOnDelete();
            }
        });

        Schema::table('inventory_movements', function (Blueprint $table): void {
            if (! Schema::hasColumn('inventory_movements', 'warehouse_id')) {
                $table->foreignId('warehouse_id')->nullable()->after('variant_id')->constrained('warehouses')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table): void {
            if (Schema::hasColumn('inventory_movements', 'warehouse_id')) {
                $table->dropConstrainedForeignId('warehouse_id');
            }
        });

        Schema::table('product_batches', function (Blueprint $table): void {
            if (Schema::hasColumn('product_batches', 'warehouse_id')) {
                $table->dropConstrainedForeignId('warehouse_id');
            }
        });

        Schema::table('products', function (Blueprint $table): void {
            if (Schema::hasColumn('products', 'brand_id')) {
                $table->dropConstrainedForeignId('brand_id');
            }
            if (Schema::hasColumn('products', 'cost_price_pence')) {
                $table->dropColumn('cost_price_pence');
            }
        });

        Schema::dropIfExists('blog_posts');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('warehouses');
        Schema::dropIfExists('brands');
    }
};
