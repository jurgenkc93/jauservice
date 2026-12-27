<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BusinessProject;
use App\Models\IntegrationIdentity;
use App\Models\User;
use App\Services\BrandHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class IntegrationReadTest extends TestCase
{
    use RefreshDatabase;

    private const PANEL = '/marketing/integraciones';

    private const ME = '/api/v1/integrations/me';

    private User $owner;

    private User $other;

    private Brand $a;

    private Brand $b;

    private string $url;

    private array $key;

    private string $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['is_admin' => true]);
        $this->other = User::factory()->create(['is_superadmin' => true]);
        $this->a = $this->brand($this->owner, 'Café Uno');
        $this->b = $this->brand($this->other, 'Taller Dos');
        $this->actingAs($this->owner);
        $this->url = "/api/v1/brands/{$this->a->uuid}/context?purpose=memory";
        $this->key = $this->createKey('hostinger');
        $this->service = self::PANEL.'/'.$this->key['uuid'];
    }

    private function brand(User $owner, string $name): Brand
    {
        $project = BusinessProject::create(['user_id' => $owner->id, 'client_id' => 9, 'content' => ['name' => 'Negocio']]);
        $id = $this->actingAs($owner)->postJson('/marketing', ['project_id' => $project->id, 'name' => $name])->assertCreated()->json('id');
        $brand = Brand::findOrFail($id);
        $this->change($brand, '', ['section' => 'general', 'data' => ['name' => $name, 'status' => 'active', 'social' => [], 'slogan' => 'Cerca de ti']]);

        return $brand;
    }

    private function change(Brand $brand, string $path, array $data, string $method = 'put'): void
    {
        $this->json($method, "/marketing/$brand->id".$path, ['revision' => $brand->refresh()->revision] + $data)->assertOk();
        $brand->refresh();
    }

    private function createKey(string $instance): array
    {
        return $this->postJson(self::PANEL, ['name' => 'Piloto privado', 'instance' => $instance, 'days' => 30])
            ->assertCreated()->assertHeader('Cache-Control', 'no-store, private')->json();
    }

    private function read(?string $url = null, ?array $key = null)
    {
        return $this->getJson($url ?? $this->url, ['Authorization' => 'Bearer '.($key ?? $this->key)['token']])
            ->assertHeader('X-Request-ID')->assertHeader('Cache-Control', 'no-store, private');
    }

    private function grant(int $days = 10): string
    {
        $uuid = $this->postJson($this->service.'/accesos', ['brand_uuid' => $this->a->uuid, 'confirm' => true, 'days' => $days])
            ->assertCreated()->json('uuid');

        return $this->service.'/accesos/'.$uuid;
    }

    private function policies(bool $human = true, bool $commercial = false): void
    {
        $this->change($this->a, '/politicas', ['settings' => ['external' => true, 'semantic' => true, 'human' => $human, 'commercial' => $commercial]]);
    }

    private function approve(string $access): array
    {
        $page = $this->get($access)->assertOk()->assertSee('Aprobación pendiente');
        $this->postJson($access.'/approve', ['confirm' => true, 'proof' => $page->viewData('proof')])->assertOk();

        return $page->viewData('review')['projection'];
    }

    private function preference(string $category, string $status = 'approved', array $extra = []): void
    {
        $this->change($this->a, '/preferencias', $extra + [
            'category' => $category, 'name' => 'Pauta '.$category, 'description' => 'Frases breves',
            'priority' => 'high', 'origin' => 'manual',
        ], 'post');
        if ($status !== 'proposed') {
            $uuid = $this->a->preferences()->first()->uuid;
            $this->change($this->a, "/preferencias/$uuid/decision", ['status' => $status], 'post');
        }
    }

    public function test_pilot_diagnostics_distinguish_counts_categories_permissions_and_validity(): void
    {
        $this->policies(true, true);
        $this->change($this->a, '/politicas', ['settings' => ['visual' => true]]);
        $segments = array_map(fn ($i) => ['name' => "Público $i", 'age_min' => 18], range(1, 5));
        $this->change($this->a, '', ['section' => 'audiences', 'data' => ['segments' => $segments]]);
        $this->change($this->a, '', ['section' => 'guidelines', 'data' => ['avoid' => "No inventar precios\nConsultar el catálogo vigente antes de cotizar"]]);
        $this->change($this->a, '', ['section' => 'voice', 'data' => ['forbidden_words' => 'oferta, precio, cotización',
            'commercial_restrictions' => 'Toda cotización requiere revisión humana; Nunca solicitar contraseñas por chat']]);
        foreach (['communication', 'writing', 'social', 'restrictions', 'strategy', 'composition', 'visual'] as $category) {
            $this->preference($category);
        }
        $access = $this->grant();
        $review = $this->get($access)->assertOk()->assertSee('Qué se comparte con n8n')->assertSee('Categoría fuera del contrato')
            ->assertSee('#guidelines')->assertSee('#voice')->assertSee('/control/preferences')->viewData('review');
        $this->assertSame(7, $review['diagnostics']['preferences']['considered']);
        $this->assertSame(3, $review['diagnostics']['preferences']['omitted']);
        $this->assertSame(5, $review['diagnostics']['audiences']['included']);
        $this->assertSame(3, $review['diagnostics']['restrictions']['included']);
        $preview = $this->approve($access);
        $this->read()->assertOk()->assertExactJson($preview)->assertJsonCount(5, 'audiences')
            ->assertJsonCount(4, 'preferences')->assertJsonCount(3, 'restrictions')->assertJsonMissingPath('diagnostics');
        $this->assertEqualsCanonicalizing(['communication', 'writing', 'social', 'restrictions'], array_column($preview['preferences'], 'category'));

        $this->preference('general', 'proposed', ['name' => 'PropuestaOculta']);
        $this->preference('general', 'rejected', ['name' => 'RechazadaOculta']);
        $this->preference('general', 'approved', ['name' => 'CaducadaOculta', 'ends_on' => now()->subDays(2)->toDateString()]);
        $this->preference('general', 'approved', ['name' => 'FuturaOculta', 'starts_on' => now()->addDays(2)->toDateString()]);
        $this->preference('general', 'archived', ['name' => 'ArchivadaOculta']);
        $review = $this->get($access)->assertSee('Sin aprobación vigente')->assertSee('Rechazada.')->assertSee('Vencida.')
            ->assertSee('Todavía no está vigente')->assertSee('Archivada.')->assertDontSee('Oculta')->viewData('review');
        $this->assertSame(12, $review['diagnostics']['preferences']['considered']);
        $this->assertSame(8, $review['diagnostics']['preferences']['omitted']);
        $this->approve($access);
        $this->read()->assertOk()->assertJsonCount(4, 'preferences')->assertDontSee('Oculta');
        $this->change($this->a, '/politicas', ['settings' => ['commercial' => false, 'visual' => false]]);
        $this->read()->assertConflict();
        $this->get($access)->assertSee('Sin permiso comercial')->assertSee('Consulta visual desactivada')->assertDontSee('Público 1');
        $this->approve($access);
        $this->read()->assertOk()->assertJsonCount(0, 'audiences')->assertJsonCount(4, 'preferences');
    }

    public function test_diagnostics_explain_partial_units_without_leaking_or_altering_sources(): void
    {
        $logs = [];
        Log::listen(function ($event) use (&$logs) {
            $logs[] = [$event->message, $event->context];
        });
        $this->policies(true, true);
        $mixed = "- No inventar precios\n- Costo privado $1,236.84 MXN\n- Usar frases breves";
        $this->change($this->a, '', ['section' => 'guidelines', 'data' => ['avoid' => $mixed]]);
        $this->change($this->a, '', ['section' => 'voice', 'data' => [
            'commercial_restrictions' => "No confirmar el pedido\nsalvo si cuesta $783", 'tone' => 'token: MarcaOculta',
        ]]);
        $this->change($this->a, '', ['section' => 'audiences', 'data' => ['segments' => [
            ['name' => 'Grupo visible', 'interests' => 'Oculto@example.test'], ['name' => 'Cliente: OcultoDos'],
        ]]]);
        $this->preference('general', 'approved', ['description' => $mixed, 'notes' => 'NotasOcultas']);
        $this->preference('writing', 'approved', ['description' => "Clave:\nSecretoOculto"]);
        $access = $this->grant();
        $response = $this->get($access)->assertOk()->assertSee('Lista parcial')->assertSee('Revisión manual')->assertSee('Contenido protegido');
        $report = $response->viewData('review')['diagnostics'];
        foreach (['preferences', 'audiences', 'restrictions'] as $block) {
            $this->assertSame(1, $report[$block]['partial']);
        }
        $this->assertSame(1, $report['preferences']['omitted']);
        $this->assertSame(1, $report['audiences']['omitted']);
        $approved = $this->approve($access);
        $api = $this->read()->assertOk()->assertExactJson($approved)->assertJsonMissingPath('diagnostics')
            ->assertJsonPath('restrictions.avoid', "- No inventar precios\n- Usar frases breves")->assertJsonCount(1, 'restrictions');
        $this->assertSame($mixed, $this->a->fresh()->guidelines['avoid']);
        $this->assertSame($mixed, $this->a->preferences()->where('category', 'general')->value('description'));
        $this->actingAs($this->other)->get($access)->assertNotFound()->assertDontSee('Qué se comparte con n8n');
        $this->actingAs($this->owner)->postJson($this->service.'/credencial/revoke')->assertOk();
        $this->read()->assertUnauthorized();
        $this->get($access)->assertDontSee('Qué se comparte con n8n');
        $this->assertNotEmpty($logs);
        $artifacts = $response->getContent().$api->getContent().json_encode([$report, $logs, DB::table('integration_events')->get()]);
        foreach (['1,236.84', '$783', 'MarcaOculta', 'Oculto@example.test', 'OcultoDos', 'NotasOcultas', 'SecretoOculto'] as $canary) {
            $this->assertStringNotContainsString($canary, $artifacts);
        }
    }

    public function test_old_approval_is_valid_only_for_identical_canonical_input(): void
    {
        $this->policies();
        $this->change($this->a, '', ['section' => 'guidelines', 'data' => ['avoid' => 'No inventar precios']]);
        $access = $this->grant();
        $review = $this->get($access)->viewData('review');
        $input = $review['projection'];
        $hash = Arr::pull($input, 'source_hash');
        $canonical = fn ($data) => hash('sha256', json_encode(BrandHistory::canonical($data), JSON_THROW_ON_ERROR));
        $this->assertSame($canonical($input), $hash);
        $old = $input;
        $old['restrictions'] = [];
        DB::table('integration_grants')->where('uuid', basename($access))->update([
            'approved_at' => now(), 'approved_by' => $this->owner->id, 'approved_hash' => $canonical($old),
        ]);
        $this->read()->assertConflict()->assertExactJson(['error' => 'approval_required']);
        $this->approve($access);
        $this->read()->assertOk()->assertJsonPath('source_hash', $hash);
        // Simulate a diagnostic-only change without changing revision or the external payload.
        $this->a->preferences()->make(['category' => 'visual', 'name' => 'Solo interna', 'description' => 'Fuera de alcance',
            'priority' => 'low', 'origin' => 'manual'])->forceFill(['created_by' => $this->owner->id, 'status' => 'proposed'])->save();
        $new = $this->get($access)->viewData('review');
        $this->assertNotSame($review['diagnostics'], $new['diagnostics']);
        $this->assertSame($review['projection'], $new['projection']);
        $this->read()->assertOk()->assertExactJson($new['projection']);
    }

    public function test_pilot_reads_exact_preview_without_web_session_and_loses_access_immediately(): void
    {
        $this->getJson(self::ME)->assertUnauthorized();
        $this->read(self::ME)->assertExactJson(['uuid' => $this->key['uuid'], 'instance' => 'hostinger', 'destination' => 'external']);
        $this->read()->assertNotFound();
        $access = $this->grant();
        $this->read()->assertForbidden();
        $this->policies();
        $this->read()->assertConflict()->assertExactJson(['error' => 'approval_required']);
        $preview = $this->approve($access);
        $second = $this->createKey('local');
        $this->read(self::ME, $second)->assertJsonPath('instance', 'local')->assertJsonPath('destination', 'external');
        $this->app['auth']->forgetGuards();
        $response = $this->read()->assertOk()->assertExactJson($preview)->assertJsonPath('identity.name', 'Café Uno');
        $this->assertFalse($response->headers->has('Set-Cookie'));
        $this->read(null, $second)->assertNotFound();
        foreach ([$this->b->uuid, Str::uuid()] as $uuid) {
            $this->read("/api/v1/brands/$uuid/context?purpose=memory")->assertNotFound()->assertExactJson(['error' => 'not_found']);
        }
        $this->actingAs($this->owner)->postJson($access.'/revoke', ['confirm' => 1])->assertOk();
        $this->read()->assertNotFound();
        $this->assertDatabaseCount('brand_memory_scopes', 0);
    }

    public function test_blocked_grant_can_be_resumed_without_extending_or_approving_it(): void
    {
        $access = $this->grant(2);
        $this->get($access)->assertOk()->assertSee('Procesamiento externo')->assertSee('Indexación semántica')
            ->assertSee(route('marketing.control', [$this->a, 'policies']))->assertDontSee('Aprobar esta proyección');
        $this->get($this->service)->assertSee(url($access))->assertDontSee('Conceder y revisar');
        $this->read()->assertForbidden()->assertExactJson(['error' => 'forbidden']);
        $before = DB::table('integration_grants')->sole();
        $payload = ['brand_uuid' => $this->a->uuid, 'days' => 365, 'confirm' => true];
        $this->postJson($this->service.'/accesos', $payload)->assertOk()
            ->assertJsonPath('uuid', $before->uuid)->assertJsonPath('url', url($access));
        $this->assertEquals($before, DB::table('integration_grants')->sole());
        $this->change($this->a, '/politicas', ['settings' => ['external' => true]]);
        $this->get($access)->assertSee('Indexación semántica')->assertDontSee('Procesamiento externo');
        $this->policies();
        $this->read()->assertConflict();
        $preview = $this->approve($access);
        $this->postJson($this->service.'/accesos', $payload)->assertOk()->assertJsonPath('url', url($access));
        $this->read()->assertOk()->assertExactJson($preview);
        $this->postJson($access.'/revoke', ['confirm' => 1])->assertOk();
        $this->get($this->service)->assertSee('Conceder y revisar');
        $this->assertNotSame($access, $this->grant());
        $this->read()->assertConflict();
    }

    public function test_panel_enforces_active_ownership_and_rejects_scope_injection(): void
    {
        $reader = User::factory()->create(['access_role' => 'trusted']);
        $this->assertTrue($reader->canManageFinance());
        DB::table('business_collaborators')->insert(['project_id' => $this->a->project_id, 'user_id' => $reader->id]);
        $this->change($this->a, '/colaboradores', ['email' => $reader->email, 'permissions' => ['members', 'contexts', 'policies']], 'post');
        $this->get('/marketing')->assertSee('Integraciones');
        $this->get(self::PANEL)->assertOk()->assertSee('Piloto privado')->assertDontSee($this->key['token']);
        $this->get($this->service)->assertOk()->assertSee($this->a->uuid)->assertDontSee($this->b->uuid);
        $payload = ['days' => 5, 'confirm' => 1, 'brand_uuid' => $this->a->uuid];
        $this->postJson($this->service.'/accesos', ['brand_uuid' => $this->b->uuid] + $payload)->assertForbidden();
        foreach (['purpose', 'destination', 'owner_id', 'operation'] as $param) {
            $this->postJson($this->service.'/accesos', [$param => 'local'] + $payload)->assertUnprocessable();
        }
        $access = $this->grant();
        $this->actingAs($reader)->get(self::PANEL)->assertForbidden();
        $this->postJson($this->service.'/accesos', $payload)->assertNotFound();
        $this->actingAs($this->other)->get($access)->assertNotFound();
        $this->postJson($this->service.'/credencial/revoke')->assertNotFound();
        $this->postJson($access.'/revoke', ['confirm' => 1])->assertNotFound();
        $this->assertDatabaseCount('integration_grants', 1);
    }

    public function test_live_preferences_redaction_audiences_and_stale_approval(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(16));
        $access = $this->grant();
        $this->policies();
        $this->change($this->a, '', ['section' => 'voice', 'data' => ['tone' => 'Amable', 'messages' => 'Mensaje privado', 'writing' => 'contacto@example.com', 'personality' => 'Precio $99']]);
        $this->change($this->a, '', ['section' => 'guidelines', 'data' => ['ai_instructions' => 'NO EXPORTAR', 'avoid' => 'Evita tecnicismos']]);
        $this->change($this->a, '', ['section' => 'audiences', 'data' => ['segments' => [['name' => 'Grupo piloto', 'description' => 'Privado']]]]);
        $this->change($this->a, '/preferencias', ['name' => 'Redacción', 'description' => 'Frases breves', 'notes' => 'Anotación confidencial', 'priority' => 'high',
            'origin' => 'manual', 'category' => 'writing', 'ends_on' => $this->a->today()], 'post');
        $uuid = $this->a->preferences()->first()->uuid;
        $this->assertSame([], $this->get($access)->viewData('review')['projection']['preferences']);
        $this->change($this->a, "/preferencias/$uuid/decision", ['status' => 'approved'], 'post');
        $this->approve($access);
        $body = $this->read()->assertOk()->assertJsonPath('audiences', [])->assertJsonPath('voice.tone', 'Amable')
            ->assertJsonPath('preferences.0.description', 'Frases breves')->getContent();
        foreach (['@example', 'Precio', 'assets', 'messages', 'notes', 'confidencial', 'NO EXPORTAR', 'Grupo piloto', 'user_id', 'token', 'path', 'clients', 'quotes'] as $text) {
            $this->assertStringNotContainsString($text, $body);
        }
        $this->policies(true, true);
        $this->read()->assertConflict();
        $proof = $this->get($access)->viewData('proof');
        $this->assertSame([['name' => 'Grupo piloto']], $this->approve($access)['audiences']);
        $revision = $this->a->revision;
        $this->travel(2)->days();
        $this->assertSame($revision, $this->a->fresh()->revision);
        $this->read()->assertConflict();
        $this->postJson($access.'/approve', ['confirm' => 1, 'proof' => $proof])->assertConflict();
        $this->assertSame([], $this->approve($access)['preferences']);
        $this->change($this->a, '', ['section' => 'voice', 'data' => ['tone' => 'Directo']]);
        $this->read()->assertConflict();
    }

    public function test_visual_context_is_filtered_approved_and_revocable_without_image_generation(): void
    {
        $this->policies();
        $this->change($this->a, '', ['section' => 'visual', 'data' => [
            'style' => 'Editorial', 'composition' => 'Dejar espacio', 'visual_restrictions' => 'Evitar sombras',
            'references' => 'Boceto privado',
            'colors' => [['group' => 'primary', 'hex' => '#12abcd', 'name' => 'Azul', 'purpose' => 'Precio $99']],
            'fonts' => [['family' => 'DM Sans', 'usage' => 'correo@example.test'], ['family' => 'https://example.test']],
        ]]);
        $access = $this->grant();
        $this->approve($access);
        $this->read()->assertOk()->assertJsonMissingPath('visual');
        $this->change($this->a, '/politicas', ['settings' => ['visual' => true]]);
        $this->assertFalse($this->a->controls()['images']);
        $this->assertFalse($this->a->controls()['transfer']);
        $this->read()->assertConflict();
        $preview = $this->approve($access);
        $this->assertSame([
            'style' => 'Editorial', 'composition' => 'Dejar espacio', 'visual_restrictions' => 'Evitar sombras',
            'colors' => [['group' => 'primary', 'hex' => '#12ABCD', 'name' => 'Azul']],
            'fonts' => [['family' => 'DM Sans']],
        ], $preview['visual']);
        $this->read()->assertOk()->assertExactJson($preview)->assertJsonMissingPath('assets');
        $this->change($this->a, '/politicas', ['settings' => ['visual' => false, 'images' => true]]);
        $this->read()->assertConflict();
        $this->approve($access);
        $this->read()->assertOk()->assertJsonMissingPath('visual');
    }

    public function test_policy_archive_inactive_owner_and_expired_access_are_rechecked(): void
    {
        $this->policies(false);
        $this->grant(1);
        $this->read()->assertOk();
        $this->travel(2)->days();
        $this->read()->assertNotFound();
        $this->grant();
        $this->change($this->a, '/politicas', ['settings' => ['external' => false, 'local' => true]]);
        $this->read()->assertForbidden();
        $this->policies(false);
        $this->change($this->a, '/archivar', [], 'post');
        $this->read()->assertForbidden();
        $this->owner->forceFill(['is_blocked' => true])->save();
        $this->read(self::ME)->assertUnauthorized();
        $this->read()->assertUnauthorized();
        $this->owner->delete();
        $this->read()->assertUnauthorized();
    }

    public function test_rotation_revocation_expiration_and_permanent_disable(): void
    {
        $this->policies();
        $access = $this->grant();
        $this->approve($access);
        $original = $this->key;
        $this->key = $this->postJson($this->service.'/credencial/rotate', ['days' => 1])->assertOk()->json();
        $this->read(self::ME, $original)->assertUnauthorized();
        $this->read()->assertConflict();
        $this->approve($access);
        $this->read()->assertOk();
        $this->travel(2)->days();
        $this->read()->assertUnauthorized();
        $this->key = $this->postJson($this->service.'/credencial/rotate', ['days' => 5])->json();
        $this->read(self::ME)->assertOk();
        $this->approve($access);
        $this->read()->assertOk();
        $this->postJson($this->service.'/credencial/revoke')->assertOk();
        $this->read()->assertUnauthorized();
        $this->read(self::ME)->assertUnauthorized();
        $this->key = $this->postJson($this->service.'/credencial/rotate', ['days' => 5])->json();
        $this->postJson($this->service.'/credencial/disable')->assertOk();
        $this->read(self::ME)->assertUnauthorized();
        $this->postJson($this->service.'/credencial/rotate', ['days' => 5])->assertConflict();
        $this->assertDatabaseMissing('integration_grants', ['revoked_at' => null]);
    }

    public function test_json_contract_no_redirect_writes_or_query_credentials_and_https(): void
    {
        $this->get(self::ME)->assertUnauthorized()->assertExactJson(['error' => 'unauthenticated']);
        $this->read(self::ME.'?token=forbidden')->assertUnprocessable();
        $this->getJson(self::ME.'?token=forbidden')->assertUnauthorized();
        foreach (['&destination=local', '&actor_id=2', '&operation=write', '&token=test'] as $extra) {
            $this->read($this->url.$extra)->assertUnprocessable();
        }
        $this->read('/api/v1/brands/not-a-uuid/context?purpose=memory')->assertUnprocessable();
        $this->read(str_replace('memory', 'strategy', $this->url))->assertUnprocessable();
        $this->postJson($this->url, ['name' => 'Alterado'], ['Authorization' => 'Bearer '.$this->key['token']])
            ->assertStatus(405)->assertExactJson(['error' => 'method_not_allowed']);
        $this->assertSame('Café Uno', $this->a->fresh()->name);
        $this->app['auth']->forgetGuards();
        $this->withToken($this->key['token'])->putJson('/api/business-workspace', [])->assertUnauthorized();
        $this->app['env'] = 'production';
        $this->read(self::ME)->assertForbidden();
    }

    public function test_approval_is_bound_to_one_grant_and_audit_is_paginated(): void
    {
        $this->policies();
        $first = $this->grant();
        $proof = $this->get($first)->viewData('proof');
        $local = $this->createKey('local');
        $this->service = self::PANEL.'/'.$local['uuid'];
        $second = $this->grant();
        $this->postJson($second.'/approve', ['proof' => $proof, 'confirm' => 1])->assertConflict();
        $this->approve($first);
        $this->read(null, $local)->assertConflict();
        $this->read()->assertOk();
        $this->approve($second);
        $this->read(null, $local)->assertOk();
        for ($i = 0; $i < 12; $i++) {
            $this->read(self::ME, $local)->assertOk();
        }
        $this->get($this->service)->assertOk()->assertSee('Siguiente')->assertDontSee($local['token']);
        $this->get($this->service.'?events=2')->assertOk()->assertSee('identity.create');
        $this->assertDatabaseCount('brand_memory_sources', 0);
    }

    public function test_rate_limits_are_independent_and_audit_contains_no_content(): void
    {
        $this->policies(false);
        $this->grant();
        config(['integrations.per_minute' => 2, 'integrations.anonymous_per_minute' => 1]);
        $this->getJson(self::ME)->assertUnauthorized();
        $this->getJson(self::ME)->assertTooManyRequests();
        $this->read(self::ME)->assertOk();
        $requestId = $this->read()->assertOk()->headers->get('X-Request-ID');
        $this->read()->assertTooManyRequests()->assertHeader('Retry-After');
        $stored = IntegrationIdentity::sole();
        $this->assertNotNull($stored->last_used_at);
        $this->assertSame(hash('sha256', $this->key['token']), $stored->token_hash);
        $this->assertDatabaseHas('integration_events', ['operation' => 'context.read', 'request_id' => $requestId, 'status' => 200]);
        $this->assertDatabaseHas('integration_events', ['status' => 429]);
        $events = DB::table('integration_events')->get()->toJson(JSON_UNESCAPED_UNICODE);
        foreach ([$this->key['token'], $stored->token_hash, 'Bearer', 'Café Uno', 'Cerca de ti', 'source_hash', $this->owner->email] as $value) {
            $this->assertStringNotContainsString($value, $events);
        }
        $this->read(self::ME, $this->createKey('local'))->assertOk();
    }
}
