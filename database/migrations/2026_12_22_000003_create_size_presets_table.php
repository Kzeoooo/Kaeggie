<?php

use Database\Seeders\SizePresetSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('size_presets', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedSmallInteger('flat_width_cm')->nullable();
            $table->unsignedSmallInteger('flat_length_cm')->nullable();
            $table->string('age_recommendation')->nullable();
            $table->unsignedInteger('pack_weight_g')->nullable();
            $table->unsignedSmallInteger('pack_length_cm')->nullable();
            $table->unsignedSmallInteger('pack_width_cm')->nullable();
            $table->unsignedSmallInteger('pack_height_cm')->nullable();
            $table->boolean('is_provisional')->default(true);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->foreignId('size_preset_id')
                ->nullable()
                ->after('product_id')
                ->constrained('size_presets')
                ->nullOnDelete();
            $table->boolean('custom_specs')
                ->default(false)
                ->after('size_preset_id');
        });

        (new SizePresetSeeder())->run();

        $presetsByCode = DB::table('size_presets')
            ->get(['id', 'code'])
            ->mapWithKeys(fn ($row) => [mb_strtolower(trim((string) $row->code)) => $row->id]);

        DB::table('product_variants')
            ->orderBy('id')
            ->chunkById(100, function ($variants) use ($presetsByCode) {
                foreach ($variants as $variant) {
                    if ($variant->pack_weight_g !== null) {
                        DB::table('product_variants')
                            ->where('id', $variant->id)
                            ->update(['custom_specs' => true]);
                        continue;
                    }

                    $normalizedName = mb_strtolower(trim((string) $variant->name));
                    $presetId = $presetsByCode->get($normalizedName);

                    if ($presetId !== null) {
                        DB::table('product_variants')
                            ->where('id', $variant->id)
                            ->update([
                                'size_preset_id' => $presetId,
                                'custom_specs' => false,
                            ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('size_preset_id');
            $table->dropColumn('custom_specs');
        });

        Schema::dropIfExists('size_presets');
    }
};
