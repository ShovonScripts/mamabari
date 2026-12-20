<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->boolean('is_default')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('shipping_zone_postcodes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('zone_id')->constrained('shipping_zones')->cascadeOnDelete();
            $table->string('postcode_prefix', 12)->index();
            $table->timestamps();

            $table->unique(['zone_id', 'postcode_prefix']);
        });

        Schema::create('shipping_methods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('zone_id')->constrained('shipping_zones')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('provider', 32)->default('manual');
            $table->string('carrier_name', 120)->nullable();
            $table->unsignedTinyInteger('estimated_min_days')->default(3);
            $table->unsignedTinyInteger('estimated_max_days')->default(5);
            $table->unsignedInteger('free_shipping_threshold_pence')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('shipping_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('method_id')->constrained('shipping_methods')->cascadeOnDelete();
            $table->string('type', 24)->default('flat');
            $table->unsignedInteger('min_value')->default(0);
            $table->unsignedInteger('max_value')->nullable();
            $table->unsignedInteger('price_pence');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_rates');
        Schema::dropIfExists('shipping_methods');
        Schema::dropIfExists('shipping_zone_postcodes');
        Schema::dropIfExists('shipping_zones');
    }
};
