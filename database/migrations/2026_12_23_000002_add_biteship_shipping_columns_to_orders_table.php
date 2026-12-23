<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'destination_area_id')) {
                $table->string('destination_area_id', 100)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('orders', 'destination_area_name')) {
                $table->string('destination_area_name')->nullable()->after('destination_area_id');
            }
            if (! Schema::hasColumn('orders', 'destination_postal_code')) {
                $table->string('destination_postal_code', 20)->nullable()->after('destination_area_name');
            }
            if (! Schema::hasColumn('orders', 'shipping_service_name')) {
                $table->string('shipping_service_name', 100)->nullable()->after('shipping_service');
            }
            if (! Schema::hasColumn('orders', 'tracking_number')) {
                $table->string('tracking_number', 100)->nullable()->after('shipping_cost');
            }
            if (! Schema::hasColumn('orders', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable()->after('tracking_number');
            }
            if (! Schema::hasColumn('orders', 'shipping_actual_cost')) {
                $table->unsignedInteger('shipping_actual_cost')->nullable()->after('shipped_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $cols = array_values(array_filter([
                'destination_area_id',
                'destination_area_name',
                'destination_postal_code',
                'shipping_service_name',
                'tracking_number',
                'shipped_at',
                'shipping_actual_cost',
            ], fn (string $c) => Schema::hasColumn('orders', $c)));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
