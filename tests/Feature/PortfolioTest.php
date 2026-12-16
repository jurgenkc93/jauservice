<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PortfolioDocument;
use App\Support\PortfolioHtml;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Llave privada 2026';

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function draft(): array
    {
        $doc = PortfolioDocument::initial();
        $doc['profile'] = ['title' => 'Marina Pérez', 'subtitle' => 'Diseño'];
        $doc['sections'][0]['items'][] = [
            'title' => 'Investigadora', 'meta' => 'Desde 2024',
            'url' => 'https://example.org/', 'label' => 'Mi página',
            'html' => '<p>Proyectos de <strong>educación</strong></p><hr><ul><li>Comunicación</li></ul>',
        ];

        return $doc;
    }

    private function save(array $doc, int $revision = 0, ?UploadedFile $file = null)
    {
        $data = ['revision' => $revision, 'document' => json_encode($doc)];
        if ($file) {
            $data['image'] = $file;
        }

        return $this->post('/api/portafolio/borrador', $data, ['Accept' => 'application/json']);
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    public function test_only_admin_and_superadmin_can_use_the_editor_and_all_mutations(): void
    {
        $this->get('/administracion/portafolio')->assertRedirect('/login');
        $this->get('/portafolio')->assertOk()->assertDontSee('name="password"', false)->assertDontSee('JauSession');
        $actions = ['borrador', 'preview', 'publicar', 'retirar'];
        foreach ($actions as $action) {
            $this->postJson('/api/portafolio/'.$action)->assertUnauthorized();
        }
        foreach (['user', 'trusted'] as $role) {
            $this->actingAs(User::factory()->create(['access_role' => $role]));
            $this->get('/familia')->assertDontSee('data-page="portafolio"', false);
            $this->get('/administracion/portafolio')->assertForbidden();
            $this->get('/administracion/portafolio/imagen/file.png')->assertForbidden();
            foreach ($actions as $action) {
                $this->postJson('/api/portafolio/'.$action)->assertForbidden();
            }
        }
        $this->actingAs($this->admin())->get('/')->assertSee('data-page="portafolio"', false);
        $this->get('/administracion/portafolio')->assertOk()->assertSee('Experiencia laboral');
        $this->save($this->draft())->assertOk()->assertJsonPath('revision', 1);
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $this->get('/administracion/portafolio')->assertOk()->assertSee('Marina Pérez');
        $this->save($this->draft())->assertConflict();
        $this->save($this->draft(), 1)->assertOk();
    }

    public function test_publication_requires_password_and_is_isolated_from_future_edits(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $this->save($this->draft())->assertOk();
        $this->postJson('/api/portafolio/publicar', ['revision' => 1])->assertUnprocessable();
        $this->postJson('/api/portafolio/publicar', ['revision' => 1, 'password' => 'short'])->assertUnprocessable();
        $this->postJson('/api/portafolio/publicar', ['revision' => 1, 'password' => self::PASSWORD])
            ->assertOk()->assertDontSee(self::PASSWORD)->assertJsonPath('pending', false);
        $hash = DB::table('portfolios')->value('password_hash');
        $this->assertTrue(Hash::check(self::PASSWORD, $hash));
        auth()->logout();
        $this->get('/portafolio')->assertOk()->assertDontSee('Marina')->assertDontSee($hash)->assertHeader('X-Robots-Tag');
        $this->post('/portafolio/acceso', ['password' => 'incorrecta'])->assertStatus(422)->assertDontSee('Marina');
        $this->post('/portafolio/acceso', ['password' => self::PASSWORD])->assertRedirect('/portafolio');
        $this->get('/portafolio')->assertOk()->assertSee('Marina Pérez')->assertSee('<strong>educación</strong>', false)
            ->assertDontSee('Habilidades técnicas')->assertDontSee('Editar perfil')->assertDontSee('portfolio.js');
        $this->assertGuest();
        $this->getJson('/administracion/portafolio')->assertUnauthorized();
        $doc = $this->draft();
        $doc['profile']['title'] = 'Nuevo nombre';
        $this->actingAs($admin);
        $this->save($doc, 2)->assertOk()->assertJsonPath('pending', true);
        $this->get('/portafolio')->assertSee('Marina Pérez')->assertDontSee('Nuevo nombre');
        $this->postJson('/api/portafolio/publicar', ['revision' => 3])->assertOk();
        $this->get('/portafolio')->assertSee('Nuevo nombre')->assertDontSee('Marina Pérez');
        $this->postJson('/api/portafolio/publicar', ['revision' => 4, 'password' => 'Alternativa2026'])->assertOk();
        $this->get('/portafolio')->assertDontSee('Nuevo nombre');
        $this->post('/portafolio/acceso', ['password' => self::PASSWORD])->assertStatus(422);
        $this->post('/portafolio/acceso', ['password' => 'Alternativa2026'])->assertRedirect();
        $this->post('/portafolio/salir')->assertRedirect('/portafolio');
        $this->get('/portafolio')->assertDontSee('Nuevo nombre');
        $this->assertAuthenticatedAs($admin);
        $this->postJson('/api/portafolio/retirar', ['revision' => 5])->assertOk();
        $this->post('/portafolio/acceso', ['password' => 'Alternativa2026'])->assertNotFound();
        $this->get('/administracion/portafolio')->assertSee('Nuevo nombre');
    }

    public function test_access_attempts_are_limited(): void
    {
        $this->actingAs($this->admin());
        $this->save($this->draft())->assertOk();
        $this->postJson('/api/portafolio/publicar', ['revision' => 1, 'password' => self::PASSWORD])->assertOk();
        auth()->logout();
        for ($i = 0; $i < 6; $i++) {
            $this->post('/portafolio/acceso', ['password' => 'incorrecta'])->assertStatus(422);
        }
        $this->post('/portafolio/acceso', ['password' => 'incorrecta'])->assertStatus(429);
    }

    public function test_images_are_private_and_old_images_survive_only_while_published(): void
    {
        Storage::fake('portfolio');
        $this->actingAs($this->admin());
        $doc = $this->draft();
        $doc['profile']['image'] = 'upload';
        $this->save($doc, 0, UploadedFile::fake()->createWithContent('test.svg', '<svg/>'))->assertUnprocessable();
        $this->save($doc, 0, $this->photo()->size(5121))->assertUnprocessable();
        $first = $this->save($doc, 0, $this->photo())->assertOk()->json('document.profile.image');
        $this->get('/administracion/portafolio/imagen/'.$first)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->postJson('/api/portafolio/publicar', ['revision' => 1, 'password' => self::PASSWORD])->assertOk();
        $second = $this->save($doc, 2, $this->photo())->assertOk()->json('document.profile.image');
        $this->get('/portafolio/imagen/'.$first)->assertNotFound();
        $this->post('/portafolio/acceso', ['password' => self::PASSWORD])->assertRedirect();
        $this->get('/portafolio/imagen/'.$first)->assertOk();
        $this->get('/portafolio/imagen/'.$second)->assertNotFound();
        $this->get('/administracion/portafolio/imagen/'.$first)->assertNotFound();
        $this->postJson('/api/portafolio/publicar', ['revision' => 3])->assertOk();
        Storage::disk('portfolio')->assertMissing($first)->assertExists($second);
        $this->get('/portafolio/imagen/'.$first)->assertNotFound();
        $this->get('/portafolio/imagen/'.$second)->assertOk();
        $this->postJson('/api/portafolio/retirar', ['revision' => 4])->assertOk();
        $this->get('/portafolio/imagen/'.$second)->assertNotFound();
        $this->save($this->draft(), 5)->assertOk();
        Storage::disk('portfolio')->assertMissing($second);
    }

    public function test_safe_html_preview_validation_and_persistence(): void
    {
        $this->actingAs($this->admin());
        $raw = '<h3 style="color:red">Diseño</h3><br><ol><li>UX</li></ol><b>Web</b><script>bad()</script>'
            .'<a href="javascript:bad()">sin enlace</a><a href="https://example.org/" onclick="bad()">Ver</a><img src="bad">';
        $clean = '<h3>Diseño</h3><br><ol><li>UX</li></ol><b>Web</b>sin enlace<a href="https://example.org/" target="_blank" rel="noopener noreferrer">Ver</a>';
        $this->postJson('/api/portafolio/preview', ['html' => $raw])->assertOk()->assertJsonPath('html', $clean);
        $this->assertSame($clean, PortfolioHtml::clean($clean));
        $doc = $this->draft();
        $doc['profile']['html'] = $raw;
        $this->save($doc)->assertOk()->assertJsonPath('document.profile.html', $clean);
        foreach (['image' => '../private.png', 'url' => 'javascript:bad()', 'html' => ['invalid']] as $key => $bad) {
            $badDoc = $doc;
            $badDoc['profile'][$key] = $bad;
            $this->save($badDoc, 1)->assertUnprocessable();
        }
        $doc['sections'][0]['zone'] = 'invalid';
        $this->save($doc, 1)->assertUnprocessable();
        $this->assertDatabaseHas('portfolios', ['revision' => 1, 'published' => null]);
    }
}
