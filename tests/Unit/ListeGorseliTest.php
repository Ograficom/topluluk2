<?php

namespace Tests\Unit;

use App\Support\ListeGorseli;
use Tests\TestCase;

class ListeGorseliTest extends TestCase
{
    public function test_kendi_storage_gorseli_ayri_liste_adresine_tasinir(): void
    {
        $url = url('/storage/posts/a.webp');
        $liste = url('/liste-gorsel/posts/a.webp');

        $this->assertSame($liste, ListeGorseli::url($url));
        $this->assertSame($liste.'?v=2', ListeGorseli::url($url.'?v=2'));
        $this->assertSame($liste, ListeGorseli::url($url.'?k=liste'));
        $this->assertSame($liste, ListeGorseli::url($liste));
    }

    public function test_liste_adresi_dizine_kapali_doner(): void
    {
        $dir = storage_path('app/public/posts');
        @mkdir($dir, 0777, true);
        file_put_contents($dir.'/liste-test.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

        $this->get('/liste-gorsel/posts/liste-test.png')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, noimageindex');
        $this->assertStringContainsString('Disallow: /liste-gorsel/', file_get_contents(public_path('robots.txt')));

        @unlink($dir.'/liste-test.png');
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
