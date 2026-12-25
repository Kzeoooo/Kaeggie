<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'trade_in_image_path')) {
            return;
        }

        $publicDisk = Storage::disk('public');
        $localDisk = Storage::disk('local');

        DB::table('orders')
            ->whereNotNull('trade_in_image_path')
            ->where('trade_in_image_path', '!=', '')
            ->orderBy('id')
            ->chunkById(100, function ($orders) use ($publicDisk, $localDisk) {
                foreach ($orders as $order) {
                    $path = ltrim(str_replace('\\', '/', (string) $order->trade_in_image_path), '/');
                    if ($path === '' || str_contains($path, '..')) {
                        continue;
                    }

                    // Already migrated to private disk.
                    if ($localDisk->exists($path)) {
                        continue;
                    }

                    if (! $publicDisk->exists($path)) {
                        continue;
                    }

                    try {
                        $contents = $publicDisk->get($path);
                        $copied = $localDisk->put($path, $contents);
                        if ($copied && $localDisk->exists($path)) {
                            $publicDisk->delete($path);
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Failed migrating trade-in image to private disk', [
                            'order_id' => $order->id,
                            'path' => $path,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Intentionally left non-destructive so private files are not re-exposed publicly.
    }
};
