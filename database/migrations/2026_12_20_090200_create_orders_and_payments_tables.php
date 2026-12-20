<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email', 191)->index();
            $table->string('status', 32)->default('pending')->index();
            $table->string('payment_status', 32)->default('pending')->index();
            $table->string('fulfilment_status', 32)->default('unfulfilled')->index();
            $table->char('currency', 3)->default('GBP');
            $table->unsignedInteger('subtotal_pence');
            $table->unsignedInteger('discount_pence')->default(0);
            $table->unsignedInteger('shipping_pence')->default(0);
            $table->unsignedInteger('tax_pence')->default(0);
            $table->unsignedInteger('total_pence');
            $table->string('coupon_code', 64)->nullable();
            $table->string('shipping_method_name', 120)->nullable();
            $table->text('customer_note')->nullable();
            $table->timestamp('placed_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->boolean('marketing_consent')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->string('name', 191);
            $table->string('variant_label', 191)->nullable();
            $table->string('sku', 100)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_price_pence');
            $table->unsignedInteger('discount_pence')->default(0);
            $table->unsignedInteger('tax_rate_bps')->default(2000);
            $table->unsignedInteger('tax_pence')->default(0);
            $table->unsignedInteger('total_pence');
            $table->timestamps();
        });

        Schema::create('order_addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('type', 24);
            $table->string('full_name', 191);
            $table->string('line_1', 191);
            $table->string('line_2', 191)->nullable();
            $table->string('city', 120);
            $table->string('county', 120)->nullable();
            $table->string('postcode', 16);
            $table->char('country_code', 2)->default('GB');
            $table->string('phone', 32)->nullable();
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('notified_customer')->default(false);
            $table->timestamps();
        });

        Schema::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('carrier', 120);
            $table->string('tracking_number', 120)->nullable();
            $table->string('tracking_url', 255)->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shipment_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('provider', 32)->default('stripe');
            $table->string('provider_payment_id', 191)->unique();
            $table->string('method', 64)->nullable();
            $table->string('status', 32)->default('pending');
            $table->unsignedInteger('amount_pence');
            $table->char('currency', 3)->default('GBP');
            $table->json('raw_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedBigInteger('return_id')->nullable()->index();
            $table->unsignedInteger('amount_pence');
            $table->string('reason', 255)->nullable();
            $table->string('provider_refund_id', 191)->nullable();
            $table->string('status', 32)->default('succeeded');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->string('number', 32)->unique();
            $table->timestamp('issued_at');
            $table->timestamps();
        });

        Schema::create('webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 32)->default('stripe');
            $table->string('event_id', 191)->unique();
            $table->string('type', 120);
            $table->json('payload')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('shipment_items');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_addresses');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
