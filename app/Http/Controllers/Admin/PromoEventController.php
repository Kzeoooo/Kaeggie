<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PromoEventRequest;
use App\Models\PromoEvent;
use App\Models\PromoEventPrice;
use App\Models\SizePreset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PromoEventController extends Controller
{
    public function index()
    {
        $events = PromoEvent::with('prices.sizePreset')
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(15);

        return view('admin.promo-events.index', compact('events'));
    }

    public function create()
    {
        $sizePresets = SizePreset::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $promoEvent = new PromoEvent([
            'type' => PromoEvent::TYPE_PAY1GET3,
            'discount_type' => 'fixed',
            'is_active' => false,
            'sort_order' => 0,
        ]);

        return view('admin.promo-events.create', compact('promoEvent', 'sizePresets'));
    }

    public function store(PromoEventRequest $request)
    {
        $data = $request->validated();

        $event = DB::transaction(function () use ($request, $data) {
            $baseSlug = Str::slug($data['name']) ?: 'event';
            $slug = $baseSlug;
            $counter = 2;
            while (PromoEvent::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            $event = PromoEvent::create([
                'name' => $data['name'],
                'slug' => $slug,
                'type' => $data['type'],
                'description' => $data['description'] ?? null,
                'discount_type' => $data['type'] === PromoEvent::TYPE_PAY1GET3 ? null : ($data['discount_type'] ?? null),
                'discount_value' => $data['type'] === PromoEvent::TYPE_PAY1GET3 ? null : ($data['discount_value'] ?? null),
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'is_active' => $request->boolean('is_active'),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $this->syncPrices($event, $data['prices'] ?? []);

            return $event;
        });

        return redirect()->route('admin.promo-events.index')
            ->with('success', "Event \"{$event->name}\" berhasil dibuat.");
    }

    public function edit(PromoEvent $promoEvent)
    {
        $promoEvent->load('prices');
        $sizePresets = SizePreset::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.promo-events.edit', compact('promoEvent', 'sizePresets'));
    }

    public function update(PromoEventRequest $request, PromoEvent $promoEvent)
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $promoEvent, $data) {
            $promoEvent->update([
                'name' => $data['name'],
                'type' => $data['type'],
                'description' => $data['description'] ?? null,
                'discount_type' => $data['type'] === PromoEvent::TYPE_PAY1GET3 ? null : ($data['discount_type'] ?? null),
                'discount_value' => $data['type'] === PromoEvent::TYPE_PAY1GET3 ? null : ($data['discount_value'] ?? null),
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'is_active' => $request->boolean('is_active'),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            if ($data['type'] === PromoEvent::TYPE_PAY1GET3) {
                $this->syncPrices($promoEvent, $data['prices'] ?? []);
            } else {
                $promoEvent->prices()->delete();
            }
        });

        return redirect()->route('admin.promo-events.index')
            ->with('success', "Event \"{$promoEvent->name}\" berhasil diperbarui.");
    }

    public function toggle(PromoEvent $promoEvent)
    {
        $promoEvent->update([
            'is_active' => ! $promoEvent->is_active,
        ]);

        $status = $promoEvent->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Event \"{$promoEvent->name}\" berhasil {$status}.");
    }

    public function destroy(PromoEvent $promoEvent)
    {
        if ($promoEvent->orders()->exists()) {
            $promoEvent->update(['is_active' => false]);

            return back()->with('success', "Event \"{$promoEvent->name}\" sudah pernah dipakai di pesanan, jadi dinonaktifkan (tidak dihapus).");
        }

        $name = $promoEvent->name;
        $promoEvent->delete();

        return redirect()->route('admin.promo-events.index')
            ->with('success', "Event \"{$name}\" berhasil dihapus.");
    }

    /**
     * @param array<int|string, int|string|null> $prices
     */
    private function syncPrices(PromoEvent $event, array $prices): void
    {
        $validPresetIds = SizePreset::pluck('id')->all();
        $keptPresetIds = [];

        foreach ($prices as $presetId => $rawPrice) {
            $presetId = (int) $presetId;
            if (! in_array($presetId, $validPresetIds, true)) {
                continue;
            }
            if ($rawPrice === null || $rawPrice === '' || (int) $rawPrice <= 0) {
                continue;
            }

            PromoEventPrice::updateOrCreate(
                [
                    'promo_event_id' => $event->id,
                    'size_preset_id' => $presetId,
                ],
                [
                    'bundle_price' => (int) $rawPrice,
                ]
            );
            $keptPresetIds[] = $presetId;
        }

        $query = $event->prices();
        if (! empty($keptPresetIds)) {
            $query->whereNotIn('size_preset_id', $keptPresetIds);
        }
        $query->delete();
    }
}
