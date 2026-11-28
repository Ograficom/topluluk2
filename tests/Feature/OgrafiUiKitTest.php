<?php

namespace Tests\Feature;

use Tests\TestCase;

class OgrafiUiKitTest extends TestCase
{
    public function test_ui_kit_showcase_is_available_without_authentication(): void
    {
        $this->get('/ui-kit')
            ->assertOk()
            ->assertSee('Ografi UI Kit')
            ->assertSee('Gönderi oluşturucu')
            ->assertSee('Bildirim merkezi')
            ->assertSee('Topluluk akışı')
            ->assertSee('Dinamik anket')
            ->assertSee('Komut paleti')
            ->assertSee('Medya yükleyici')
            ->assertSee('data-oui-device', false)
            ->assertSee('data-oui-demo', false)
            ->assertSee('assets/css/ografi-ui.css', false)
            ->assertSee('assets/js/ografi-ui.js', false);
    }
}
