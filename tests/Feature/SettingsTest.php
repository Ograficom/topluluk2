<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Bu sınıf eski tasarımın ayarlar sayfasını denetler; 4 Aralık 2026'dan beri varsayılan yeni tasarım.
        config(['redesign.enabled' => false]);
    }

    private function registerWithCode(array $data): void
    {
        config(['registration.require_turnstile' => false, 'services.turnstile.site_key' => null, 'services.turnstile.secret_key' => null]);
        $code = '';
        \Illuminate\Support\Facades\Mail::shouldReceive('raw')->once()->withArgs(function ($body, $callback) use (&$code) {
            preg_match('/\b[0-9]{6}\b/', $body, $matches);
            $code = $matches[0] ?? '';
            return $code !== '';
        });
        $this->post('/signup', $data)->assertRedirect(route('register.confirm'));
        // Bekleyen kayıt oturum kimliğine bağlı (PendingRegistration); tarayıcı gibi oturum çerezini sonraki isteğe taşı.
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->assertDatabaseMissing('users', ['email' => $data['email']]);
        $this->post(route('register.confirm.store'), ['verification_code' => $code])->assertRedirect(route('posts.index'));
    }


    public function test_registration_creates_a_user_with_an_automatic_profile_username(): void
    {
        $this->get('/signup')
            ->assertOk()
            ->assertSee('action="'.route('register.store').'"', false)
            ->assertDontSee('name="username"', false);

        $this->registerWithCode([
            'email' => 'aylin@example.com',
            'password' => 'a-strong-password-123',
            'password_confirmation' => 'a-strong-password-123',
            'agree_rules' => '1',
        ]);

        $user = User::query()->where('email', 'aylin@example.com')->firstOrFail();
        $this->assertMatchesRegularExpression('/^user[0-9a-f]{12}$/D', $user->username);
        $this->assertSame($user->username, $user->name);
        $this->assertTrue($user->hasVerifiedEmail());

        $this->post('/logout')->assertRedirect('/');
        $this->post('/signin', [
            'login_name' => $user->username,
            'password' => 'a-strong-password-123',
        ])->assertRedirect(route('posts.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_ignores_client_supplied_username(): void
    {
        $this->registerWithCode([
            'username' => 'reserved_name',
            'email' => 'second@example.com',
            'password' => 'a-strong-password-123',
            'password_confirmation' => 'a-strong-password-123',
            'agree_rules' => '1',
        ]);
        $user = User::query()->where('email', 'second@example.com')->firstOrFail();
        $this->assertMatchesRegularExpression('/^user[0-9a-f]{12}$/D', $user->username);
        $this->assertNotSame('reserved_name', $user->username);
    }

    public function test_login_page_has_a_working_login_form(): void
    {
        $this->get('/signin')
            ->assertOk()
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false);
    }

    public function test_registered_users_can_sign_in_with_their_username(): void
    {
        $user = User::factory()->create();

        $this->post('/signin', [
            'login_name' => $user->username,
            'password' => 'password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_settings_page_renders_the_original_settings_sections_for_a_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/setting.html')
            ->assertOk()
            ->assertSee('data-tabs-container="settings"', false)
            ->assertSee('data-tab-panel="profile"', false)
            ->assertSee('data-tab-panel="site"', false)
            ->assertSee('data-tab-panel="security"', false)
            ->assertSee('data-tab-panel="blacklist"', false)
            ->assertSee('data-tab-panel="verify"', false)
            ->assertSee('<button class="btn btn-red" type="submit">Hesabı sil</button>', false)
            ->assertSee('Mavi tik doğrulaması')
            ->assertSee('Doğrulama başvurusu gönder')
            ->assertSee('Kullanıcı adı:')
            ->assertDontSee('Update password');

        // Sprite icons carry a version query before the fragment.
        $this->assertMatchesRegularExpression('~sprite\.svg(\?[^"#]*)?#trash"~', $response->getContent());
    }

    public function test_settings_page_handles_accounts_without_a_username(): void
    {
        $user = User::factory()->create(['username' => null]);

        $this->actingAs($user)
            ->get('/setting.html')
            ->assertOk()
            ->assertSee('Profil ayarlarından kullanıcı adı belirleyin');
    }

    public function test_migration_backfills_usernames_for_existing_accounts(): void
    {
        $user = User::factory()->create([
            'name' => 'Legacy Account',
            'email' => 'legacy-account@example.com',
            'username' => null,
        ]);

        $migration = require database_path('migrations/2026_11_01_015108_backfill_usernames.php');
        $migration->up();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => 'legacy-account',
        ]);
    }

    public function test_user_can_choose_and_change_their_own_username_from_settings(): void
    {
        // Kullanıcı adı değiştirmek PRO üyelerine özel (SettingsController).
        $user = User::factory()->create(['username' => 'email-prefix', 'pro_until' => now()->addMonth()]);

        $this->actingAs($user)
            ->patch('/settings/username', ['username' => 'my.own_handle'])
            ->assertRedirect('/settings?tab=profile');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => 'my.own_handle',
        ]);
    }

    public function test_only_pro_members_can_change_their_username(): void
    {
        $user = User::factory()->create(['username' => 'email-prefix']);

        $this->actingAs($user)
            ->from('/settings?tab=profile')
            ->patch('/settings/username', ['username' => 'my.own_handle'])
            ->assertSessionHasErrors(['username' => 'Kullanıcı adı değiştirme PRO üyelerine özeldir.']);

        $this->from('/settings')
            ->patch('/settings/profile', ['activeTab' => 'profile', 'username' => 'my.own_handle', 'full_name' => 'Aylin'])
            ->assertSessionHasErrors('username');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'username' => 'email-prefix']);
    }

    public function test_profile_settings_update_saved_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/settings')
            ->patch('/settings/profile', [
                'activeTab' => 'profile',
                'username' => $user->username,
                'full_name' => 'Aylin Yılmaz',
                'signature' => 'Merhaba',
                'bio' => 'Profil açıklaması',
                'website' => 'https://example.com',
                'instagram' => 'aylin',
                'telegram' => '',
                'threads' => '',
                'youtube' => '',
            ])
            ->assertRedirect('/settings');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'full_name' => 'Aylin Yılmaz',
            'signature' => 'Merhaba',
            'bio' => 'Profil açıklaması',
            'website' => 'https://example.com',
        ]);
    }

    public function test_profile_settings_accept_turkish_letters_and_dots_in_username(): void
    {
        $user = User::factory()->create(['pro_until' => now()->addMonth()]);

        $this->actingAs($user)
            ->from('/settings')
            ->patch('/settings/profile', [
                'activeTab' => 'profile',
                'username' => 'doğrulama.alfa_tire',
                'full_name' => 'Doğrulama Alfa',
            ])
            ->assertRedirect('/settings');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => 'doğrulama.alfa_tire',
        ]);

        $this->get('/users/doğrulama.alfa_tire')->assertOk();
    }

    public function test_profile_settings_accept_other_username_characters(): void
    {
        $user = User::factory()->create(['pro_until' => now()->addMonth()]);
        $username = 'doğrulama+alfa!@';

        $this->actingAs($user)
            ->from('/settings')
            ->patch('/settings/profile', [
                'activeTab' => 'profile',
                'username' => $username,
                'full_name' => 'Doğrulama Alfa',
            ])
            ->assertRedirect('/settings');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => $username,
        ]);

        $this->get(route('profiles.show', $user))->assertOk();
    }

    public function test_profile_urls_use_the_public_username_instead_of_numeric_ids(): void
    {
        $user = User::factory()->create([
            'username' => 'enes.bodur',
        ]);

        $profileUrl = route('profiles.show', $user);

        $this->assertSame(url('/@enes.bodur'), $profileUrl);

        $this->get($profileUrl)
            ->assertOk()
            ->assertSee('@enes.bodur');
    }

    public function test_preferences_save_adult_content_and_timezone(): void
    {
        $user = User::factory()->create([
            'notify_replies' => true,
            'notify_posts' => true,
            'notify_announcements' => true,
        ]);

        $this->actingAs($user)
            ->from('/settings')
            ->patch('/settings/preferences', [
                'activeTab' => 'site',
                'timezone' => 'Europe/Istanbul',
                'show_adult_content' => '1',
            ])
            ->assertRedirect('/settings');

        // Notification switches the request does not send keep their saved values.
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'timezone' => 'Europe/Istanbul',
            'show_adult_content' => true,
            'notify_replies' => true,
            'notify_posts' => true,
            'notify_announcements' => true,
        ]);

        $this->from('/settings')
            ->patch('/settings/preferences', [
                'activeTab' => 'site',
                'timezone' => 'Europe/Istanbul',
                'notify_replies' => '0',
                'notify_posts' => '0',
                'notify_announcements' => '0',
            ])
            ->assertRedirect('/settings');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'timezone' => 'Europe/Istanbul',
            'show_adult_content' => false,
            'notify_replies' => false,
            'notify_posts' => false,
            'notify_announcements' => false,
        ]);

        $this->get('/settings')
            ->assertOk()
            ->assertSee('id="settings-site-pane"', false)
            ->assertSee('class="tabs-panel is-active"', false);
    }

    public function test_email_change_requires_password_and_clears_verification(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($user)
            ->from('/settings')
            ->patch('/settings/email', [
                'activeTab' => 'security',
                'email' => 'new-address@example.com',
                'current_password' => 'password',
            ])
            ->assertRedirect('/settings');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'new-address@example.com',
            'email_verified_at' => null,
        ]);
    }

    public function test_user_can_request_verification(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/settings')
            ->post('/settings/verification', [
                'activeTab' => 'verify',
                'verification_reason' => 'Bu hesabın bana ait olduğunu doğrulamak için başvuruyorum.',
            ])
            ->assertRedirect('/settings');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'verification_status' => 'pending',
            'verification_reason' => 'Bu hesabın bana ait olduğunu doğrulamak için başvuruyorum.',
        ]);
    }
}
