<?php

namespace Tests\Feature;

use App\Models\ExampleSite;
use App\Models\User;
use Database\Seeders\ExampleSiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleSiteTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/administracion/sitios-de-ejemplo';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('examples');
        $this->seed(ExampleSiteSeeder::class);
    }

    private function admin(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_seeding_is_repeatable_and_preserves_changes_and_trash(): void
    {
        $this->seed(ExampleSiteSeeder::class);
        $sites = ExampleSite::all();
        $this->assertCount(10, $sites);
        $this->assertSame(10, $sites->where('status', 'draft')->count());
        $this->assertSame(10, $sites->pluck('industry')->unique()->count());
        $this->assertSame(array_fill_keys(array_keys(ExampleSite::PACKAGES), 2), $sites->countBy('package')->all());
        $titles = [
            'Voltio Claro' => ['Presentación', 'Servicios', 'Contacto'],
            'Cuenta en Orden' => ['Presentación', 'Servicios', 'Contacto'],
            'Luz de Estudio' => ['Presentación', 'Sesiones', 'Galería', 'Contacto'],
            'Puente Idiomas' => ['Presentación', 'Clases', 'Preguntas frecuentes', 'Contacto'],
        ];
        foreach ($titles as $name => $expected) {
            $this->assertSame($expected, array_column($sites->firstWhere('name', $name)->sections, 'title'));
        }
        $sites[0]->update(['slug' => 'cambio']);
        $sites[1]->delete();
        $this->seed(ExampleSiteSeeder::class);
        $this->assertDatabaseCount('example_sites', 10);
        $this->assertSoftDeleted($sites[1]);
        $this->assertSame('cambio', $sites[0]->fresh()->slug);
    }

    public function test_production_rejects_the_sample_loader(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('solo está disponible en local');
        (new ExampleSiteSeeder)->run();
    }

    public function test_draft_page_and_cover_are_private_even_with_known_urls(): void
    {
        $site = ExampleSite::whereSlug('luz-de-estudio')->firstOrFail();
        $url = self::BASE.'/'.$site->id;
        $this->get('/ejemplos/luz-de-estudio')->assertNotFound();
        $this->get('/ejemplos/luz-de-estudio/portada')->assertNotFound();
        $this->getJson($url.'/vista-previa')->assertUnauthorized();
        $this->getJson($url.'/portada')->assertUnauthorized();
        $this->postJson(self::BASE.'/vista-previa')->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        foreach ([self::BASE, self::BASE.'/nuevo', $url.'/editar', $url.'/vista-previa', $url.'/portada'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->postJson(self::BASE)->assertForbidden();
        $this->postJson(self::BASE.'/vista-previa/'.$site->id)->assertForbidden();
        $this->putJson($url)->assertForbidden();
        $this->deleteJson($url)->assertForbidden();
        $this->postJson($url.'/restaurar')->assertForbidden();
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $this->get($url.'/vista-previa')->assertOk()->assertSee('Luz de Estudio')->assertSee($url.'/portada', false);
        $this->get($url.'/portada')->assertOk()->assertHeader('content-type', 'image/webp');
        $this->get('/ejemplos/luz-de-estudio')->assertNotFound();
    }

    public function test_editor_enforces_packages_limits_and_valid_section_content(): void
    {
        $this->admin();
        $this->get(self::BASE.'/nuevo')->assertOk()->assertDontSee('Express Mini');
        $site = ExampleSite::whereSlug('puente-idiomas')->firstOrFail();
        $url = self::BASE.'/'.$site->id;
        $data = $site->except('cover');
        $this->putJson($url, ['package' => 'express'] + $data)->assertJsonValidationErrors('sections');
        $this->postJson(self::BASE.'/vista-previa/'.$site->id, ['package' => 'express'] + $data)->assertJsonValidationErrors('sections');
        $this->assertSame('express-plus', $site->fresh()->package);
        $data['slug'] = 'nuevo';
        $this->postJson(self::BASE, ['package' => 'express-mini'] + $data)->assertJsonValidationErrors('package');
        $this->postJson(self::BASE, ['package' => 'express'] + $data)->assertJsonValidationErrors('sections');
        $this->postJson(self::BASE, ['sections' => [...$data['sections'], $data['sections'][0]]] + $data)->assertJsonValidationErrors('sections');
        $this->postJson(self::BASE, [
            'sections' => [['title' => '', 'content' => '']], 'contacts' => ['url' => 'https://example.org'],
            'status' => 'published', 'slug' => 'voltio-claro', 'accent_color' => 'red',
        ] + $data)->assertJsonValidationErrors(['sections.0.title', 'sections.0.content', 'contacts', 'status', 'slug', 'accent_color']);
        $this->putJson($url, ['package' => 'express', 'sections' => array_slice($data['sections'], 0, 3)] + $data)->assertOk();
        $this->assertSame('express', $site->fresh()->package);
    }

    public function test_create_reorder_preview_publish_archive_delete_and_restore(): void
    {
        $this->admin();
        $data = ExampleSite::whereSlug('voltio-claro')->firstOrFail()->toArray();
        $data['name'] = 'Prueba privada';
        $data['slug'] = 'prueba-privada';
        $data['cover'] = UploadedFile::fake()->createWithContent('foto.webp', file_get_contents(database_path('seeders/fixtures/portrait.webp')));
        $this->post(self::BASE.'/vista-previa', $data)->assertOk()->assertSee('data:image/webp');
        $this->assertDatabaseCount('example_sites', 10);
        $id = $this->postJson(self::BASE, $data)->assertCreated()->json('id');
        unset($data['cover']);
        $site = ExampleSite::findOrFail($id);
        Storage::disk('examples')->assertExists($site->cover);
        $url = self::BASE.'/'.$id;
        $public = '/ejemplos/prueba-privada';
        $this->get($url.'/editar')->assertOk()->assertSee('Prueba privada');
        $data['name'] = 'Demo cambiada';
        $data['status'] = 'visible';
        $data['sections'] = array_reverse($data['sections']);
        $this->postJson(self::BASE.'/vista-previa/'.$id, $data)->assertOk()->assertSee('Demo cambiada');
        $this->assertSame('Prueba privada', $site->fresh()->name);
        $this->get($public)->assertNotFound();
        $this->putJson($url, $data)->assertOk();
        $this->putJson($url, $data)->assertConflict();
        $this->assertEquals($data['sections'], $site->fresh()->sections);
        $this->get(self::BASE.'?package=express&status=visible')->assertOk()->assertSee('Demo cambiada')->assertDontSee('Voltio Claro');
        $this->get(self::BASE.'?package=express-plus')->assertOk()->assertSee('Puente Idiomas')->assertDontSee('Demo cambiada');
        auth()->logout();
        $page = $this->get($public)->assertOk()->assertSee('Demo cambiada')->assertSee('Simulado')
            ->assertDontSee('<form', false)->assertDontSee('<script', false)->assertDontSee('mailto:')->assertDontSee('wa.me');
        $this->assertSame(3, substr_count($page->getContent(), '<section '));
        $this->get($public.'/portada')->assertOk();
        $this->admin();
        $data['revision']++;
        $this->putJson($url, ['status' => 'archived'] + $data)->assertOk();
        $this->get($public)->assertNotFound();
        $this->get($public.'/portada')->assertNotFound();
        $data['revision']++;
        $this->putJson($url, $data)->assertOk();
        $this->deleteJson($url)->assertJsonValidationErrors('confirm');
        $this->delete($url, ['revision' => 4, 'confirm' => 1])->assertRedirect();
        $this->assertSoftDeleted($site);
        $this->get($public)->assertNotFound();
        $this->get($url.'/vista-previa')->assertNotFound();
        $this->get(self::BASE.'?trash=1')->assertOk()->assertSee('Demo cambiada');
        $this->post($url.'/restaurar', ['revision' => 4])->assertRedirect(self::BASE);
        $this->assertSame('draft', $site->fresh()->status);
        $this->get($public)->assertNotFound();
        $this->putJson($url, ['revision' => 5, 'remove_cover' => 1] + $data)->assertOk();
        Storage::disk('examples')->assertMissing($site->cover);
    }

    public function test_all_packages_validate_their_limits_and_preserve_order_after_creation(): void
    {
        $this->admin();
        foreach (ExampleSite::PACKAGES as $package => $name) {
            $source = ExampleSite::wherePackage($package)->firstOrFail();
            $data = $source->except('cover');
            $data['slug'] = 'nueva-'.$package;
            $limit = ExampleSite::LIMITS[$package];
            $data['sections'] = [];
            for ($i = 0; $i <= $limit; $i++) {
                $item = ['title' => 'Elemento '.$i, 'content' => 'Contenido de ejemplo'];
                if ($package === 'informativo') {
                    $item['path'] = 'pagina-'.$i;
                    $item['content'] = "Bloque A\nBloque B\nBloque C\nBloque D\nBloque E";
                }
                $data['sections'][] = $item;
            }
            $this->postJson(self::BASE, $data)->assertJsonValidationErrors('sections');
            $this->postJson(self::BASE.'/vista-previa', $data)->assertJsonValidationErrors('sections');
            array_pop($data['sections']);
            $id = $this->postJson(self::BASE, $data)->assertCreated()->json('id');
            $data['sections'] = array_reverse($data['sections']);
            $data['name'] = 'Edición '.$name;
            $this->putJson(self::BASE.'/'.$id, $data)->assertOk();
            $saved = ExampleSite::findOrFail($id);
            $this->assertSame($data['name'], $saved->name);
            $this->assertEquals($data['sections'], $saved->sections);
            $this->get(self::BASE.'?package='.$package.'&status=draft')->assertSee($data['name']);
            $this->get(self::BASE.'/'.$id.'/vista-previa')->assertOk()->assertSee('Elemento '.($limit - 1));
        }
    }

    public function test_landing_form_scope_and_package_conversions(): void
    {
        $this->admin();
        $site = ExampleSite::whereSlug('linea-norte-arquitectura')->firstOrFail();
        $url = self::BASE.'/'.$site->id;
        $data = $site->except('cover');
        $this->assertCount(7, $data['sections']);
        $this->get($url.'/vista-previa')->assertOk()->assertSee('Formulario simulado')->assertSee('method="dialog"', false);
        foreach (['fields' => array_keys(ExampleSite::FIELDS), 'form_index' => 7, 'layout' => 'otro', 'font' => 'otra', 'button' => 'otro'] as $key => $value) {
            $invalid = $data;
            $invalid['options'][$key] = $value;
            $this->putJson($url, $invalid)->assertJsonValidationErrors('options.'.$key);
        }
        $data['package'] = 'express';
        $data['contacts'] = ['email' => 'Escribir'];
        $this->putJson($url, $data)->assertJsonValidationErrors(['sections', 'options']);
        $data['sections'] = array_slice($data['sections'], 0, 3);
        $data['options'] = null;
        $this->putJson($url, $data)->assertJsonValidationErrors('package');
        $this->assertCount(7, $site->fresh()->sections);
        $this->putJson($url, ['convert_from' => 'landing'] + $data)->assertOk();
        $this->assertNull($site->fresh()->options);
        $this->get($url.'/vista-previa')->assertDontSee('<form', false);
    }

    public function test_internal_pages_have_unique_private_routes_and_follow_visibility(): void
    {
        $site = ExampleSite::whereSlug('punto-y-plano')->firstOrFail();
        $url = self::BASE.'/'.$site->id;
        $page = $url.'/vista-previa/portafolio';
        $public = '/ejemplos/punto-y-plano/portafolio';
        $this->get($public)->assertNotFound();
        $this->getJson($page)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->get($page)->assertForbidden();
        $this->admin();
        $this->get($page)->assertOk()->assertSee('Casa Duna')->assertSee($url.'/vista-previa/contacto', false)
            ->assertDontSee('/ejemplos/punto-y-plano', false)->assertDontSee('<form', false);
        $this->get($url.'/vista-previa/oculta')->assertNotFound();
        $data = $site->except('cover');
        foreach (['inicio', 'portada', 'fotos', 'otra/ruta', ''] as $path) {
            $invalid = $data;
            $invalid['sections'][1]['path'] = $path;
            $this->putJson($url, $invalid)->assertJsonValidationErrors('sections.1.path');
        }
        $this->putJson($url, ['contacts' => ['phone' => 'Llamar']] + $data)->assertJsonValidationErrors('contacts');
        $this->putJson($url, ['package' => 'express'] + $data)->assertJsonValidationErrors('sections.0');
        $this->putJson($url, ['status' => 'visible'] + $data)->assertOk();
        auth()->logout();
        $this->get($public)->assertOk()->assertSee('Casa Duna')->assertSee('/ejemplos/punto-y-plano/contacto', false);
        $this->get('/ejemplos/punto-y-plano/inicio')->assertOk()->assertDontSee('Casa Duna');
        $this->get('/ejemplos/punto-y-plano/otra')->assertNotFound();
        $this->admin();
        $this->putJson($url, ['revision' => 2, 'status' => 'archived'] + $data)->assertOk();
        $this->get($public)->assertNotFound();
    }

    public function test_information_section_limits_are_independent_per_page_and_apply_to_preview_and_save(): void
    {
        $this->admin();
        $site = ExampleSite::whereSlug('punto-y-plano')->firstOrFail();
        $url = self::BASE.'/'.$site->id;
        $preview = self::BASE.'/vista-previa/'.$site->id;
        $data = $site->except('cover');
        $this->assertCount(3, $data['sections'][1]['blocks']);
        foreach ($data['sections'] as $index => $page) {
            $data['sections'][$index]['blocks'] = [
                ['title' => 'Primera '.$index, 'content' => "A\nB\nC\nD"],
                ['title' => 'Segunda '.$index, 'content' => 'Texto de muestra'],
                ['title' => 'Tercera '.$index, 'content' => 'Última parte'],
            ];
        }
        $invalid = $data;
        $invalid['sections'][1]['blocks'][] = ['title' => 'Cuarta', 'content' => 'Fuera de límite'];
        $this->postJson($preview, $invalid)->assertJsonValidationErrors('sections.1.blocks');
        $this->putJson($url, $invalid)->assertJsonValidationErrors('sections.1.blocks');
        $this->postJson(self::BASE, ['slug' => 'prueba-limite'] + $invalid)->assertJsonValidationErrors('sections.1.blocks');
        $invalid = $data;
        $invalid['sections'][0]['blocks'] = [];
        $invalid['sections'][1]['blocks'][2]['content'] = '';
        $invalid['sections'][2]['content'] = 'Contenido extra';
        $this->putJson($url, $invalid)->assertJsonValidationErrors([
            'sections.0.blocks', 'sections.1.blocks.2.content', 'sections.2.content',
        ]);
        $this->assertSame($site->sections, $site->fresh()->sections);
        $data['sections'][1]['blocks'] = array_reverse($data['sections'][1]['blocks']);
        $this->postJson($preview, $data)->assertOk()->assertSeeInOrder(['Tercera 1', 'Segunda 1', 'Primera 1']);
        $this->putJson($url, $data)->assertOk();
        $this->assertEquals($data['sections'], $site->fresh()->sections);
        $this->get($url.'/vista-previa/portafolio')->assertSeeInOrder(['Tercera 1', 'Segunda 1', 'Primera 1'])
            ->assertDontSee('Primera 0')->assertDontSee('Primera 2');
        $this->get('/ejemplos/punto-y-plano/portafolio')->assertNotFound();
        $this->putJson($url, ['revision' => 2, 'status' => 'visible'] + $data)->assertOk();
        auth()->logout();
        foreach ($data['sections'] as $index => $page) {
            $response = $this->get('/ejemplos/punto-y-plano/'.$page['path'])->assertOk()->assertSee('Primera '.$index);
            $this->assertSame(3, substr_count($response->getContent(), '<section '));
        }
    }

    public function test_product_images_are_bound_to_their_site_and_kept_on_reorder(): void
    {
        $site = ExampleSite::whereSlug('casa-trama')->firstOrFail();
        $garden = ExampleSite::whereSlug('monte-claro-suministros')->firstOrFail();
        $this->assertCount(8, $site->sections);
        $this->assertCount(10, $garden->sections);
        $this->assertCount(10, $garden->photos());
        $this->assertCount(8, $site->photos());
        $url = self::BASE.'/'.$site->id;
        $public = '/ejemplos/casa-trama/fotos/';
        $this->get($public.'trama-1.webp')->assertNotFound();
        $this->getJson($url.'/fotos/trama-1.webp')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->get($url.'/fotos/trama-1.webp')->assertForbidden();
        $this->admin();
        $this->get($url.'/fotos/trama-1.webp')->assertOk();
        $this->get($url.'/fotos/monte-1.webp')->assertNotFound();
        $this->get(self::BASE.'/'.$garden->id.'/vista-previa')->assertOk()->assertSee('Consultar precio')
            ->assertSee('MXN')->assertDontSee('Carrito')->assertDontSee('<form', false);
        $data = $site->except('cover');
        $invalid = $data;
        $invalid['sections'][0]['photo'] = 'monte-1.webp';
        $invalid['sections'][1]['price'] = '-2';
        $invalid['sections'][2]['content'] = str_repeat('z', 281);
        $this->putJson($url, $invalid)->assertJsonValidationErrors(['sections.0.photo','sections.1.price','sections.2.content']);
        $data['sections'] = array_reverse($site->sections);
        $data['sections'][0]['upload'] = UploadedFile::fake()->createWithContent('nueva.webp', file_get_contents(database_path('seeders/fixtures/portrait.webp')));
        $this->post(self::BASE.'/vista-previa/'.$site->id, $data)->assertOk()->assertSee('data:image/webp');
        $this->assertSame($site->sections, $site->fresh()->sections);
        $data['status'] = 'visible';
        $this->putJson($url, $data)->assertOk();
        $saved = $site->fresh();
        $this->assertSame('trama-1.webp', $saved->sections[7]['photo']);
        $this->assertNotSame('trama-8.webp', $saved->sections[0]['photo']);
        Storage::disk('examples')->assertMissing('products/trama-8.webp');
        $this->get($public.$saved->sections[0]['photo'])->assertOk();
        $this->get($public.'monte-1.webp')->assertNotFound();
        $this->get('/ejemplos/casa-trama/portafolio')->assertNotFound();
        $this->delete($url, ['revision' => 2, 'confirm' => 1])->assertRedirect();
        $this->get($public.'trama-1.webp')->assertNotFound();
    }
}
