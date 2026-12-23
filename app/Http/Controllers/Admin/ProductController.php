<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SizePreset;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'variants'])->latest();

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . $request->q . '%');
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->paginate(15)->appends($request->only('q', 'category_id'));
        $categories = Category::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $sizePresets = SizePreset::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.products.create', compact('categories', 'sizePresets'));
    }

    public function store(ProductRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated) {
            $imagePath = null;
            if ($request->hasFile('image')) {
                $imagePath = $this->storeCompressedImage($request->file('image'), 'products');
            }

            $variantsData = $validated['variants'];
            $product = Product::create([
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']) . '-' . Str::random(6),
                'description' => $validated['description'] ?? null,
                'category_id' => $validated['category_id'] ?? null,
                'image' => $imagePath,
                'price' => (int) min(array_column($variantsData, 'price')),
                'stock' => (int) array_sum(array_column($variantsData, 'stock')),
            ]);

            $this->syncVariants($request, $product, $variantsData);
        });

        return redirect()->route('admin.products.index')->with('success', 'Product created');
    }

    public function edit(Product $product)
    {
        $product->load(['variants.sizePreset']);
        $categories = Category::orderBy('name')->get();
        $usedPresetIds = $product->variants->pluck('size_preset_id')->filter()->all();
        $sizePresets = SizePreset::where(function ($query) use ($usedPresetIds) {
            $query->where('is_active', true);
            if (! empty($usedPresetIds)) {
                $query->orWhereIn('id', $usedPresetIds);
            }
        })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.products.edit', compact('product', 'categories', 'sizePresets'));
    }

    public function update(ProductRequest $request, Product $product)
    {
        $validated = $request->validated();
        $notices = [];

        DB::transaction(function () use ($request, $product, $validated, &$notices) {
            $imagePath = $product->image;

            if ($request->boolean('remove_image') && $imagePath) {
                Storage::disk('public')->delete($imagePath);
                $imagePath = null;
            }

            if ($request->hasFile('image')) {
                if ($imagePath) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $this->storeCompressedImage($request->file('image'), 'products');
            }

            $variantsData = $validated['variants'];
            $product->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'category_id' => $validated['category_id'] ?? null,
                'image' => $imagePath,
                'price' => (int) min(array_column($variantsData, 'price')),
                'stock' => (int) array_sum(array_column($variantsData, 'stock')),
            ]);

            $notices = $this->syncVariants($request, $product, $variantsData);
        });

        $redirect = redirect()->route('admin.products.index')->with('success', 'Product updated');
        if (! empty($notices)) {
            $redirect->with('warning', implode(' ', $notices));
        }

        return $redirect;
    }

    public function destroy(Product $product)
    {
        $product->load('variants');

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        foreach ($product->variants as $variant) {
            if ($variant->image_path) {
                Storage::disk('public')->delete($variant->image_path);
            }
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted');
    }

    /**
     * Synchronize product variants and return any deactivation notices.
     *
     * @param array<int, array<string, mixed>> $variantsData
     * @return array<int, string>
     */
    private function syncVariants(Request $request, Product $product, array $variantsData): array
    {
        $notices = [];
        $submittedIds = [];

        foreach ($variantsData as $index => $row) {
            $variantId = ! empty($row['id']) ? (int) $row['id'] : null;
            $existing = $variantId
                ? $product->variants()->whereKey($variantId)->first()
                : null;

            $imagePath = $existing?->image_path;

            if (! empty($row['remove_image']) && $imagePath) {
                Storage::disk('public')->delete($imagePath);
                $imagePath = null;
            }

            if ($request->hasFile("variants.{$index}.image")) {
                if ($imagePath) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $this->storeCompressedImage($request->file("variants.{$index}.image"), 'product-variants');
            }

            $presetId = ! empty($row['size_preset_id']) ? (int) $row['size_preset_id'] : null;
            $preset = $presetId ? SizePreset::find($presetId) : null;

            if ($preset) {
                $payload = [
                    'size_preset_id' => $preset->id,
                    'custom_specs' => false,
                    'name' => $preset->code,
                    'sku' => ! empty($row['sku']) ? trim((string) $row['sku']) : null,
                    'image_path' => $imagePath,
                    'price' => (int) $row['price'],
                    'stock' => (int) $row['stock'],
                    'pack_weight_g' => null,
                    'pack_length_cm' => null,
                    'pack_width_cm' => null,
                    'pack_height_cm' => null,
                    'flat_width_cm' => null,
                    'flat_length_cm' => null,
                    'age_recommendation' => null,
                    'sort_order' => isset($row['sort_order']) && $row['sort_order'] !== '' ? (int) $row['sort_order'] : $index,
                    'is_active' => filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ];
            } else {
                $payload = [
                    'size_preset_id' => null,
                    'custom_specs' => true,
                    'name' => trim((string) ($row['name'] ?? '')),
                    'sku' => ! empty($row['sku']) ? trim((string) $row['sku']) : null,
                    'image_path' => $imagePath,
                    'price' => (int) $row['price'],
                    'stock' => (int) $row['stock'],
                    'pack_weight_g' => isset($row['pack_weight_g']) && $row['pack_weight_g'] !== '' ? (int) $row['pack_weight_g'] : null,
                    'pack_length_cm' => isset($row['pack_length_cm']) && $row['pack_length_cm'] !== '' ? (int) $row['pack_length_cm'] : null,
                    'pack_width_cm' => isset($row['pack_width_cm']) && $row['pack_width_cm'] !== '' ? (int) $row['pack_width_cm'] : null,
                    'pack_height_cm' => isset($row['pack_height_cm']) && $row['pack_height_cm'] !== '' ? (int) $row['pack_height_cm'] : null,
                    'flat_width_cm' => isset($row['flat_width_cm']) && $row['flat_width_cm'] !== '' ? (int) $row['flat_width_cm'] : null,
                    'flat_length_cm' => isset($row['flat_length_cm']) && $row['flat_length_cm'] !== '' ? (int) $row['flat_length_cm'] : null,
                    'age_recommendation' => ! empty($row['age_recommendation']) ? trim((string) $row['age_recommendation']) : null,
                    'sort_order' => isset($row['sort_order']) && $row['sort_order'] !== '' ? (int) $row['sort_order'] : $index,
                    'is_active' => filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ];
            }

            if ($existing) {
                $existing->update($payload);
                $submittedIds[] = $existing->id;
            } else {
                $created = $product->variants()->create($payload);
                $submittedIds[] = $created->id;
            }
        }

        $removedVariants = $product->variants()
            ->whereNotIn('id', $submittedIds)
            ->get();

        foreach ($removedVariants as $removed) {
            if ($removed->orderItems()->exists()) {
                $removed->update([
                    'is_active' => false,
                    'stock' => 0,
                ]);
                $notices[] = "Varian '{$removed->name}' sudah pernah dipesan sehingga dinonaktifkan (tidak dihapus permanen).";
            } else {
                if ($removed->image_path) {
                    Storage::disk('public')->delete($removed->image_path);
                }
                $removed->delete();
            }
        }

        return $notices;
    }

    /**
     * Resize (max width 1600px) and compress uploaded image using PHP GD.
     */
    private function storeCompressedImage(UploadedFile $file, string $directory): string
    {
        if (! extension_loaded('gd') || ! function_exists('imagecreatefromstring')) {
            Log::warning('Ekstensi GD tidak tersedia; foto disimpan tanpa kompresi.');

            return $file->store($directory, 'public');
        }

        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false) {
            Log::warning('Gagal membaca file unggahan untuk kompresi; menyimpan apa adanya.');

            return $file->store($directory, 'public');
        }

        $src = @imagecreatefromstring($raw);
        if (! $src) {
            Log::warning('GD gagal mem-parsing gambar; menyimpan apa adanya.');

            return $file->store($directory, 'public');
        }

        try {
            $width = imagesx($src);
            $height = imagesy($src);
            $target = $src;

            if ($width > 1600) {
                $newWidth = 1600;
                $newHeight = max(1, (int) round(($height / $width) * $newWidth));
                $resized = imagecreatetruecolor($newWidth, $newHeight);

                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);

                imagecopyresampled($resized, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                $target = $resized;
            } else {
                imagealphablending($target, false);
                imagesavealpha($target, true);
            }

            $mime = strtolower((string) $file->getMimeType());
            $useWebp = function_exists('imagewebp');
            $ext = $useWebp ? 'webp' : ($mime === 'image/png' ? 'png' : 'jpg');

            ob_start();
            if ($useWebp) {
                imagewebp($target, null, 82);
            } elseif ($mime === 'image/png') {
                imagepng($target, null, 6);
            } else {
                imagejpeg($target, null, 82);
            }
            $encoded = ob_get_clean();

            if ($target !== $src) {
                imagedestroy($target);
            }

            if ($encoded === false || $encoded === '') {
                Log::warning('Gagal mengenkode gambar terkompresi; menyimpan apa adanya.');

                return $file->store($directory, 'public');
            }

            $path = trim($directory, '/') . '/' . Str::random(40) . '.' . $ext;
            Storage::disk('public')->put($path, $encoded);

            return $path;
        } finally {
            imagedestroy($src);
        }
    }
}
