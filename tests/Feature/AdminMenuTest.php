<?php

namespace Tests\Feature;

use App\Filament\Pages\MailSettings;
use App\Filament\Pages\SettingsManagement;
use App\Filament\Pages\SiteBranding;
use App\Models\User;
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
        foreach ((new \ReflectionClass(AdminMenu::class))->getConstant('MENU') as $sections) {
            foreach ($sections as [, $tabs]) $listed = [...$listed, ...array_keys($tabs)];
        }
        $this->assertSame($listed, array_values(array_unique($listed)));

        $children = array_keys((new \ReflectionClass(AdminMenu::class))->getConstant('CHILDREN'));
        // Yalnız başka sayfaya yönlendiren eski adresler.
        $redirects = [SettingsManagement::class, \App\Filament\Pages\ReactionPickerManagement::class];
        $panel = Filament::getPanel('admin');
        $missing = array_diff([...$panel->getPages(), ...$panel->getResources()], $listed, $children, $redirects);
        $this->assertSame([], array_values($missing), 'App\Support\AdminMenu listesinde olmayan yönetim sayfası var.');
    }

    public function test_every_menu_page_opens_and_marks_its_own_tab(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach ((new \ReflectionClass(AdminMenu::class))->getConstant('MENU') as $sections) {
            foreach ($sections as [, $tabs]) {
                foreach ($tabs as $class => $label) {
                    $html = $this->get($class::getUrl(panel: 'admin'))->assertOk()->getContent();
                    $this->assertSame(count($tabs) > 1 ? 1 : 0, preg_match('~class="og-sekme".*?aria-current="page"~s', $html), $class);
                    if (count($tabs) > 1) $this->assertMatchesRegularExpression('~aria-current="page"\s*>'.preg_quote(e($label), '~').'~', $html, $class);
                }
            }
        }
    }

    public function test_tabs_survive_livewire_updates_and_the_old_settings_address_redirects(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Filament::setCurrentPanel('admin');
        Filament::bootCurrentPanel();
        Livewire::test(MailSettings::class)->assertSee('og-sekme', false)->call('$refresh')->assertSee('og-sekme', false);
        $this->get('/admin/settings-management')->assertRedirect(SiteBranding::getUrl(panel: 'admin'));
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get('/admin/posts')->assertForbidden();
    }
}
