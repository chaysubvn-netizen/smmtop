<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckBlockedIp;
use Inertia\Inertia;
use Tests\TestCase;

class InstallPageTest extends TestCase
{
    public function test_install_page_embeds_the_initial_page_and_asset_version(): void
    {
        $this->withoutMiddleware(CheckBlockedIp::class);
        config()->set('domains.main_site', '127.0.0.1');
        config()->set('domains.main_site_aliases', 'localhost');

        $response = $this
            ->withServerVariables(['HTTP_HOST' => '127.0.0.1'])
            ->get('/install');

        $response
            ->assertOk()
            ->assertSee('<script data-page="app" type="application/json">', false)
            ->assertSee('window.__INERTIA_VERSION__', false)
            ->assertSee(Inertia::getVersion(), false);
    }
}
