<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type', 30); // pay1get3, trade_in, unit_promo
            $table->text('description')->nullable();
            $table->string('discount_type', 20)->nullable(); // fixed, percent
            $table->unsignedInteger('discount_value')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('promo_event_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promo_event_id')->constrained('promo_events')->cascadeOnDelete();
            $table->foreignId('size_preset_id')->constrained('size_presets')->cascadeOnDelete();
            $table->unsignedInteger('bundle_price');
            $table->timestamps();

            $table->unique(['promo_event_id', 'size_preset_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('promo_event_id')
                ->nullable()
                ->after('shipping_actual_cost')
                ->constrained('promo_events')
                ->nullOnDelete();
            $table->string('promo_event_name')->nullable()->after('promo_event_id');
            $table->string('promo_event_type', 30)->nullable()->after('promo_event_name');
            $table->unsignedInteger('discount_amount')->default(0)->after('promo_event_type');
            $table->string('trade_in_image_path')->nullable()->after('discount_amount');
            $table->string('trade_in_status', 20)->nullable()->after('trade_in_image_path');
            $table->text('trade_in_notes')->nullable()->after('trade_in_status');
            $table->text('motif_note')->nullable()->after('trade_in_notes');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_event_id');
            $table->dropColumn([
                'promo_event_name',
                'promo_event_type',
                'discount_amount',
                'trade_in_image_path',
                'trade_in_status',
                'trade_in_notes',
                'motif_note',
            ]);
        });

        Schema::dropIfExists('promo_event_prices');
        Schema::dropIfExists('promo_events');
    }
};
