<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 24)->default('shipping');
            $table->string('full_name', 191);
            $table->string('line_1', 191);
            $table->string('line_2', 191)->nullable();
            $table->string('city', 120);
            $table->string('county', 120)->nullable();
            $table->string('postcode', 16);
            $table->char('country_code', 2)->default('GB');
            $table->string('phone', 32)->nullable();
            $table->boolean('is_default_shipping')->default(false);
            $table->boolean('is_default_billing')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
