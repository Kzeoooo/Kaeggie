<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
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

        Schema::create('shipping_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('use_volumetric')->default(false);
            $table->unsignedInteger('volumetric_divisor')->default(6000);
            $table->unsignedInteger('rounding_tolerance_g')->default(0);
            $table->unsignedSmallInteger('min_chargeable_kg')->default(1);
            $table->unsignedSmallInteger('max_chargeable_kg')->default(100);
            $table->unsignedInteger('handling_fee')->default(0);
            $table->unsignedInteger('free_shipping_min')->nullable();
            $table->timestamps();
        });

        DB::table('shipping_settings')->insert([
            'use_volumetric' => false,
            'volumetric_divisor' => max(1, (int) config('shipping.volumetric_divisor', 6000)),
            'rounding_tolerance_g' => 0,
            'min_chargeable_kg' => max(1, (int) config('shipping.min_chargeable_kg', 1)),
            'max_chargeable_kg' => max(1, (int) config('shipping.max_chargeable_kg', 100)),
            'handling_fee' => 0,
            'free_shipping_min' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shipping_zone_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('shipping_rate_id')
                ->nullable()
                ->after('shipping_city')
                ->constrained('shipping_rates')
                ->nullOnDelete();
            $table->unsignedInteger('shipping_rate_per_kg')->nullable()->after('shipping_service');
            $table->unsignedInteger('shipping_handling_fee')->default(0)->after('shipping_rate_per_kg');
            $table->string('shipping_etd', 50)->nullable()->after('shipping_handling_fee');
        });

        Schema::dropIfExists('shipping_zones');
    }

    public function down(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('courier')->default('JNE');
            $table->string('service')->default('REG');
            $table->unsignedInteger('rate_per_kg');
            $table->unsignedSmallInteger('etd_min_days')->default(1);
            $table->unsignedSmallInteger('etd_max_days')->default(2);
            $table->json('provinces');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shipping_rate_id');
            $table->dropColumn([
                'shipping_rate_per_kg',
                'shipping_handling_fee',
                'shipping_etd',
            ]);
            $table->foreignId('shipping_zone_id')
                ->nullable()
                ->after('shipping_city')
                ->constrained('shipping_zones')
                ->nullOnDelete();
        });

        Schema::dropIfExists('shipping_settings');
        Schema::dropIfExists('shipping_rates');
    }
};
