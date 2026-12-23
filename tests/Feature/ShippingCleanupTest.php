<?php

namespace Tests\Feature;

use App\Models\ShippingSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ShippingCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_per_province_shipping_tables_and_columns_are_removed(): void
    {
        $this->assertFalse(Schema::hasTable('shipping_zones'));
        $this->assertFalse(Schema::hasTable('shipping_rates'));
        $this->assertFalse(Schema::hasColumn('orders', 'shipping_zone_id'));
        $this->assertFalse(Schema::hasColumn('orders', 'shipping_rate_id'));
        $this->assertFalse(Schema::hasColumn('orders', 'shipping_rate_per_kg'));

        $this->assertTrue(Schema::hasTable('shipping_settings'));
        $this->assertTrue(Schema::hasColumn('shipping_settings', 'handling_fee'));
        $this->assertTrue(Schema::hasColumn('shipping_settings', 'free_shipping_min'));
        $this->assertFalse(Schema::hasColumn('shipping_settings', 'use_volumetric'));
    }

    public function test_admin_can_update_handling_fee_and_free_shipping_min_only(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)
            ->get(route('admin.shipping.settings.edit'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.shipping.settings.update'), [
                'handling_fee' => 2500,
                'free_shipping_min' => 500000,
            ])
            ->assertRedirect(route('admin.shipping.settings.edit'));

        $setting = ShippingSetting::current();
        $this->assertSame(2500, $setting->handling_fee);
        $this->assertSame(500000, $setting->free_shipping_min);
    }
}
