<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SizePreset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSizePresetTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_guest_and_non_admin_cannot_access_size_preset_routes(): void
    {
        $preset = SizePreset::where('code', 'M')->firstOrFail();

        $this->get(route('admin.size-presets.index'))->assertRedirect(route('login'));

        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)->get(route('admin.size-presets.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.size-presets.edit', $preset))->assertForbidden();
        $this->actingAs($customer)->put(route('admin.size-presets.update', $preset), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.size-presets.destroy', $preset))->assertForbidden();
    }

    public function test_admin_can_update_preset_and_code_remains_readonly(): void
    {
        $admin = $this->createAdmin();
        $preset = SizePreset::where('code', 'M')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.size-presets.index'))
            ->assertOk()
            ->assertSee('Sementara')
            ->assertSee('Opsional (pakai berat aktual)')
            ->assertSee('Ukuran');

        $this->actingAs($admin)
            ->put(route('admin.size-presets.update', $preset), [
                'code' => 'HACKED',
                'name' => 'Medium Updated',
                'flat_width_cm' => 19,
                'flat_length_cm' => 39,
                'age_recommendation' => '1 - 2,5 tahun',
                'pack_weight_g' => 700,
                'pack_length_cm' => 28,
                'pack_width_cm' => 18,
                'pack_height_cm' => 9,
                'sort_order' => 2,
                'is_active' => '1',
                'is_final' => '1',
            ])
            ->assertRedirect(route('admin.size-presets.index'));

        $preset->refresh();
        $this->assertSame('M', $preset->code);
        $this->assertSame('Medium Updated', $preset->name);
        $this->assertSame(700, $preset->pack_weight_g);
        $this->assertSame(28, $preset->pack_length_cm);
        $this->assertFalse($preset->is_provisional);
    }

    public function test_size_preset_validation_enforces_weight_and_dimension_limits(): void
    {
        $admin = $this->createAdmin();
        $preset = SizePreset::where('code', 'S')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.size-presets.update', $preset), [
                'name' => 'Small',
                'pack_weight_g' => 50001,
                'pack_length_cm' => 301,
                'flat_width_cm' => 0,
            ])
            ->assertSessionHasErrors(['pack_weight_g', 'pack_length_cm', 'flat_width_cm']);

        $this->actingAs($admin)
            ->put(route('admin.size-presets.update', $preset), [
                'name' => 'Small Nullable',
                'pack_weight_g' => null,
                'pack_length_cm' => null,
                'pack_width_cm' => null,
                'pack_height_cm' => null,
                'flat_width_cm' => null,
                'flat_length_cm' => null,
                'age_recommendation' => null,
                'is_active' => '1',
                'is_final' => '0',
            ])
            ->assertRedirect(route('admin.size-presets.index'));

        $this->assertNull($preset->fresh()->pack_weight_g);
    }

    public function test_deleting_used_preset_is_blocked_while_unused_preset_can_be_deleted(): void
    {
        $admin = $this->createAdmin();
        $presetM = SizePreset::where('code', 'M')->firstOrFail();
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_preset_id' => $presetM->id,
            'name' => 'M',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.size-presets.destroy', $presetM))
            ->assertRedirect(route('admin.size-presets.index'))
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('size_presets', ['id' => $presetM->id]);

        $unused = SizePreset::create([
            'code' => 'CUSTOM-UNUSED',
            'name' => 'Unused',
            'is_provisional' => true,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.size-presets.destroy', $unused))
            ->assertRedirect(route('admin.size-presets.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('size_presets', ['id' => $unused->id]);
    }

    public function test_admin_dashboard_shows_warning_banner_when_active_presets_are_incomplete(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->withSession(['login_as' => 'admin'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Data Preset Ukuran Belum Lengkap');

        SizePreset::query()->update([
            'is_provisional' => false,
            'pack_weight_g' => 500,
        ]);

        $this->actingAs($admin)
            ->withSession(['login_as' => 'admin'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Data Preset Ukuran Belum Lengkap');
    }
}
