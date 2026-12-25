<?php

namespace Tests\Feature;

use Tests\TestCase;

class StaticPagesTest extends TestCase
{
    public function test_information_pages_return_200_for_guests(): void
    {
        $this->get('/kebijakan-privasi')->assertOk()->assertSee('Kebijakan Privasi');
        $this->get('/syarat-ketentuan')->assertOk()->assertSee('Syarat');
        $this->get('/kontak')->assertOk()->assertSee('Hubungi Kami');
        $this->get('/pusat-bantuan')->assertOk()->assertSee('Pusat Bantuan');
        $this->get('/info-pengiriman')->assertOk()->assertSee('Info Pengiriman');
        $this->get('/garansi-retur')->assertOk()->assertSee('Garansi');
    }
}
