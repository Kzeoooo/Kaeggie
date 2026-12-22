<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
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
            $table->unsignedInteger('subtotal')->default(0)->after('number');
            $table->string('shipping_province')->nullable()->after('phone');
            $table->string('shipping_city')->nullable()->after('shipping_province');
            $table->foreignId('shipping_zone_id')->nullable()->after('shipping_city')->constrained('shipping_zones')->nullOnDelete();
            $table->string('shipping_courier')->nullable()->after('shipping_zone_id');
            $table->string('shipping_service')->nullable()->after('shipping_courier');
            $table->unsignedInteger('shipping_weight_g')->nullable()->after('shipping_service');
            $table->unsignedInteger('shipping_volumetric_g')->nullable()->after('shipping_weight_g');
            $table->unsignedSmallInteger('shipping_chargeable_kg')->nullable()->after('shipping_volumetric_g');
            $table->unsignedInteger('shipping_cost')->default(0)->after('shipping_chargeable_kg');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shipping_zone_id');
            $table->dropColumn([
                'subtotal',
                'shipping_province',
                'shipping_city',
                'shipping_courier',
                'shipping_service',
                'shipping_weight_g',
                'shipping_volumetric_g',
                'shipping_chargeable_kg',
                'shipping_cost',
            ]);
        });

        Schema::dropIfExists('shipping_zones');
    }
};
