<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class TurkishTranslationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The live site runs with APP_LOCALE=tr and APP_FALLBACK_LOCALE=tr.
        app()->setLocale('tr');
    }

    public function test_turkish_language_files_cover_every_framework_line(): void
    {
        foreach (['auth', 'pagination', 'passwords', 'validation'] as $file) {
            $english = Arr::dot(require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$file}.php"));
            $turkish = require lang_path("tr/{$file}.php");

            foreach ($english as $key => $line) {
                $this->assertTrue(Arr::has($turkish, $key), "lang/tr/{$file}.php has no \"{$key}\" line.");
            }
        }

        $this->assertSame('Şifre alanı zorunludur.', __('validation.required', ['attribute' => __('validation.attributes.password')]));
    }

    public function test_advertisement_form_errors_are_turkish(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('advertisements.create'))
            ->post(route('advertisements.store'), [
                'title' => '',
                'description' => 'Reklam açıklaması',
                'target_url' => 'http://example.com',
                'starts_at' => now()->addDay()->format('Y-m-d H:i'),
                'ends_at' => now()->addDays(3)->format('Y-m-d H:i'),
            ])
            ->assertRedirect(route('advertisements.create'))
            ->assertSessionHasErrors([
                // Başlık artık isteğe bağlı; resmi şirket adı zorunlu (AdvertisementController).
                'advertiser_company_name' => 'Resmi şirket adı alanı zorunludur.',
                'target_url' => 'Hedef bağlantı şunlardan biriyle başlamalıdır: https://.',
            ])
            ->assertSessionDoesntHaveErrors('title');

        $advertisement = Advertisement::create([
            'user_id' => $user->id,
            'title' => 'Kış kampanyası',
            'description' => 'Kampanya açıklaması.',
            'target_url' => 'https://example.com',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(3),
            'status' => 'pending',
            'billing_type' => 'paid',
            'payment_status' => 'pending',
        ]);

        $this->from(route('advertisements.edit', $advertisement))
            ->put(route('advertisements.update', $advertisement), [
                'title' => 'Kış kampanyası',
                'description' => 'Kampanya açıklaması.',
                'starts_at' => now()->subDays(2)->format('Y-m-d H:i'),
                'ends_at' => now()->addDays(3)->format('Y-m-d H:i'),
            ])
            ->assertRedirect(route('advertisements.edit', $advertisement))
            ->assertSessionHasErrors([
                'starts_at' => 'Yayın başlangıcı, bugün ile aynı ya da daha ileri bir tarih olmalıdır.',
            ]);
    }

    public function test_signup_errors_are_turkish(): void
    {
        User::factory()->create(['email' => 'alinmis@example.com']);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'username' => 'yeni_uye',
                'email' => 'alinmis@example.com',
                'password' => 'kisa',
                'password_confirmation' => 'baska',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'email' => 'Bu e-posta zaten kullanılıyor.',
                'password' => 'Şifre en az 12 karakter olmalıdır.',
                'agree_rules' => 'Site kuralları kabul edilmelidir.',
            ]);

        $this->assertContains('Şifre tekrarı eşleşmiyor.', session('errors')->get('password'));
    }
}
