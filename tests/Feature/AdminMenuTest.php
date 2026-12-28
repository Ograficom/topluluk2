<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteBranding;
use App\Livewire\AdminNotifications;
use App\Models\User;
use App\Notifications\SiteActivityNotification;
use App\Support\AdminMenu;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_page_and_resource_is_reachable_from_the_menu(): void
    {
        $listed = [];
        foreach ($this->menus() as $sections) {
            foreach ($sections as [, $tabs]) $listed = [...$listed, ...array_keys($tabs)];
        }
        $this->assertSame($listed, array_values(array_unique($listed)));

        $children = array_keys((new \ReflectionClass(AdminMenu::class))->getConstant('CHILDREN'));
        $panel = Filament::getPanel('admin');
        $missing = array_diff([...$panel->getPages(), ...$panel->getResources()], $listed, $children);
        $this->assertSame([], array_values($missing), 'App\Support\AdminMenu listesinde olmayan yönetim sayfası var.');
    }

    public function test_every_menu_page_opens_with_its_sub_link_active(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach ($this->menus() as $sections) {
            foreach ($sections as [, $tabs]) {
                foreach ($tabs as $class => $label) {
                    $html = $this->get($class::getUrl(panel: 'admin'))->assertOk()->getContent();
                    $this->assertSame(count($tabs) > 1 ? 1 : 0, substr_count($html, 'class="fi-sidebar-sub-group-items"'), $class);
                    if (count($tabs) < 2) continue;
                    $sub = strstr($html, 'class="fi-sidebar-sub-group-items"');
                    foreach ($tabs as $other => $name) $this->assertStringContainsString($other::getUrl(panel: 'admin').'"', $sub, $class);
                }
            }
        }
    }

    public function test_topbar_has_the_brand_and_sidebar_holds_the_account_links(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'username' => 'yonetici']);
        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('fi-topbar-ctn', false)->assertSee('class="og-marka"', false)
            ->assertSee('href="'.route('profiles.show', $admin).'"', false)
            ->assertSee('Siteyi aç')->assertSee('href="'.AdminMenu::settingsUrl().'"', false)->assertSee('fi-theme-switcher', false)
            ->assertSee('action="'.Filament::getPanel('admin')->getLogoutUrl().'"', false);
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get('/admin/posts')->assertForbidden();
    }

    public function test_settings_have_their_own_menu(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $comments = \App\Filament\Resources\Comments\CommentResource::getUrl(panel: 'admin').'"';
        $this->get('/admin')->assertDontSee('Yönetime dön')->assertSee($comments, false);
        $this->get(AdminMenu::settingsUrl())->assertOk()->assertSee('Yönetime dön')->assertSee('Web performansı')->assertDontSee($comments, false);
    }

    public function test_notification_box_lists_marks_and_deletes(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->notify(new SiteActivityNotification('Yeni reklam başvurusu', 'Ali yeni bir reklam gönderdi: ', url('/admin/advertisements'), 'advertisement:1'));
        $admin->notify(new SiteActivityNotification('Yeni yorum', 'Ayşe yorum gönderdi: <b>selam</b>', url('/admin/comments'), 'comment:1'));
        $other = User::factory()->create();
        $other->notify(new SiteActivityNotification('Başkasının bildirimi', 'x', url('/')));
        $id = $admin->notifications()->where('data->source_key', 'comment:1')->value('id');

        $this->actingAs($admin);
        $box = Livewire::test(AdminNotifications::class)
            ->assertSee('Ali yeni bir reklam gönderdi.')->assertSee('Ayşe yorum gönderdi: <b>selam</b>')
            ->assertSee(route('notifications.open', $id), false)->assertDontSee('Başkasının bildirimi')->assertSee('2 yeni');
        $box->call('removeNotification', $id)->assertDontSee('Ayşe')->assertSee('1 yeni');
        $box->call('removeNotification', $other->notifications()->value('id'));
        $this->assertSame(1, $other->notifications()->count());
        $box->call('markAllNotificationsAsRead')->assertDontSee('1 yeni');
        $box->call('clearNotifications')->assertSee('Henüz bildirim yok.');
    }

    public function test_header_colors_are_saved_and_used(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin')->assertDontSee('og-ust-renk', false);
        $page = Livewire::test(SiteBranding::class);
        $page->set('data.admin_header_color', 'kirmizi')->call('save')->assertHasFormErrors(['admin_header_color']);
        $page->set('data.admin_header_color', '#112233')->set('data.site_header_color', '#112233')->call('save')->assertHasFormErrors(['site_header_color']);
        $page->set('data.site_header_color', '#FFE4C4')->call('save')->assertHasNoFormErrors()->assertRedirect();

        $this->get('/admin')->assertSee('--og-header:#112233', false)->assertSee('--og-ink:#fff', false);
        $this->get('/')->assertSee('--header:#FFE4C4', false)->assertDontSee('#112233', false);

        Livewire::test(SiteBranding::class)->set('data.admin_header_color', null)->set('data.site_header_color', null)->call('save')->assertHasNoFormErrors();
        $this->get('/admin')->assertDontSee('og-ust-renk', false);
        $this->get('/')->assertDontSee('r6-ust-renk', false);
    }

    /** Ana menü ile ayarlar menüsünün bütün grupları. */
    private function menus(): array
    {
        $class = new \ReflectionClass(AdminMenu::class);

        return [...array_values($class->getConstant('MENU')), ...array_values($class->getConstant('SETTINGS'))];
    }
}
