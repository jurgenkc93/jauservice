<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\QuoteCatalog;
use App\Services\ServiceCatalog;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogEditorTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/administracion/catalogos';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('catalog');
        $this->seed(ServiceCatalogSeeder::class);
    }

    public function test_only_superadmins_can_see_and_use_the_editor(): void
    {
        $this->get(self::BASE)->assertRedirect('/');
        $this->get('/login')->assertDontSee('data-page="catalogos"', false);
        $routes = [
            ['getJson', ''], ['postJson', ''], ['putJson', '/sitios'], ['deleteJson', '/sitios'],
            ['postJson', '/sitios/paquetes'], ['putJson', '/sitios/paquetes/express'], ['deleteJson', '/sitios/paquetes/express'],
        ];
        foreach ($routes as [$method, $path]) {
            $this->$method(self::BASE.$path)->assertUnauthorized();
        }
        foreach ([[], ['access_role' => 'trusted'], ['is_admin' => true]] as $attributes) {
            $this->actingAs(User::factory()->create($attributes));
            $this->get('/tareas')->assertOk()->assertDontSee('data-page="catalogos"', false);
            foreach ($routes as [$method, $path]) {
                $this->$method(self::BASE.$path)->assertForbidden();
            }
        }
        $this->assertDatabaseHas('catalog_state', ['revision' => 0]);
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $this->get('/inicio')->assertOk()->assertSee('data-page="catalogos"', false);
        $this->get(self::BASE)->assertOk()->assertSee('Nuevo catálogo')->assertSee('Editar paquete');
        $this->get('/')->assertOk()->assertDontSee('catalog-editor')->assertDontSee('editor-data');
    }

    public function test_the_public_page_tracks_saved_catalogs_and_packages_without_exposing_editor_data(): void
    {
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $family = ['label' => 'Diseño', 'theme' => 'sitios', 'goal' => 'Mostrar', 'intro' => 'Nuestros diseños'];
        $key = $this->postJson(self::BASE, ['revision' => 0] + $family)->assertOk()->json('family');
        $url = self::BASE.'/'.$key;
        $this->get('/')->assertDontSee('Nuestros diseños');
        $this->putJson($url, ['revision' => 1, 'label' => 'Diseño interactivo'] + $family)->assertOk();
        $package = ['name' => 'Arte <script>', 'price' => '$500', 'result' => 'Una pieza', 'scope' => ['Entrega digital']];
        $this->postJson($url.'/paquetes', ['revision' => 2] + $package)->assertOk();
        $saved = app(ServiceCatalog::class)->read();
        $this->assertDatabaseHas('catalog_packages', ['name' => 'Arte <script>']);
        Storage::disk('catalog')->assertMissing('catalog.json');
        $packageUrl = $url.'/paquetes/'.array_key_first($saved['families'][$key]['packages']);
        $this->get('/')->assertSee('Diseño interactivo')->assertSee('Arte <script>')->assertDontSee('Arte <script>', false)
            ->assertSee('Entrega digital')->assertSee('Express Plus');
        $this->putJson($packageUrl, ['revision' => 2] + $package)->assertConflict();
        $this->putJson($packageUrl, ['revision' => 3, 'name' => 'Pieza final'] + $package)->assertOk();
        $this->assertDatabaseHas('catalog_packages', ['name' => 'Pieza final']);
        $this->get('/')->assertSee('Pieza final')->assertDontSee('Arte <script>');
        $this->deleteJson($packageUrl, ['revision' => 4])->assertUnprocessable();
        $this->deleteJson($packageUrl, ['revision' => 4, 'confirm' => true])->assertOk();
        $this->assertDatabaseMissing('catalog_packages', ['name' => 'Pieza final']);
        $this->get('/')->assertDontSee('Diseño interactivo');
        $this->deleteJson($url, ['revision' => 5, 'confirm' => true])->assertOk();
        $this->assertDatabaseMissing('service_catalogs', ['code' => $key]);
        $this->get(self::BASE)->assertDontSee('Diseño interactivo');
        $this->get('/')->assertSee('Express Plus')->assertSee('Miniapp web');
    }

    public function test_hidden_packages_remain_editable_and_quotable_until_republished(): void
    {
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $url = self::BASE.'/informacion/paquetes/miniapp';
        $package = config('catalog.families.informacion.packages.miniapp');
        $this->assertDatabaseHas('catalog_packages', ['code' => 'miniapp', 'is_visible' => true]);
        $this->putJson($url, ['revision' => 0, 'visible' => 'invalid'] + $package)
            ->assertJsonValidationErrors('visible');
        $this->putJson($url, ['revision' => 0, 'visible' => false] + $package)->assertOk();
        $this->putJson($url, ['revision' => 0, 'visible' => true] + $package)->assertConflict();
        $this->putJson($url, ['revision' => 1] + $package)->assertOk();
        $this->seed(ServiceCatalogSeeder::class);
        $this->assertDatabaseHas('catalog_packages', ['code' => 'miniapp', 'is_visible' => false]);
        $this->get(self::BASE)->assertOk()->assertSee('Miniapp web')->assertSee('Oculto en portada');
        $this->get('/')->assertOk()->assertDontSee('Miniapp web')->assertDontSee('data-package="miniapp"', false)
            ->assertDontSee('$15,000–$27,500')->assertDontSee('$3,500')->assertSee('Sitio administrable');
        $this->assertArrayHasKey('informacion/miniapp', app(QuoteCatalog::class)->options());
        $this->putJson($url, ['revision' => 2, 'visible' => true] + $package)->assertOk();
        $this->get('/')->assertOk()->assertSee('Miniapp web')->assertSee('$15,000–$27,500')->assertSee('$3,500');
    }

    public function test_hidden_steps_and_empty_families_leave_no_broken_navigation(): void
    {
        DB::table('catalog_packages')->whereIn('code', ['plataforma', 'express-plus'])->update(['is_visible' => false]);
        $this->get('/')->assertOk()->assertDontSee('etapa-plataforma')->assertDontSee('consulta la siguiente etapa')
            ->assertDontSee('Express Plus')->assertSee('Desarrollo a medida')->assertSee('Hospedaje gestionado')
            ->assertSee('Despliegue inicial estándar opcional');

        DB::table('catalog_packages')->whereIn('code', ['brief', 'diagnostico', 'desarrollo'])->update(['is_visible' => false]);
        $this->get('/')->assertOk()->assertDontSee('href="#sistemas"', false)
            ->assertDontSee('data-family="sistemas"', false)->assertDontSee('id="sistemas"', false)
            ->assertSee('Miniapp web');

        DB::table('catalog_packages')->update(['is_visible' => false]);
        $this->get('/')->assertOk()->assertDontSee('data-package=', false)->assertDontSee('data-family=', false)
            ->assertDontSee('Filtrar paquetes')->assertSee('Escríbenos para consultar los servicios disponibles.')
            ->assertSee('Iniciar conversación en WhatsApp')->assertDontSee('id="formulario-proyecto"', false);
    }

    public function test_invalid_values_and_removal_of_services_in_use_leave_the_catalog_intact(): void
    {
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $url = self::BASE.'/sitios';
        $family = ['revision' => 0, 'theme' => 'sitios'] + config('catalog.families.sitios');
        $family['services'] = ['maintenance' => []];
        $this->putJson($url, $family)->assertUnprocessable()->assertJsonValidationErrors('services');
        $package = ['revision' => 0, 'name' => 'Prueba', 'result' => 'Ejemplo', 'scope' => ['Una entrega']];
        $this->postJson($url.'/paquetes', $package)->assertJsonValidationErrors('price');
        $this->postJson($url.'/paquetes', $package + ['price' => '$1', 'setup' => 'inexistente'])->assertUnprocessable();
        $this->postJson($url.'/paquetes', $package + ['price' => '$1', 'icon' => 'bad-icon'])->assertUnprocessable();
        $this->postJson($url.'/paquetes', $package + ['modes' => [['name' => 'A', 'price' => '$1'], ['name' => 'A', 'price' => '$2']]])->assertUnprocessable();
        $this->assertDatabaseHas('catalog_state', ['revision' => 0]);
        $this->assertEquals(config('catalog.families'), app(ServiceCatalog::class)->read()['families']);
    }
}
