<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Tests\TestCase;

class AdvertisementAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_can_edit_and_update_any_advertisement(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $advertisement = $this->createAdvertisement($owner);

        $this->actingAs($admin)
            ->get(route('advertisements.edit', $advertisement))
            ->assertOk()
            ->assertSee('value="Kış kampanyası"', false)
            ->assertSee('action="'.route('advertisements.update', $advertisement).'"', false);

        // As for the owner, the edited ad goes back to approval; the admin is taken to where it can be approved.
        $this->put(route('advertisements.update', $advertisement), $this->formData(['title' => 'Yöneticinin düzelttiği başlık']))
            ->assertRedirect(url('/admin/advertisements/'.$advertisement->id.'/edit'));

        $this->assertDatabaseHas('advertisements', [
            'id' => $advertisement->id,
            'user_id' => $owner->id,
            'title' => 'Yöneticinin düzelttiği başlık',
            'status' => 'pending',
        ]);
        $this->get(url('/admin/advertisements/'.$advertisement->id.'/edit'))->assertOk();
    }

    public function test_only_the_owner_and_admins_can_edit_an_advertisement(): void
    {
        $owner = User::factory()->create();
        $advertisement = $this->createAdvertisement($owner);

        $this->actingAs(User::factory()->create())
            ->get(route('advertisements.edit', $advertisement))
            ->assertForbidden();
        $this->put(route('advertisements.update', $advertisement), $this->formData(['title' => 'Başkasının başlığı']))
            ->assertForbidden();
        $this->assertDatabaseHas('advertisements', ['id' => $advertisement->id, 'title' => 'Kış kampanyası']);

        $this->actingAs($owner)
            ->get(route('advertisements.edit', $advertisement))
            ->assertOk();
        $this->put(route('advertisements.update', $advertisement), $this->formData(['title' => 'Sahibin başlığı']))
            ->assertRedirect(route('advertisements.index'));
        $this->assertDatabaseHas('advertisements', ['id' => $advertisement->id, 'title' => 'Sahibin başlığı']);
    }

    public function test_ad_impressions_and_reads_skip_the_csrf_check(): void
    {
        // Tests normally skip CSRF checks, so the middleware runs here as it does on the site.
        $middleware = new class(app(), app('encrypter')) extends ValidateCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };
        $passes = function (string $uri) use ($middleware): bool {
            $request = Request::create($uri, 'POST');
            $request->setLaravelSession(app('session')->driver());

            try {
                $middleware->handle($request, fn () => response()->noContent());
            } catch (TokenMismatchException) {
                return false;
            }

            return true;
        };

        $this->assertTrue($passes('/advertisements/7/impression'));
        $this->assertTrue($passes('/advertisements/7/read'));
        $this->assertFalse($passes('/advertisements'));
        $this->assertFalse($passes('/contacts'));
        $this->assertFalse($passes('/posts/ornek/comments'));
    }

    public function test_company_name_is_required_when_creating_advertisement(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('advertisements.store'), $this->formData(['advertiser_company_name' => '']))
            ->assertSessionHasErrors('advertiser_company_name');
    }

    public function test_html_creative_is_saved_and_rendered_in_an_opaque_sandbox(): void
    {
        $owner = User::factory()->create();
        $advertisement = $this->createAdvertisement($owner);
        $html = '<div style="color:red">HTML campaign</div><script>alert(1)</script>';

        $this->actingAs($owner)
            ->put(route('advertisements.update', $advertisement), $this->formData(['html_code' => $html]))
            ->assertRedirect(route('advertisements.index'));

        $this->assertSame($html, $advertisement->fresh()->html_code);
        $rendered = view('advertisements._html-creative', ['creativeAd' => $advertisement->fresh(), 'preview' => true])->render();
        $this->assertStringContainsString('sandbox="allow-scripts"', $rendered);
        $this->assertStringContainsString('srcdoc=', $rendered);
        $this->assertStringNotContainsString('allow-same-origin', $rendered);
        $this->assertStringNotContainsString('allow-top-navigation', $rendered);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $rendered);
    }

    public function test_advertisement_copy_can_be_empty_and_creative_dimensions_are_read(): void
    {
        $owner = User::factory()->create();
        $advertisement = $this->createAdvertisement($owner);
        $html = '<div style="width:400px;height:180px">Kampanya</div>';
        $this->actingAs($owner)
            ->put(route('advertisements.update', $advertisement), $this->formData([
                'title' => '', 'description' => '', 'html_code' => $html,
            ]))
            ->assertRedirect(route('advertisements.index'));
        $advertisement->refresh();
        $this->assertSame('', $advertisement->title);
        $this->assertSame('', $advertisement->description);
        $this->assertSame(['width' => 400, 'height' => 180], $advertisement->creativeDimensions());
        $advertisement->html_code = '<svg width="0" height="0"></svg><div style="width:400px;height:180px">Kampanya</div>';
        $this->assertSame(['width' => 400, 'height' => 180], $advertisement->creativeDimensions());
    }

    private function createAdvertisement(User $owner): Advertisement
    {
        return Advertisement::create([
            'user_id' => $owner->id,
            'advertiser_company_name' => 'Örnek Teknoloji A.Ş.',
            'title' => 'Kış kampanyası',
            'description' => 'Kampanya açıklaması.',
            'target_url' => 'https://example.com/kampanya',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(5),
            'status' => 'approved',
            'billing_type' => 'free',
            'payment_status' => 'pending',
        ]);
    }

    private function formData(array $overrides = []): array
    {
        return [
            'advertiser_company_name' => 'Örnek Teknoloji A.Ş.',
            'title' => 'Kış kampanyası',
            'description' => 'Kampanya açıklaması.',
            'target_url' => 'https://example.com/kampanya',
            'button_text' => 'İncele',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
            ...$overrides,
        ];
    }
}
