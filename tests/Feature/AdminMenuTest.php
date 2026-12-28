<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AdminMenu;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $panel = Filament::getPanel('admin');
        $missing = array_diff([...$panel->getPages(), ...$panel->getResources()], $listed, $children);
        $this->assertSame([], array_values($missing), 'App\Support\AdminMenu listesinde olmayan yönetim sayfası var.');
    }

    public function test_every_menu_page_opens_with_its_sub_link_active(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach ((new \ReflectionClass(AdminMenu::class))->getConstant('MENU') as $sections) {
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

    public function test_sidebar_holds_the_account_links(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'username' => 'yonetici']);
        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertDontSee('fi-topbar-ctn', false)
            ->assertSee('href="'.route('profiles.show', $admin).'"', false)
            ->assertSee('Siteyi aç')->assertSee('fi-theme-switcher', false)
            ->assertSee('action="'.Filament::getPanel('admin')->getLogoutUrl().'"', false);
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get('/admin/posts')->assertForbidden();
    }
}
