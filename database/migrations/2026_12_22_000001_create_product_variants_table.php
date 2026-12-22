<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('name');
            $table->string('sku')->nullable()->unique();
            $table->string('image_path')->nullable();
            $table->unsignedInteger('price')->default(0);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('pack_weight_g')->nullable();
            $table->unsignedSmallInteger('pack_length_cm')->nullable();
            $table->unsignedSmallInteger('pack_width_cm')->nullable();
            $table->unsignedSmallInteger('pack_height_cm')->nullable();
            $table->unsignedSmallInteger('flat_width_cm')->nullable();
            $table->unsignedSmallInteger('flat_length_cm')->nullable();
            $table->string('age_recommendation')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['product_id', 'name']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('variant_id')
                ->nullable()
                ->after('product_id')
                ->constrained('product_variants')
                ->nullOnDelete();
            $table->string('product_name')->nullable()->after('variant_id');
            $table->string('variant_name')->nullable()->after('product_name');
            $table->unsignedInteger('unit_price')->default(0)->after('variant_name');
        });

        // Migrasi data produk lama -> varian "Standar"
        $now = now();
        $products = DB::table('products')->select('id', 'name', 'price', 'stock')->get();
        $variantMap = [];

        foreach ($products as $product) {
            $variantId = DB::table('product_variants')->insertGetId([
                'product_id' => $product->id,
                'name' => 'Standar',
                'sku' => null,
                'image_path' => null,
                'price' => (int) round((float) ($product->price ?? 0)),
                'stock' => max(0, (int) ($product->stock ?? 0)),
                'pack_weight_g' => null,
                'pack_length_cm' => null,
                'pack_width_cm' => null,
                'pack_height_cm' => null,
                'flat_width_cm' => null,
                'flat_length_cm' => null,
                'age_recommendation' => null,
                'sort_order' => 0,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $variantMap[$product->id] = [
                'variant_id' => $variantId,
                'product_name' => $product->name,
            ];
        }

        // Backfill order_items lama
        $orderItems = DB::table('order_items')->select('id', 'product_id', 'price')->get();
        foreach ($orderItems as $item) {
            $mapped = $variantMap[$item->product_id] ?? null;
            DB::table('order_items')
                ->where('id', $item->id)
                ->update([
                    'variant_id' => $mapped['variant_id'] ?? null,
                    'product_name' => $mapped['product_name'] ?? null,
                    'variant_name' => 'Standar',
                    'unit_price' => (int) round((float) ($item->price ?? 0)),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
            $table->dropColumn(['product_name', 'variant_name', 'unit_price']);
        });

        Schema::dropIfExists('product_variants');
    }
};
