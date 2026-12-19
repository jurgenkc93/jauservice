<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ServiceCatalog;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use UnexpectedValueException;

class ServiceCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('catalog');
    }

    public function test_imports_edits_and_revision_once_and_keeps_later_database_changes(): void
    {
        $legacy = ['revision' => 17, 'families' => config('catalog.families')];
        $legacy['families']['sitios']['label'] = 'Mi catálogo guardado';
        unset($legacy['families']['informacion']);
        $disk = Storage::disk('catalog');
        $disk->put('catalog.json', json_encode($legacy, JSON_THROW_ON_ERROR));
        $this->seed(ServiceCatalogSeeder::class);
        $this->assertEquals($legacy, app(ServiceCatalog::class)->read());
        $this->assertDatabaseCount('service_catalogs', 2);
        $this->assertDatabaseCount('catalog_packages', 9);
        $this->assertDatabaseCount('catalog_services', 12);

        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $url = '/administracion/catalogos/sitios/paquetes/express';
        $this->putJson($url, [
            'revision' => 17, 'name' => 'Express actualizado', 'result' => 'Una página',
            'price' => 'Bajo cotización', 'scope' => ['Página adaptable'],
        ])->assertOk()->assertJsonPath('revision', 18);
        $this->assertDatabaseHas('catalog_packages', [
            'code' => 'express', 'modes' => null, 'price' => 'Bajo cotización', 'maintenance' => null,
        ]);
        $this->assertEquals($legacy, $disk->json('catalog.json'));
        $this->seed(ServiceCatalogSeeder::class);
        $this->get('/')->assertOk()->assertSee('Express actualizado')->assertDontSee('Miniapp web');
        $this->assertDatabaseHas('catalog_state', ['revision' => 18]);
        $this->assertDatabaseCount('catalog_packages', 9);
    }

    public function test_reseeding_does_not_recreate_deleted_catalogs_or_their_children(): void
    {
        $this->seed(ServiceCatalogSeeder::class);
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        foreach (array_keys(config('catalog.families')) as $revision => $code) {
            $this->deleteJson('/administracion/catalogos/'.$code, [
                'revision' => $revision, 'confirm' => true,
            ])->assertOk()->assertJsonPath('family', null);
        }

        $this->seed(ServiceCatalogSeeder::class);
        $this->assertDatabaseCount('service_catalogs', 0);
        $this->assertDatabaseCount('catalog_packages', 0);
        $this->assertDatabaseCount('catalog_services', 0);
        $this->assertSame(['revision' => 3, 'families' => []], app(ServiceCatalog::class)->read());
        $this->get('/')->assertOk()->assertDontSee('Express Plus');
    }

    public function test_invalid_import_can_be_retried_without_replacing_the_file_with_defaults(): void
    {
        $data = ['revision' => 5, 'families' => config('catalog.families')];
        $data['families']['sistemas']['packages']['desarrollo']['setup'] = 'inexistente';
        $disk = Storage::disk('catalog');
        $disk->put('catalog.json', json_encode($data, JSON_THROW_ON_ERROR));
        try {
            app()->call([new ServiceCatalogSeeder, 'run']);
            $this->fail('Debe rechazarse un servicio inexistente.');
        } catch (UnexpectedValueException $e) {
            $this->assertStringContainsString('sistemas/desarrollo', $e->getMessage());
        }
        $this->assertDatabaseHas('catalog_state', ['id' => 1, 'revision' => null]);
        $this->assertDatabaseCount('service_catalogs', 0);
        $this->assertEquals($data, $disk->json('catalog.json'));

        $data['families']['sistemas']['packages']['desarrollo']['setup'] = 'despliegue';
        $disk->put('catalog.json', json_encode($data, JSON_THROW_ON_ERROR));
        $this->seed(ServiceCatalogSeeder::class);
        $this->assertEquals($data, app(ServiceCatalog::class)->read());
    }
}
