<?php

namespace Tests\Unit;

use App\Support\ListeGorseli;
use Tests\TestCase;

class ListeGorseliTest extends TestCase
{
    public function test_kendi_storage_gorseline_liste_eki_eklenir(): void
    {
        $url = url('/storage/posts/a.webp');

        $this->assertSame($url.'?k=liste', ListeGorseli::url($url));
        $this->assertSame($url.'?v=2&k=liste', ListeGorseli::url($url.'?v=2'));
        $this->assertSame($url.'?k=liste', ListeGorseli::url($url.'?k=liste'));
    }

    public function test_dis_ve_bos_adreslere_dokunulmaz(): void
    {
        $this->assertSame('https://cdn.example.com/storage/a.jpg', ListeGorseli::url('https://cdn.example.com/storage/a.jpg'));
        $this->assertSame(url('/assets/img/x.png'), ListeGorseli::url(url('/assets/img/x.png')));
        $this->assertNull(ListeGorseli::url(null));
    }

    public function test_htaccess_liste_kopyalarini_indekslemez(): void
    {
        $this->assertStringContainsString('SetEnvIf Query_String "(^|&)k=liste(&|$)" OGRAFI_GORSEL_NOINDEX=1', file_get_contents(public_path('.htaccess')));
    }
}
