<?php

namespace Tests\Feature;

use App\Mail\WelcomeMail;
use App\Models\User;
use App\Notifications\SiteActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WelcomeMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_epostayla_kayitta_hos_geldin_epostasi_bir_kez_gider(): void
    {
        Mail::fake();
        $this->post(route('register.store'), [
            'email' => 'yeni@example.org', 'password' => 'strong-password-123',
            'password_confirmation' => 'strong-password-123', 'agree_rules' => '1',
        ])->assertRedirect(route('register.confirm'));
        Mail::assertNotSent(WelcomeMail::class);

        // Kod yalnız e-postada düz metindir; bekleyen kaydın özetini bilinen bir kodla değiştir.
        $this->withCookie(config('session.cookie'), session()->getId());
        $key = 'signup:pending:'.hash('sha256', session()->getId());
        $record = Cache::get($key);
        $record['hash'] = hash_hmac('sha256', $key.'|'.$record['nonce'].'|123456', (string) config('app.key'));
        Cache::put($key, $record, 600);

        $this->post(route('register.confirm.store'), ['verification_code' => '123456'])->assertRedirect(route('posts.index'));

        Mail::assertSent(WelcomeMail::class, 1);
        Mail::assertSent(WelcomeMail::class, fn ($mail) => $mail->hasTo('yeni@example.org'));
    }

    public function test_sosyal_kayitta_gider_sonraki_giriste_gitmez(): void
    {
        Mail::fake();
        $identity = ['id' => '42', 'email' => 'yeni@example.com', 'name' => 'Ayşe Yılmaz', 'username' => 'ayse', 'avatar' => null];
        $finish = new \ReflectionMethod(\App\Http\Controllers\SocialAuthController::class, 'finishLogin');
        $login = function () use ($finish, $identity): void {
            $request = Request::create('/');
            $request->setLaravelSession(app('session.store'));
            $finish->invoke(app(\App\Http\Controllers\SocialAuthController::class), $request, 'google', $identity);
        };

        $login();
        $login();
        app()->terminate();

        Mail::assertSent(WelcomeMail::class, 1);
        Mail::assertSent(WelcomeMail::class, fn ($mail) => $mail->hasTo('yeni@example.com'));
    }

    public function test_otomatik_kullanici_adi_hitapta_kullanilmaz(): void
    {
        $auto = User::factory()->create(['name' => 'user3f9a', 'username' => 'user3f9a']);
        $named = User::factory()->create(['name' => 'Ayşe Yılmaz', 'username' => 'ayse']);

        $this->assertStringNotContainsString('user3f9a', (new WelcomeMail($auto))->render());
        $this->assertStringContainsString('Topluluğa hoş geldin, Ayşe Yılmaz', (new WelcomeMail($named))->render());
    }

    public function test_her_bildirim_turu_kendi_cizimiyle_gosterilir(): void
    {
        $user = User::factory()->create();

        foreach (['replies', 'likes', 'posts', 'announcements', 'followers', 'messages', 'mentions', 'security'] as $category) {
            $html = (string) (new SiteActivityNotification('Başlık', 'Deneme metni', '/x', null, $category))->toMail($user)->render();

            $this->assertStringContainsString('/assets/img/mail/'.$category.'.png', $html);
            $this->assertStringContainsString('Deneme metni', $html);
            $this->assertFileExists(public_path('assets/img/mail/'.$category.'.png'));
        }
    }
}
