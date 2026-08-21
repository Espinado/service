<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_root_redirects_to_dashboard(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/dashboard');
    }

    public function test_login_redirects_to_public_dashboard(): void
    {
        $response = $this->get('/login');

        $response->assertRedirect('/dashboard');
    }

    public function test_guest_can_open_dashboard_and_vehicle_form(): void
    {
        $this->withoutVite();

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Карточки автомобилей')
            ->assertSee('Доступно обновление')
            ->assertSee('carVertical')
            ->assertSee('Интеграция появится позже');

        $this->get('/vehicles/create')
            ->assertOk()
            ->assertSee('Новая карточка автомобиля');
    }

    public function test_installable_application_assets_are_present(): void
    {
        $manifest = json_decode(
            file_get_contents(public_path('manifest.webmanifest')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $installScript = file_get_contents(resource_path('js/app.js'));
        $serviceWorker = file_get_contents(public_path('sw.js'));

        $this->assertSame('Автосервис', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/dashboard?source=pwa', $manifest['start_url']);
        $this->assertStringContainsString('dismissedForPageLoad', $installScript);
        $this->assertStringContainsString('registration.update()', $installScript);
        $this->assertStringContainsString('showNotification', $installScript);
        $this->assertStringContainsString('SKIP_WAITING', $serviceWorker);
        $this->assertStringContainsString('car-service-v6', $serviceWorker);
        $this->assertStringContainsString('RELEASE_CHECK_INTERVAL_MS = 30 * 1000', $installScript);
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertSame('/icons/icon-192-wrench-v2.png', $manifest['icons'][0]['src']);
        $this->assertFileExists(public_path('icons/icon-192-wrench-v2.png'));
        $this->assertFileExists(public_path('icons/icon-512-wrench-v2.png'));
    }

    public function test_application_version_endpoint_is_not_cached(): void
    {
        $response = $this->get('/app-version')
            ->assertOk()
            ->assertJsonStructure(['version']);

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
