<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShippingRateController extends Controller
{
    public function index(): View
    {
        $provinces = config('shipping.provinces', []);
        $rates = ShippingRate::query()
            ->orderBy('province')
            ->orderBy('service')
            ->orderByRaw('CASE WHEN city_keyword IS NULL THEN 0 ELSE 1 END')
            ->orderBy('city_keyword')
            ->get();

        $ratesByProvince = $rates->groupBy('province');
        $activeProvinces = $rates
            ->filter(fn (ShippingRate $r) => $r->is_active && $r->rate_per_kg !== null && $r->rate_per_kg > 0)
            ->pluck('province')
            ->unique()
            ->values()
            ->all();

        $missingProvincesCount = count(array_diff($provinces, $activeProvinces));

        return view('admin.shipping.rates', compact(
            'provinces',
            'ratesByProvince',
            'missingProvincesCount'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $provinces = config('shipping.provinces', []);

        $validated = $request->validate([
            'courier' => ['nullable', 'string', 'max:32'],
            'service' => ['required', 'string', 'max:32'],
            'province' => ['required', 'string', Rule::in($provinces)],
            'city_keyword' => ['nullable', 'string', 'max:100'],
            'rate_per_kg' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'etd_min_days' => ['nullable', 'integer', 'min:1', 'max:60'],
            'etd_max_days' => ['nullable', 'integer', 'min:1', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        ShippingRate::create([
            'courier' => $validated['courier'] ?? 'JNE',
            'service' => $validated['service'],
            'province' => $validated['province'],
            'city_keyword' => $validated['city_keyword'] ?? null,
            'rate_per_kg' => $validated['rate_per_kg'] ?? null,
            'etd_min_days' => $validated['etd_min_days'] ?? null,
            'etd_max_days' => $validated['etd_max_days'] ?? null,
            'is_active' => $request->boolean('is_active') && ! empty($validated['rate_per_kg']),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.shipping.rates.index')
            ->with('success', 'Tarif pengiriman berhasil ditambahkan.');
    }

    public function update(Request $request, ShippingRate $shippingRate): RedirectResponse
    {
        $provinces = config('shipping.provinces', []);

        $validated = $request->validate([
            'courier' => ['nullable', 'string', 'max:32'],
            'service' => ['required', 'string', 'max:32'],
            'province' => ['required', 'string', Rule::in($provinces)],
            'city_keyword' => ['nullable', 'string', 'max:100'],
            'rate_per_kg' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'etd_min_days' => ['nullable', 'integer', 'min:1', 'max:60'],
            'etd_max_days' => ['nullable', 'integer', 'min:1', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $shippingRate->update([
            'courier' => $validated['courier'] ?? $shippingRate->courier,
            'service' => $validated['service'],
            'province' => $validated['province'],
            'city_keyword' => $validated['city_keyword'] ?? null,
            'rate_per_kg' => $validated['rate_per_kg'] ?? null,
            'etd_min_days' => $validated['etd_min_days'] ?? null,
            'etd_max_days' => $validated['etd_max_days'] ?? null,
            'is_active' => $request->boolean('is_active') && ! empty($validated['rate_per_kg']),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.shipping.rates.index')
            ->with('success', 'Tarif pengiriman berhasil diperbarui.');
    }

    public function destroy(ShippingRate $shippingRate): RedirectResponse
    {
        $shippingRate->delete();

        return redirect()
            ->route('admin.shipping.rates.index')
            ->with('success', 'Baris tarif berhasil dihapus.');
    }

    public function seedProvinces(): RedirectResponse
    {
        $provinces = config('shipping.provinces', []);
        $created = 0;

        foreach ($provinces as $province) {
            $exists = ShippingRate::query()
                ->where('courier', 'JNE')
                ->where('service', 'REG')
                ->where('province', $province)
                ->whereNull('city_keyword')
                ->exists();

            if (! $exists) {
                ShippingRate::create([
                    'courier' => 'JNE',
                    'service' => 'REG',
                    'province' => $province,
                    'city_keyword' => null,
                    'rate_per_kg' => null,
                    'is_active' => false,
                ]);
                $created++;
            }
        }

        return redirect()
            ->route('admin.shipping.rates.index')
            ->with('success', "{$created} baris provinsi kosong berhasil dibuat.");
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'csv_file.required' => 'Pilih berkas CSV terlebih dahulu.',
            'csv_file.mimes' => 'Berkas harus berformat CSV.',
            'csv_file.max' => 'Ukuran berkas CSV maksimal 2 MB.',
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return redirect()->back()->withErrors('Gagal membaca berkas CSV.');
        }

        $expectedHeader = ['courier', 'service', 'province', 'city_keyword', 'rate_per_kg', 'etd_min_days', 'etd_max_days', 'is_active'];
        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);

            return redirect()->back()->withErrors('Berkas CSV kosong atau tidak memiliki header.');
        }

        $normalizedHeader = array_map(fn ($col) => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $col))), $header);
        if ($normalizedHeader !== $expectedHeader) {
            fclose($handle);

            return redirect()->back()->withErrors(
                'Header CSV harus: ' . implode(', ', $expectedHeader)
            );
        }

        $provincesByLower = [];
        foreach (config('shipping.provinces', []) as $p) {
            $provincesByLower[mb_strtolower(trim($p))] = $p;
        }

        $parsedRows = [];
        $rowErrors = [];
        $rowNum = 1;

        while (($cols = fgetcsv($handle)) !== false) {
            $rowNum++;
            if ($cols === [null] || count(array_filter($cols, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            if (count($cols) < 8) {
                $rowErrors[] = "Baris {$rowNum}: jumlah kolom kurang dari 8.";
                continue;
            }

            $courier = strtoupper(trim((string) $cols[0])) ?: 'JNE';
            $service = strtoupper(trim((string) $cols[1])) ?: 'REG';
            $rawProvince = trim((string) $cols[2]);
            $canonicalProvince = $provincesByLower[mb_strtolower($rawProvince)] ?? null;
            if (! $canonicalProvince) {
                $rowErrors[] = "Baris {$rowNum}: provinsi '{$rawProvince}' tidak dikenali.";
            }

            $cityKeyword = trim((string) $cols[3]);
            $cityKeyword = $cityKeyword !== '' ? mb_strtolower($cityKeyword) : null;

            $rawRate = trim((string) $cols[4]);
            $ratePerKg = null;
            if ($rawRate !== '') {
                if (! ctype_digit($rawRate) || (int) $rawRate < 1) {
                    $rowErrors[] = "Baris {$rowNum}: rate_per_kg harus bilangan bulat positif atau kosong.";
                } else {
                    $ratePerKg = (int) $rawRate;
                }
            }

            $rawMin = trim((string) $cols[5]);
            $etdMin = null;
            if ($rawMin !== '') {
                if (! ctype_digit($rawMin) || (int) $rawMin < 1) {
                    $rowErrors[] = "Baris {$rowNum}: etd_min_days harus bilangan bulat positif atau kosong.";
                } else {
                    $etdMin = (int) $rawMin;
                }
            }

            $rawMax = trim((string) $cols[6]);
            $etdMax = null;
            if ($rawMax !== '') {
                if (! ctype_digit($rawMax) || (int) $rawMax < 1) {
                    $rowErrors[] = "Baris {$rowNum}: etd_max_days harus bilangan bulat positif atau kosong.";
                } else {
                    $etdMax = (int) $rawMax;
                }
            }

            if ($etdMin !== null && $etdMax !== null && $etdMax < $etdMin) {
                $rowErrors[] = "Baris {$rowNum}: etd_max_days tidak boleh lebih kecil dari etd_min_days.";
            }

            $isActive = filter_var(trim((string) $cols[7]), FILTER_VALIDATE_BOOLEAN);
            if ($isActive && $ratePerKg === null) {
                $rowErrors[] = "Baris {$rowNum}: tarif aktif wajib memiliki rate_per_kg.";
            }

            $parsedRows[] = [
                'courier' => $courier,
                'service' => $service,
                'province' => $canonicalProvince,
                'city_keyword' => $cityKeyword,
                'rate_per_kg' => $ratePerKg,
                'etd_min_days' => $etdMin,
                'etd_max_days' => $etdMax,
                'is_active' => $isActive,
            ];
        }

        fclose($handle);

        if (! empty($rowErrors)) {
            return redirect()->back()->withErrors($rowErrors);
        }

        DB::transaction(function () use ($parsedRows) {
            foreach ($parsedRows as $row) {
                $query = ShippingRate::query()
                    ->where('courier', $row['courier'])
                    ->where('service', $row['service'])
                    ->where('province', $row['province']);

                if ($row['city_keyword'] === null) {
                    $query->whereNull('city_keyword');
                } else {
                    $query->whereRaw('LOWER(city_keyword) = ?', [$row['city_keyword']]);
                }

                $existing = $query->first();
                if ($existing) {
                    $existing->update($row);
                } else {
                    ShippingRate::create($row);
                }
            }
        });

        return redirect()
            ->route('admin.shipping.rates.index')
            ->with('success', count($parsedRows) . ' baris tarif berhasil diimpor.');
    }

    public function export(): StreamedResponse
    {
        $rates = ShippingRate::query()
            ->orderBy('province')
            ->orderBy('service')
            ->orderBy('city_keyword')
            ->get();

        return response()->streamDownload(function () use ($rates) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['courier', 'service', 'province', 'city_keyword', 'rate_per_kg', 'etd_min_days', 'etd_max_days', 'is_active']);
            foreach ($rates as $rate) {
                fputcsv($out, [
                    $rate->courier,
                    $rate->service,
                    $rate->province,
                    $rate->city_keyword ?? '',
                    $rate->rate_per_kg ?? '',
                    $rate->etd_min_days ?? '',
                    $rate->etd_max_days ?? '',
                    $rate->is_active ? '1' : '0',
                ]);
            }
            fclose($out);
        }, 'shipping-rates.csv', ['Content-Type' => 'text/csv']);
    }

    public function template(): StreamedResponse
    {
        $provinces = config('shipping.provinces', []);

        return response()->streamDownload(function () use ($provinces) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['courier', 'service', 'province', 'city_keyword', 'rate_per_kg', 'etd_min_days', 'etd_max_days', 'is_active']);
            foreach ($provinces as $province) {
                fputcsv($out, ['JNE', 'REG', $province, '', '', '', '', '0']);
            }
            fclose($out);
        }, 'shipping-rates-template.csv', ['Content-Type' => 'text/csv']);
    }
}
