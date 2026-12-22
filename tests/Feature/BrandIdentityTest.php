<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_brand_assets_without_legacy_font_cdn(): void
    {
        foreach (['/', '/login', '/register', '/products'] as $uri) {
            $response = $this->get($uri);
            $response->assertOk();

            $html = $response->getContent();
            $this->assertStringContainsString('favicon.ico', $html);
            $this->assertStringContainsString('images/brand/logo-', $html);
            $this->assertStringNotContainsString('bunny.net', strtolower($html));
            $this->assertStringNotContainsString('figtree', strtolower($html));
        }
    }
}
