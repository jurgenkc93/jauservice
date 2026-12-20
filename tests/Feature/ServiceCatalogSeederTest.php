<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ServiceCatalog;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_initial_service_prices_are_preserved_by_family_and_billing_period(): void
    {
        $this->seed(ServiceCatalogSeeder::class);
        $families = app(ServiceCatalog::class)->read()['families'];
        $expected = [
            'sitios' => [
                'setup' => ['modalidades' => null, 'publicacion' => '$300'],
                'maintenance' => ['hospedaje' => '$149/mes', 'estatico' => '$590/mes'],
                'extras' => ['dominio' => '$600', 'formulario' => '$700', 'cambios' => 'Bajo cotización'],
            ],
            'informacion' => [
                'setup' => ['administrable' => '$1,500', 'miniapp' => '$3,500', 'local' => null, 'foro' => null],
                'maintenance' => ['administrable' => '$1,790/mes', 'miniapp' => '$3,490/mes',
                    'local' => '$900 por intervención', 'foro' => 'Bajo cotización'],
                'extras' => ['funciones' => 'Bajo cotización', 'soporte' => 'Bajo cotización'],
            ],
            'sistemas' => [
                'setup' => ['entrega' => null, 'despliegue' => '$6,500'],
                'maintenance' => ['aplicacion' => '$3,490/mes', 'servidor' => '$5,490/mes'],
                'extras' => ['desarrollo' => 'Bajo cotización', 'infraestructura' => 'Bajo cotización'],
            ],
        ];
        foreach ($expected as $id => $groups) {
            foreach ($groups as $type => $prices) {
                $actual = array_map(fn ($s) => $s['price'] ?? null, $families[$id]['services'][$type]);
                $this->assertSame($prices, $actual, "$id/$type");
            }
        }
    }

    public function test_updates_legacy_json_once_and_keeps_later_database_changes(): void
    {
        $legacy = ['revision' => 17, 'families' => config('catalog.families')];
        $legacy['families']['sitios']['label'] = 'Mi catálogo guardado';
        unset($legacy['families']['informacion']);
        // A legacy catalog still has five static packages and a single support plan.
        unset($legacy['families']['sitios']['packages']['express-mini'], $legacy['families']['sitios']['services']['maintenance']['hospedaje']);
        foreach (array_keys($legacy['families']['sitios']['packages']) as $code) {
            $legacy['families']['sitios']['packages'][$code]['maintenance'] = ['estatico'];
        }
        $disk = Storage::disk('catalog');
        $disk->put('catalog.json', json_encode($legacy, JSON_THROW_ON_ERROR));
        $this->seed(ServiceCatalogSeeder::class);
        $expected = config('catalog.families');
        unset($expected['informacion']);
        $expected['sitios']['label'] = 'Mi catálogo guardado';
        $this->assertEquals(['revision' => 18, 'families' => $expected], app(ServiceCatalog::class)->read());
        $this->assertDatabaseCount('service_catalogs', 2);
        $this->assertDatabaseCount('catalog_packages', 10);
        $this->assertDatabaseCount('catalog_services', 13);

        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $url = '/administracion/catalogos/sitios/paquetes/express';
        $this->putJson($url, [
            'revision' => 18, 'name' => 'Express actualizado', 'result' => 'Una página',
            'price' => 'Bajo cotización', 'scope' => ['Página adaptable'],
        ])->assertOk()->assertJsonPath('revision', 19);
        $this->assertDatabaseHas('catalog_packages', [
            'code' => 'express', 'modes' => null, 'price' => 'Bajo cotización', 'maintenance' => null,
        ]);
        $this->assertEquals($legacy, $disk->json('catalog.json'));
        $this->seed(ServiceCatalogSeeder::class);
        $this->get('/')->assertOk()->assertSee('Express actualizado')->assertDontSee('Miniapp web');
        $this->assertDatabaseHas('catalog_state', ['revision' => 19]);
        $this->assertDatabaseCount('catalog_packages', 10);
    }

    public function test_consolidation_patches_an_initialized_database_without_replacing_custom_data(): void
    {
        $this->seed(ServiceCatalogSeeder::class);
        $catalog = app(ServiceCatalog::class);
        $catalog->change(0, function (&$families) {
            $sites = &$families['sitios'];
            unset($sites['packages']['express-mini'], $sites['services']['maintenance']['hospedaje']);
            foreach ($sites['packages'] as &$package) {
                $package['maintenance'] = ['estatico'];
            }
            $sites['packages']['express']['modes']['Solo archivos'] = '$1,025';
            $sites['packages']['express']['scope'] = ['Texto personalizado'];
            $sites['services']['extras']['dominio']['price'] = '$650';
            return 'sitios';
        });
        $catalog->change(1, function (&$families) {
            $families['informacion']['packages']['miniapp']['term'] = '1 mes';
            unset($families['informacion']['packages']['foro']);
            return 'informacion';
        });
        $catalog->change(2, function (&$families) {
            $families['sistemas']['packages']['plataforma']['price'] = 'Bajo cotización';
            unset($families['sistemas']['packages']['plataforma']['term']);
            return 'sistemas';
        });
        DB::table('catalog_state')->update(['seed_version' => 0]);
        Storage::disk('catalog')->put('catalog.json', 'invalid legacy data');
        $this->seed(ServiceCatalogSeeder::class);
        $after = $catalog->read();
        $this->assertSame(4, $after['revision']);
        $sites = $after['families']['sitios'];
        $this->assertSame(array_keys(config('catalog.families.sitios.packages')), array_keys($sites['packages']));
        $this->assertSame('$600', $sites['packages']['express-mini']['price']);
        $this->assertSame('$149/mes', $sites['services']['maintenance']['hospedaje']['price']);
        $this->assertSame(['hospedaje', 'estatico'], $sites['packages']['express']['maintenance']);
        $this->assertSame('$1,025', $sites['packages']['express']['modes']['Solo archivos']);
        $this->assertSame(['Texto personalizado'], $sites['packages']['express']['scope']);
        $this->assertSame('$650', $sites['services']['extras']['dominio']['price']);
        $this->assertSame('3 semanas a 1 mes y 1 semana', $after['families']['informacion']['packages']['miniapp']['term']);
        $this->assertArrayNotHasKey('foro', $after['families']['informacion']['packages']);
        $this->assertSame('Bajo cotización por fase', $after['families']['sistemas']['packages']['plataforma']['price']);
        $this->assertSame('Según diagnóstico', $after['families']['sistemas']['packages']['plataforma']['term']);
        $catalog->change(4, function (&$families) {
            unset($families['sitios']['packages']['express-mini']);
            return 'sitios';
        });
        $this->seed(ServiceCatalogSeeder::class);
        $this->assertArrayNotHasKey('express-mini', $catalog->read()['families']['sitios']['packages']);
        $this->assertDatabaseHas('catalog_state', ['seed_version' => 1, 'revision' => 5]);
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
        $this->assertDatabaseHas('catalog_state', ['id' => 1, 'revision' => null, 'seed_version' => 0]);
        $this->assertDatabaseCount('service_catalogs', 0);
        $this->assertEquals($data, $disk->json('catalog.json'));

        $data['families']['sistemas']['packages']['desarrollo']['setup'] = 'despliegue';
        $disk->put('catalog.json', json_encode($data, JSON_THROW_ON_ERROR));
        $this->seed(ServiceCatalogSeeder::class);
        $this->assertEquals($data, app(ServiceCatalog::class)->read());
    }
}
