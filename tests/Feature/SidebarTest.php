<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_module_navigation_matches_the_workspace_and_marks_the_current_section(): void
    {
        Storage::fake('catalog');
        $this->seed(ServiceCatalogSeeder::class);
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $links = static function (string $html) {
            preg_match_all('/data-page="([^"]+)"/', $html, $pages);

            return $pages[1];
        };
        $workspace = $links($this->get('/inicio')->assertOk()->getContent());
        foreach ([
            'marketing.index' => 'marketing', 'calculator.settings' => 'cotizador',
            'calculator.index' => 'cotizador', 'catalog.index' => 'catalogos',
            'examples.index' => 'ejemplos', 'examples.create' => 'ejemplos',
            'portfolio.edit' => 'portafolio', 'jobs.index' => 'clientes',
        ] as $route => $active) {
            $response = $this->get(route($route))->assertOk()
                ->assertSee('data-module="'.$active.'"', false)
                ->assertSee('class="active" aria-current="page"', false);
            $this->assertSame($workspace, $links($response->getContent()), $route);
        }
        $this->get('/')->assertOk()->assertDontSee('data-module=', false)->assertDontSee('sidebar.js');
    }

    public function test_guest_and_basic_accounts_do_not_gain_administrative_links(): void
    {
        Storage::fake('catalog');
        $this->seed(ServiceCatalogSeeder::class);
        $this->get('/cotizador')->assertOk()->assertDontSee('sidebar.js')->assertDontSee('data-page=', false);
        $this->actingAs(User::factory()->create());
        foreach (['/marketing', '/cotizador'] as $url) {
            $this->get($url)->assertOk()->assertSee('data-page="marketing"', false)
                ->assertSee('data-page="tareas"', false)->assertDontSee('data-page="negocios"', false)
                ->assertDontSee('data-page="catalogos"', false)->assertDontSee('data-page="cotizador"', false)
                ->assertDontSee('data-page="usuarios"', false);
        }
    }
}
