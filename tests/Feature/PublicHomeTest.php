<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_is_identical_with_or_without_a_session(): void
    {
        $home = $this->get('/')->assertOk()->assertViewIs('welcome')
            ->assertSee('¿Qué necesitas')->assertDontSee('/login')
            ->assertDontSee('JauSession')->assertDontSee('workspace.js')->getContent();
        $admin = User::factory()->create(['is_admin' => true]);
        $response = $this->actingAs($admin)->get('/')->assertOk()->assertDontSee($admin->email);
        $this->assertSame($home, $response->getContent());
        $this->get('/inicio')->assertOk()->assertViewIs('workspace');
    }

    public function test_public_catalog_contents_are_present_without_javascript(): void
    {
        $html = $this->get('/')->assertOk()
            ->assertDontSee('Comparador')->assertDontSee('data-compare')
            ->assertDontSee('Express vs. Express Plus')->assertDontSee('catalog-data')
            ->getContent();
        foreach (config('catalog.families') as $family) {
            $this->assertStringContainsString(e($family['goal']), $html);
            foreach ($family['packages'] as $package) {
                foreach (['name', 'result', 'term', 'price'] as $key) {
                    if (isset($package[$key])) $this->assertStringContainsString(e($package[$key]), $html);
                }
                foreach (['scope', 'limits', 'exclusions'] as $key) {
                    foreach ($package[$key] ?? [] as $line) $this->assertStringContainsString(e($line), $html);
                }
            }
            foreach ($family['services'] as $group) {
                foreach ($group as $service) {
                    $this->assertStringContainsString(e($service['name']), $html);
                    if (isset($service['price'])) $this->assertStringContainsString(e($service['price']), $html);
                    $this->assertStringContainsString(e($service['detail']), $html);
                }
            }
        }
    }

    public function test_catalog_renders_five_packages_per_family_when_supplied(): void
    {
        $expected = [];
        foreach (config('catalog.families') as $id => $family) {
            $expected[] = 'id="'.$id.'-title"';
            $packages = [];
            foreach (range(1, 5) as $index) {
                $key = "test-$id-$index";
                $packages[$key] = [
                    'name' => "Prueba $key",
                    'result' => "Resultado $key",
                    'price' => "Precio $key",
                    'term' => "Plazo $key",
                    'limits' => ["Límite $key"],
                    'scope' => ["Entregable $key"],
                    'exclusions' => ["Exclusión $key"],
                ];
                array_push($expected, 'data-package="'.$key.'"', "Prueba $key", "Límite $key",
                    "Resultado $key", "Precio $key", "Plazo $key", "Entregable $key", "Exclusión $key");
            }
            config(["catalog.families.$id.packages" => $packages]);
        }
        $html = $this->get('/')->assertOk()->assertSeeInOrder($expected, false)
            ->assertDontSee('class="example"', false)->getContent();
        $this->assertSame(15, substr_count($html, 'data-package="'));
    }

    public function test_public_catalog_shows_all_supplied_prices_and_delivery_options(): void
    {
        $this->app['env'] = 'production';
        $html = $this->get('/')->assertOk()
            ->assertDontSee('Propuesta local')->assertDontSee('Ejemplo de uso')->getContent();
        $this->assertSame(13, substr_count($html, 'data-package="'));
        $this->assertSame(15, substr_count($html, 'data-price>'));
        foreach (config('catalog.families') as $family) {
            foreach ($family['packages'] as $package) {
                foreach ($package['modes'] ?? [$package['price']] as $price) {
                    $this->assertStringContainsString('<strong data-price>'.e($price).'</strong>', $html);
                }
            }
        }
    }

    public function test_public_catalog_links_to_business_whatsapp_without_a_quote_form(): void
    {
        $response = $this->get('/')->assertOk()
            ->assertSeeInOrder(['<h3 id="sitios-title">Páginas Estáticas', '<h3 id="informacion-title">Sitios editables y herramientas simples', '<h3 id="sistemas-title">Software a la medida'], false)
            ->assertDontSee('Cotizar')->assertDontSee('Copiar solicitud')->assertDontSee('data-quote');
        $html = rawurldecode(html_entity_decode($response->getContent()));
        $this->assertStringContainsString('class="talk" href="https://wa.me/522721281028?text=Hola, JauService.', $html);
        $this->assertStringContainsString('Me interesa Express Plus de Páginas Estáticas. Modalidad: Con publicación inicial.', $html);
        $this->assertStringContainsString('Me interesa Miniapp web de Sitios Editables.', $html);
        $this->assertStringContainsString("Me interesa Primer módulo de Software a la medida.\n\nProblema que quiero resolver", $html);
    }

    public function test_guests_return_to_home_except_on_explicit_access_and_invitation_links(): void
    {
        foreach (['/inicio', '/tareas', '/usuarios', '/colaboradores'] as $path) {
            $this->get($path)->assertRedirect('/');
        }
        $this->getJson('/api/workspace-tasks')->assertUnauthorized();
        $this->get('/login')->assertOk()->assertViewIs('workspace');
        $this->get('/invitaciones/'.str_repeat('a', 64))->assertOk()->assertViewIs('workspace');
    }
}
