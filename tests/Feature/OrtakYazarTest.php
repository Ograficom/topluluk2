<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Ortak yazarlar (2026-12-08): yazı başlığı, "Yazarlar" listesi, düzenleme penceresindeki yönetim, davetler sayfası. */
class OrtakYazarTest extends TestCase
{
    use RefreshDatabase;

    private function kisi(string $ad, string $kullaniciAdi, array $ek = []): User
    {
        return User::factory()->create(array_merge(['name' => $ad, 'full_name' => $ad, 'username' => $kullaniciAdi], $ek));
    }

    /** @param  array<int, User>  $kabul  @param  array<int, User>  $bekleyen */
    private function yazi(User $yazar, array $kabul = [], array $bekleyen = [], string $slug = 'ortak-yazi'): Post
    {
        $kanal = Channel::query()->firstOrCreate(['slug' => 'turk-tarihi'], ['name' => 'Türk Tarihi', 'is_active' => true]);
        $yazi = Post::create([
            'user_id' => $yazar->id, 'channel_id' => $kanal->id, 'title' => 'Kadim Türkler saati nasıl ölçerdi', 'slug' => $slug,
            'excerpt' => 'Kısa özet', 'body' => 'Metin', 'is_published' => true, 'published_at' => now()->subHour(), 'audience' => 'public',
        ]);
        foreach ([[$kabul, now()], [$bekleyen, null]] as [$kisiler, $kabulTarihi]) {
            foreach ($kisiler as $kisi) {
                DB::table('post_collaborators')->insert(['post_id' => $yazi->id, 'user_id' => $kisi->id, 'accepted_at' => $kabulTarihi, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        return $yazi;
    }

    public function test_two_authors_share_one_line_and_open_the_authors_list(): void
    {
        $adem = $this->kisi('Adem Bodur', 'adem', ['pro_until' => now()->addMonth()]);
        $ografi = $this->kisi('Ografi', 'ografi');
        $okur = $this->kisi('Okur', 'okur');
        $yazi = $this->yazi($adem, [$ografi]);

        $sayfa = $this->actingAs($okur)->get(route('posts.show', $yazi))->assertOk();
        $html = $sayfa->getContent();

        $this->assertStringContainsString('class="yazar r6-ortak"', $html);
        $this->assertStringNotContainsString('r6-coauthor-header', $html);
        $sayfa->assertSee('<span class="isim">Adem Bodur</span>', false)
            ->assertSee('<span class="ve">ve</span> <span class="isim">Ografi</span>', false)
            ->assertSee('data-r6-ortak-ac', false)
            ->assertSee('template data-r6-ortak-liste', false);

        preg_match('~<template data-r6-ortak-liste>(.*?)</template>~s', $html, $liste);
        $this->assertNotEmpty($liste);
        $this->assertSame(2, substr_count($liste[1], 'class="r6-ortak-satir"'));
        $this->assertStringContainsString('>Yazar</small>', $liste[1]);
        $this->assertStringContainsString('>Ortak yazar</small>', $liste[1]);
        $this->assertStringContainsString('class="pro-r"', $liste[1]);
        // Okurun her yazar için kendi abone formu var; kendisi için yok.
        $this->assertStringContainsString('action="'.route('users.follow', $adem).'"', $liste[1]);
        $this->assertStringContainsString('action="'.route('users.follow', $ografi).'"', $liste[1]);

        // Yazar kendi yazısında kendisine abone düğmesi görmez.
        $kendi = $this->actingAs($adem)->get(route('posts.show', $yazi))->getContent();
        preg_match('~<template data-r6-ortak-liste>(.*?)</template>~s', $kendi, $kendiListe);
        $this->assertStringNotContainsString('action="'.route('users.follow', $adem).'"', $kendiListe[1]);
    }

    public function test_four_authors_show_two_faces_and_a_count(): void
    {
        $adem = $this->kisi('Adem Bodur', 'adem', ['pro_until' => now()->addMonth()]);
        $yazi = $this->yazi($adem, [$this->kisi('Ografi', 'ografi'), $this->kisi('Selin Karaca', 'selin'), $this->kisi('Mert Aydın', 'mert')]);

        $sayfa = $this->get(route('posts.show', $yazi))->assertOk()
            ->assertSee('<span class="ve">ve 3 kişi daha</span>', false)
            ->assertSee('<span class="r6-ortak-fazla" aria-hidden="true">+2</span>', false);
        preg_match('~<button type="button" class="r6-ortak-yigin".*?</button>~s', $sayfa->getContent(), $yigin);
        $this->assertSame(2, substr_count($yigin[0], 'class="yav'));
        preg_match('~<template data-r6-ortak-liste>(.*?)</template>~s', $sayfa->getContent(), $liste);
        $this->assertSame(4, substr_count($liste[1], 'class="r6-ortak-satir"'));
        // Misafir abone olmak için girişe gider.
        $this->assertStringContainsString('href="'.route('login').'"', $liste[1]);
    }

    public function test_pending_invitations_do_not_appear_on_the_post(): void
    {
        $adem = $this->kisi('Adem Bodur', 'adem');
        $yazi = $this->yazi($adem, [], [$this->kisi('Bekleyen Kişi', 'bekleyen')]);

        $html = $this->get(route('posts.show', $yazi))->assertOk()->assertDontSee('r6-ortak-yigin', false)->getContent();
        // Yazının yazar satırı (yan sütundaki üye listeleri sayılmaz).
        preg_match('~<div class="yazar">(.*?)<div class="r6-post-header-actions"~s', $html, $satir);
        $this->assertNotEmpty($satir);
        $this->assertStringContainsString('Adem Bodur', $satir[1]);
        $this->assertStringNotContainsString('Bekleyen Kişi', $satir[1]);
    }

    public function test_the_owner_manages_coauthors_in_the_edit_popup(): void
    {
        $adem = $this->kisi('Adem Bodur', 'adem', ['pro_until' => now()->addMonth()]);
        $yazi = $this->yazi($adem, [$this->kisi('Ografi', 'ografi')], [$this->kisi('Selin Karaca', 'selin')]);

        $this->actingAs($adem)->get(route('posts.edit', $yazi))->assertOk()
            ->assertSee('data-ortak-yonetim', false)
            ->assertSee('Ortak yazarlar')
            ->assertSee('<small>2/4</small>', false)
            ->assertSee('Kabul etti')
            ->assertSee('Bekliyor')
            ->assertSee('data-ortak-davet', false)
            // Davet kutusu yazının Kaydet düğmesiyle gönderilmez.
            ->assertDontSee('name="collaborators"', false);

        $yonetici = $this->kisi('Yönetici', 'yonetici', ['is_admin' => true]);
        $this->actingAs($yonetici)->get(route('posts.edit', $yazi))->assertOk()->assertDontSee('data-ortak-yonetim', false);
    }

    public function test_invite_and_remove_answer_the_popup_without_a_reload(): void
    {
        $adem = $this->kisi('Adem Bodur', 'adem');
        $mert = $this->kisi('Mert Aydın', 'mert');
        $selin = $this->kisi('Selin Karaca', 'selin');
        $yazi = $this->yazi($adem);

        $this->actingAs($adem)->postJson(route('collaborations.invite', $yazi), ['collaborators' => '@mert'])
            ->assertOk()
            ->assertJsonPath('message', 'Ortak yazar daveti gönderildi.')
            ->assertJson(fn ($json) => $json->where('html', fn ($html) => str_contains($html, 'Mert Aydın') && str_contains($html, 'Bekliyor') && str_contains($html, '<small>1/1</small>'))->etc());
        $this->assertDatabaseHas('post_collaborators', ['post_id' => $yazi->id, 'user_id' => $mert->id, 'accepted_at' => null]);

        // PRO olmayan yazarın sınırı bir.
        $this->postJson(route('collaborations.invite', $yazi), ['collaborators' => '@selin'])
            ->assertStatus(422)->assertJsonPath('errors.collaborators.0', 'Ortak yazar sınırına ulaştın.');

        $this->deleteJson(route('collaborations.remove', [$yazi, $mert->id]))
            ->assertOk()
            ->assertJson(fn ($json) => $json->where('html', fn ($html) => ! str_contains($html, 'Mert Aydın') && str_contains($html, 'data-ortak-davet'))->etc());
        $this->assertDatabaseMissing('post_collaborators', ['post_id' => $yazi->id, 'user_id' => $mert->id]);

        $this->actingAs($selin)->postJson(route('collaborations.invite', $yazi), ['collaborators' => '@mert'])->assertForbidden();
    }

    public function test_the_invitations_page_lets_the_invited_author_accept(): void
    {
        $adem = $this->kisi('Adem Bodur', 'adem');
        $selin = $this->kisi('Selin Karaca', 'selin');
        $yazi = $this->yazi($adem, [], [$selin]);

        $this->actingAs($selin)->get(route('collaborations.index'))->assertOk()
            ->assertSee('Ortak gönderiler')
            ->assertSee($yazi->title)
            ->assertSee('Davet bekliyor')
            ->assertSee('value="accept"', false)
            ->assertSee('Reddet');

        $this->from(route('collaborations.index'))->post(route('collaborations.respond', $yazi), ['decision' => 'accept'])
            ->assertRedirect(route('collaborations.index'));

        $this->get(route('collaborations.index'))->assertOk()
            ->assertSee('Ortak yazarsın')
            ->assertSee('Ayrıl')
            ->assertDontSee('value="accept"', false);
        $this->get(route('posts.show', $yazi))->assertOk()->assertSee('<span class="ve">ve</span> <span class="isim">Selin Karaca</span>', false);
    }

    public function test_nobody_sees_an_empty_invitations_page_as_an_error(): void
    {
        $this->actingAs($this->kisi('Okur', 'okur'))->get(route('collaborations.index'))->assertOk()->assertSee('Henüz ortak gönderin yok');
    }
}
