<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'shipping_rate_id')) {
                $table->dropConstrainedForeignId('shipping_rate_id');
            }
            if (Schema::hasColumn('orders', 'shipping_rate_per_kg')) {
                $table->dropColumn('shipping_rate_per_kg');
            }
        });

        Schema::dropIfExists('shipping_rates');

        Schema::table('shipping_settings', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                'use_volumetric',
                'volumetric_divisor',
                'rounding_tolerance_g',
                'min_chargeable_kg',
                'max_chargeable_kg',
            ], fn (string $col) => Schema::hasColumn('shipping_settings', $col)));

            if (! empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }

    public function down(): void
    {
        Schema::create('shipping_rates', function (Blueprint $table) {
            $table->id();
            $table->string('courier', 32)->default('JNE');
            $table->string('service', 32)->default('REG');
            $table->string('province', 100);
            $table->string('city_keyword', 100)->nullable();
            $table->unsignedInteger('rate_per_kg')->nullable();
            $table->unsignedSmallInteger('etd_min_days')->nullable();
            $table->unsignedSmallInteger('etd_max_days')->nullable();
            $table->boolean('is_active')->default(false);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['courier', 'service', 'province', 'city_keyword'], 'shipping_rates_unique_route');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('shipping_rate_id')
                ->nullable()
                ->after('shipping_city')
                ->constrained('shipping_rates')
                ->nullOnDelete();
            $table->unsignedInteger('shipping_rate_per_kg')->nullable()->after('shipping_service');
        });

        Schema::table('shipping_settings', function (Blueprint $table) {
            $table->boolean('use_volumetric')->default(false);
            $table->unsignedInteger('volumetric_divisor')->default(6000);
            $table->unsignedInteger('rounding_tolerance_g')->default(0);
            $table->unsignedSmallInteger('min_chargeable_kg')->default(1);
            $table->unsignedSmallInteger('max_chargeable_kg')->default(100);
        });
    }
};
