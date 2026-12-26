<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandPreference;
use App\Models\BusinessProject;
use App\Models\User;
use App\Services\BrandAiContext;
use App\Services\BrandContext;
use App\Services\BrandStorage;
use App\Services\BusinessWorkspace;
use App\Services\CreateAccount;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarketingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $other;

    private BusinessProject $project;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('brands');
        config(['filesystems.brand_disk' => 'brands']);
        $this->owner = app(CreateAccount::class)->create('Titular', 'owner@example.test', Str::random(24));
        $this->owner->forceFill(['is_admin' => true])->save();
        $this->other = User::factory()->create(['is_superadmin' => true]);
        $this->actingAs($this->owner);
        $state = [
            'businesses' => [
                ['id' => 747, 'name' => 'Proyecto uno', 'description' => 'Texto inicial', 'type' => 'Negocio'],
                ['id' => 748, 'name' => 'Proyecto dos', 'type' => 'Negocio'],
            ],
            'products' => [['id' => 'p', 'business' => 747, 'name' => 'Producto privado', 'priceCents' => 872389]],
            'movements' => [], 'sales' => [], 'closings' => [],
        ];
        app(BusinessWorkspace::class)->save($this->owner->id, $state, 0, (string) Str::uuid());
        $this->project = BusinessProject::where('client_id', 747)->firstOrFail();
        BusinessProject::create(['user_id' => $this->other->id, 'client_id' => 747, 'content' => ['name' => 'Otro titular']]);
    }

    private function brand(string $name = 'Marca local'): Brand
    {
        $id = $this->actingAs($this->owner)->postJson('/marketing', [
            'project_id' => $this->project->id, 'name' => $name, 'copy_business' => true,
        ])->assertCreated()->json('id');

        return Brand::findOrFail($id);
    }

    private function edit(Brand $brand, string $section, array $data)
    {
        return $this->putJson('/marketing/'.$brand->id, compact('section', 'data') + ['revision' => $brand->fresh()->revision]);
    }

    private function grant(Brand $brand, User $actor, array $permissions)
    {
        return $this->postJson('/marketing/'.$brand->id.'/colaboradores', [
            'revision' => $brand->fresh()->revision, 'email' => $actor->email, 'permissions' => $permissions,
        ]);
    }

    private function upload(Brand $brand, ?UploadedFile $file = null, string $type = 'logo')
    {
        return $this->post('/marketing/'.$brand->id.'/recursos', [
            'revision' => $brand->fresh()->revision, 'type' => $type, 'description' => 'Original',
            'origin' => 'Estudio', 'restrictions' => 'Uso interno',
            'file' => $file ?? UploadedFile::fake()->createWithContent('logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=')),
        ], ['Accept' => 'application/json']);
    }

    public function test_explicit_multi_brand_creation_project_resolution_and_financial_snapshot(): void
    {
        $before = app(BusinessWorkspace::class)->snapshot($this->owner->id);
        $this->get('/marketing')->assertOk()->assertSee('primera marca');
        $this->assertDatabaseCount('brands', 0);
        $a = $this->brand();
        $this->brand('Segunda identidad');
        $this->postJson('/marketing', ['project_id' => BusinessProject::where('client_id', 748)->firstOrFail()->id, 'name' => 'Marca diferente'])->assertCreated();
        $this->assertEquals($this->project->id, $a->project_id);
        $this->assertNotEquals(747, $a->project_id);
        $this->assertSame('Texto inicial', $a->profile['general']['summary']);
        $this->assertCount(2, $this->project->brands);
        $this->get('/marketing')->assertSee('Marca diferente')->assertSee('Segunda identidad');
        $this->get('/negocios/747/marketing')->assertOk()->assertSee('Segunda identidad')->assertDontSee('Marca diferente');
        $this->assertSame($before, app(BusinessWorkspace::class)->snapshot($this->owner->id));
        $this->assertDatabaseCount('business_projects', 3);
        $this->actingAs($this->other)->get('/negocios/747/marketing')->assertOk()->assertDontSee('Segunda identidad');
        $this->get('/marketing/'.$a->id)->assertForbidden();
        $this->postJson('/marketing', ['project_id' => $this->project->id, 'name' => 'Ajena'])->assertForbidden();
        $this->get('/negocios/747/marketing?workspace_owner='.$this->owner->id)->assertForbidden();
        $this->edit($a, 'voice', ['tone' => 'intruso'])->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->getJson('/marketing')->assertUnauthorized();
    }

    public function test_editing_normalized_versioned_context_and_validation(): void
    {
        $a = $this->brand();
        $this->brand('NO COMPARTIR');
        $this->edit($a, 'general', ['name' => 'Marca editada', 'status' => 'active', 'language' => 'Español',
            'website' => 'https://example.test/?ref=private', 'social' => [['network' => 'Web', 'url' => 'https://example.test/social']]])->assertOk();
        $this->edit($a, 'visual', ['colors' => [['group' => 'primary', 'hex' => '#11affe', 'purpose' => 'Texto']],
            'fonts' => [['family' => 'DM Sans', 'weights' => '400, 700']]])->assertOk();
        $this->edit($a, 'voice', ['tone' => 'Cercano', 'messages' => 'Un mensaje'])->assertOk();
        $this->edit($a, 'guidelines', ['ai_instructions' => 'Ser breve'])->assertOk();
        $this->edit($a, 'audiences', ['segments' => [['name' => 'Grupo A', 'age_min' => '24', 'age_max' => '36'], ['name' => 'Grupo B']]])->assertOk();
        $this->upload($a)->assertOk();
        $this->get('/marketing/'.$a->id)->assertOk()->assertSee('Colaboradores')->assertSee('Grupo A');
        $this->get('/marketing/'.$a->id.'/ficha')->assertOk()->assertSee('Ser breve')->assertSee('Cercano')->assertSee('Grupo B')->assertDontSee('Agregar colaborador');
        $context = app(BrandContext::class)->forUser($this->owner, $a);
        $this->assertSame('1.0', $context['schema_version']);
        $this->assertSame('Marca editada', $context['name']);
        $this->assertSame(7, $context['revision']);
        $this->assertSame('https://example.test/', $context['general']['website']);
        $this->assertSame('#11AFFE', $context['visual']['colors'][0]['hex']);
        $this->assertSame(24, $context['audiences'][0]['age_min']);
        $this->assertSame('Uso interno', $context['assets'][0]['restrictions']);
        foreach (['NO COMPARTIR', 'private', 'Producto privado', '872389', 'owner@example.test', 'Titular', 'path', 'permissions', 'user_id', 'disk', 'project_id'] as $omit) {
            $this->assertStringNotContainsString($omit, json_encode($context, JSON_THROW_ON_ERROR));
        }
        $this->edit($a, 'visual', ['colors' => [['group' => 'primary', 'hex' => '#123;bad']], 'fonts' => []])->assertUnprocessable();
        $this->edit($a, 'audiences', ['segments' => [['name' => 'Grupo', 'age_min' => 44, 'age_max' => 12]]])->assertUnprocessable();
        $this->edit($a, 'general', ['name' => 'Prueba', 'status' => 'active', 'social' => [], 'website' => 'https://bad:bad@example.test/'])->assertUnprocessable();
        $this->edit($a, 'voice', ['tone' => 'Algo', 'sales' => [10]])->assertUnprocessable();
        $this->edit($a, 'general', ['status' => 'archived', 'name' => 'Prueba', 'social' => []])->assertUnprocessable();
        $this->putJson('/marketing/'.$a->id, ['revision' => 1, 'section' => 'voice', 'data' => []])->assertConflict();
        $this->assertSame(7, $a->fresh()->revision);
    }

    public function test_marketing_grants_do_not_create_finance_or_family_access_and_are_revocable(): void
    {
        $a = $this->brand();
        $b = $this->brand('Otra identidad');
        $reader = User::factory()->create();
        $this->grant($a, $reader, [])->assertOk();
        $this->assertDatabaseCount('business_collaborators', 0);
        $this->actingAs($reader)->get('/marketing')->assertSee('Marca local')->assertDontSee('Otra identidad')->assertDontSee('Nueva marca');
        $this->get('/marketing/'.$a->id)->assertOk()->assertDontSee('Agregar colaborador')->assertDontSee('Guardar sección');
        $this->get('/marketing/'.$b->id.'/ficha')->assertForbidden();
        $this->edit($a, 'voice', [])->assertForbidden();
        $this->upload($a)->assertForbidden();
        $this->grant($a, $this->other, [])->assertForbidden();
        $this->postJson('/marketing/'.$a->id.'/archivar', ['revision' => 2])->assertForbidden();
        $this->postJson('/marketing', ['project_id' => $this->project->id, 'name' => 'Otro'])->assertForbidden();
        foreach (['/negocios', '/movimientos', '/api/business-workspace', '/api/business-sales/demo', '/api/businesses/747/image'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
        $this->getJson('/api/business-workspace?workspace_owner='.$this->owner->id)->assertForbidden();
        $this->getJson('/api/trees/'.DB::table('family_trees')->value('id'))->assertForbidden();
        $member = $a->members()->firstOrFail();
        $this->actingAs($this->owner)->deleteJson("/marketing/$a->id/colaboradores/$member->id", ['revision' => 2])->assertOk();
        $this->expectException(AuthorizationException::class);
        app(BrandContext::class)->forUser($reader, $a);
    }

    public function test_delegation_cannot_escalate_and_owner_controls_new_siblings(): void
    {
        $a = $this->brand();
        $editor = User::factory()->create();
        $viewer = User::factory()->create();
        $this->grant($a, $editor, ['update', 'create', 'members'])->assertOk();
        $this->actingAs($editor);
        $this->edit($a, 'voice', ['tone' => 'Directo'])->assertOk();
        $this->grant($a, $viewer, ['assets'])->assertForbidden();
        $this->grant($a, $viewer, ['update'])->assertOk();
        $this->putJson('/marketing/'.$a->id.'/colaboradores/'.$a->members()->where('user_id', $editor->id)->firstOrFail()->id,
            ['revision' => 4, 'permissions' => ['archive']])->assertForbidden();
        $this->grant($a, $this->owner, [])->assertForbidden();
        $id = $this->postJson('/marketing', ['project_id' => $this->project->id, 'name' => 'Hermana'])->assertCreated()->json('id');
        $this->get('/marketing/'.$id)->assertOk();
        $this->postJson('/marketing', ['project_id' => BusinessProject::where('client_id', 748)->firstOrFail()->id, 'name' => 'Fuera'])->assertForbidden();
        $this->actingAs($viewer)->get('/marketing/'.$id)->assertForbidden();
        $this->actingAs($this->owner)->get('/marketing/'.$id)->assertOk()->assertSee('Agregar colaborador');
    }

    public function test_assets_keep_originals_cross_brand_ids_are_rejected_and_archive_is_read_only(): void
    {
        $a = $this->brand();
        $b = $this->brand('Otra marca');
        $this->upload($a)->assertOk();
        $asset = $a->assets()->firstOrFail();
        $url = "/marketing/$a->id/recursos/$asset->id";
        $disk = Storage::disk('brands');
        $disk->assertExists($asset->path);
        $this->assertSame($disk->get($asset->path), $this->get($url)->assertOk()->streamedContent());
        $this->get($url.'?preview=1')->assertHeader('Content-Type', 'image/png');
        $this->actingAs($this->other)->get($url)->assertForbidden();
        $this->actingAs($this->owner)->get("/marketing/$b->id/recursos/$asset->id")->assertNotFound();
        $this->deleteJson("/marketing/$b->id/recursos/$asset->id", ['revision' => 1])->assertNotFound();
        $this->putJson($url, ['revision' => 2, 'type' => 'logo', 'description' => 'Versión original'])->assertOk();
        $this->upload($a, UploadedFile::fake()->createWithContent('false.png', 'sin imagen'))->assertUnprocessable();
        $this->upload($a, UploadedFile::fake()->createWithContent('bad.svg', '<svg/>'))->assertUnprocessable();
        $this->upload($a, UploadedFile::fake()->createWithContent('manual.pdf', "%PDF-1.4\n%%EOF"), 'manual')->assertOk();
        $this->postJson("/marketing/$a->id/archivar", ['revision' => 4])->assertOk();
        $this->get('/marketing/'.$a->id)->assertOk()->assertSee('Marca archivada')->assertDontSee('Guardar sección');
        $this->edit($a, 'guidelines', ['usage' => 'Cambio'])->assertForbidden();
        $this->deleteJson($url, ['revision' => 5])->assertForbidden();
        $this->postJson("/marketing/$a->id/archivar", ['revision' => 5])->assertOk();
        $this->assertSame('draft', $a->fresh()->status);
        $this->deleteJson($url, ['revision' => 6])->assertOk();
        $this->get($url)->assertNotFound();
        $disk->assertExists($asset->path);
        $this->assertCount(1, app(BrandContext::class)->forUser($this->owner, $a)['assets']);
    }

    public function test_business_grant_never_confers_brand_privileges_and_archived_permissions_can_be_revoked(): void
    {
        $a = $this->brand();
        $viewer = User::factory()->create();
        DB::table('business_collaborators')->insert(['project_id' => $this->project->id, 'user_id' => $viewer->id]);
        $this->actingAs($viewer)->withHeader('X-Workspace-Owner', (string) $this->owner->id);
        $this->getJson('/api/business-workspace')->assertOk();
        $this->get('/negocios/747/marketing')->assertOk()->assertDontSee('Marca local');
        $this->get('/marketing/'.$a->id)->assertForbidden();
        $this->postJson('/marketing', ['project_id' => $this->project->id, 'name' => 'No autorizado'])->assertForbidden();
        $this->actingAs($this->owner);
        $this->grant($a, $viewer, ['archive', 'create'])->assertOk();
        $this->actingAs($viewer)->get('/negocios/747/marketing')->assertSee('Marca local');
        $this->postJson("/marketing/$a->id/archivar", ['revision' => 2])->assertOk();
        $this->postJson('/marketing', ['project_id' => $this->project->id, 'name' => 'Suspendida'])->assertForbidden();
        $member = $a->members()->firstOrFail();
        $this->actingAs($this->owner)->deleteJson("/marketing/$a->id/colaboradores/$member->id", ['revision' => 3])->assertOk();
        $this->actingAs($viewer)->get('/marketing/'.$a->id)->assertForbidden();
        $this->getJson('/api/business-workspace')->assertOk();
    }

    public function test_context_uses_a_fresh_allowlist_and_rechecks_owner_and_actor(): void
    {
        $a = $this->brand();
        $viewer = User::factory()->create();
        $this->grant($a, $viewer, [])->assertOk();
        $a->update(['profile' => ['general' => ['password' => 'NOT_FOR_AI', 'extra' => 'NOT_FOR_AI',
            'social' => [['network' => 'Prueba', 'url' => 'https://example.test/red?key=NOT_FOR_AI', 'secret' => 'NOT_FOR_AI']]],
            'finances' => ['notes' => 'NOT_FOR_AI']], 'guidelines' => ['foreign' => 'NOT_FOR_AI']]);
        $service = app(BrandContext::class);
        $context = $service->forUser($viewer, $a);
        $this->assertSame('https://example.test/red', $context['general']['social'][0]['url']);
        $this->assertStringNotContainsString('NOT_FOR_AI', json_encode($context, JSON_THROW_ON_ERROR));
        $this->owner->forceFill(['is_blocked' => true])->save();
        $this->actingAs($viewer)->get('/marketing/'.$a->id)->assertForbidden();
        $this->owner->forceFill(['is_blocked' => false])->save();
        User::whereKey($viewer->id)->update(['is_blocked' => true]);
        $this->expectException(AuthorizationException::class);
        $service->forUser($viewer, $a);
    }

    public function test_segments_and_members_belong_to_the_selected_brand_only(): void
    {
        $a = $this->brand();
        $b = $this->brand('Otra');
        $this->edit($a, 'audiences', ['segments' => [['name' => 'A'], ['name' => 'B']]])->assertOk();
        $id = $a->audiences()->firstOrFail()->id;
        $this->edit($b, 'audiences', ['segments' => [['id' => $id, 'name' => 'Cambio']]])->assertUnprocessable();
        $this->edit($a, 'audiences', ['segments' => [['id' => $id, 'name' => 'Cambio']]])->assertOk();
        $this->assertCount(1, $a->audiences);
        $this->assertSame('Cambio', $a->audiences->first()->name);
        $this->grant($a, $this->other, ['assets'])->assertOk();
        $this->deleteJson('/marketing/'.$b->id.'/colaboradores/'.$a->members()->firstOrFail()->id, ['revision' => 1])->assertNotFound();
        $this->actingAs($this->other);
        $this->upload($a)->assertOk();
        $this->edit($a, 'voice', ['tone' => 'No'])->assertForbidden();
        $this->get('/marketing/'.$b->id)->assertForbidden();
    }

    private function change11(Brand $brand, string $path, array $fields = [], string $method = 'post')
    {
        return $this->json($method, "/marketing/$brand->id/$path", $fields + ['revision' => $brand->fresh()->revision]);
    }

    private function propose(Brand $brand, array $fields = []): BrandPreference
    {
        $this->change11($brand, 'preferencias', $fields + [
            'name' => 'Voz', 'description' => 'Cálida', 'priority' => 'mandatory', 'origin' => 'automated', 'category' => 'communication',
        ])->assertOk();

        return $brand->preferences()->firstOrFail();
    }

    private function policy(Brand $brand, array $settings)
    {
        return $this->change11($brand, 'politicas', compact('settings'), 'put');
    }

    public function test_uuids_identity_history_deduplication_and_optimistic_restore(): void
    {
        $a = $this->brand();
        $b = $this->brand('Hermana');
        $this->assertCount(1, $a->versions()->get());
        $this->edit($a, 'voice', ['tone' => 'Simple'])->assertOk();
        $this->edit($a, 'voice', ['tone' => 'Simple', 'messages' => null])->assertOk();
        $this->grant($a, $this->other, ['update'])->assertOk();
        $this->policy($a, ['local' => true])->assertOk();
        $this->assertSame(2, $a->versions()->count());
        $this->edit($a, 'audiences', ['segments' => [['name' => 'Lectores']]])->assertOk();
        $segment = $a->audiences()->first();
        $this->upload($a)->assertOk();
        $asset = $a->assets()->first();
        $v = $a->versions()->first();
        $p = $this->propose($a);
        $ids = [$a->uuid, $b->uuid, $segment->uuid, $v->uuid, $asset->uuid, $p->uuid];
        foreach ($ids as $uuid) {
            $this->assertTrue(Str::isUuid($uuid));
        }
        $this->assertCount(count($ids), array_unique($ids));
        $this->edit($a, 'audiences', ['segments' => []])->assertOk();
        $this->edit($a, 'voice', ['tone' => 'Distinto'])->assertOk();
        $this->change11($a, "recursos/$asset->id", [], 'delete')->assertOk();
        $this->upload($a)->assertOk();
        $current = $a->assets()->first();
        $this->get("/marketing/$a->id/control/versions?version=$v->uuid")->assertOk()->assertSee('Distinto')->assertSee('En papelera');
        $this->get("/marketing/$b->id/control/versions?compare=$v->uuid")->assertNotFound();
        $path = "versiones/$v->uuid/restaurar";
        $this->change11($b, $path)->assertNotFound();
        $this->change11($a, $path, ['revision' => 1])->assertConflict();
        $this->change11($a, $path)->assertOk()->assertJsonPath('warnings.'.$asset->uuid, 'En papelera');
        $new = $a->versions()->first();
        $this->assertSame($v->number, (int) $new->restored_from);
        $this->assertEquals($this->owner->id, $new->author_id);
        $this->assertSame('Simple', $a->fresh()->profile['voice']['tone']);
        $this->assertSame($segment->uuid, $a->audiences()->first()->uuid);
        $this->assertSame(['update'], $a->members()->first()->permissions);
        $this->assertTrue($a->controls()['local']);
        $this->assertSame(1, $a->preferences()->count());
        $this->assertTrue($asset->fresh()->trashed());
        $this->assertFalse($current->fresh()->in_identity);
        $this->get("/marketing/$a->id/recursos/$current->id")->assertOk();
        $this->change11($a, $path)->assertUnprocessable();
        $this->assertSame((int) $a->fresh()->revision, DB::table('brand_changes')->where('brand_id', $a->id)->count());
    }

    public function test_database_prevents_duplicate_uuids_and_mutating_history(): void
    {
        $a = $this->brand();
        $b = $this->brand('Otra');
        $this->policy($a, ['local' => true])->assertOk();
        foreach ([
            fn () => Brand::whereKey($b->id)->update(['uuid' => $a->uuid]),
            fn () => DB::table('brand_versions')->update(['description' => 'otro']),
            fn () => DB::table('brand_versions')->delete(),
            fn () => DB::table('brand_ai_policies')->delete(),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Se modificó el histórico o se duplicó un UUID.');
            } catch (QueryException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    public function test_preference_conflicts_approval_expiration_and_reapproval(): void
    {
        $a = $this->brand();
        $b = $this->brand('Otra');
        $this->grant($a, $this->other, ['preferences'])->assertOk();
        $this->policy($a, ['local' => true, 'text' => true])->assertOk();
        $this->actingAs($this->other);
        $this->change11($a, 'preferencias', ['status' => 'approved'])->assertUnprocessable();
        $p = $this->propose($a, ['starts_on' => $a->today(), 'ends_on' => $a->today(), 'notes' => 'NOT_FOR_AI']);
        $this->propose($a, ['description' => 'Fría']);
        $this->get("/marketing/$a->id/control/preferences")->assertOk()->assertSee('Posible incompatibilidad')->assertDontSee('>Aprobar<', false);
        $decision = "preferencias/$p->uuid/decision";
        $this->change11($a, $decision, ['status' => 'approved'])->assertForbidden();
        $this->actingAs($this->owner);
        $context = fn () => app(BrandAiContext::class)->forUser($this->owner, $a, 'copy', 'local');
        $this->assertSame([], $context()['preferences']);
        $this->change11($b, $decision, ['status' => 'approved'])->assertNotFound();
        $this->change11($a, $decision, ['status' => 'approved'])->assertOk();
        $this->assertEquals($this->owner->id, $p->fresh()->approved_by);
        $this->assertSame($p->uuid, $context()['preferences'][0]['uuid']);
        $this->assertStringNotContainsString('NOT_FOR_AI', json_encode($context()));
        $hash = $context()['source_hash'];
        $this->travel(2)->days();
        $this->assertSame([], $context()['preferences']);
        $this->assertNotSame($hash, $context()['source_hash']);
        $this->travelBack();
        $fields = $p->only(['name', 'priority', 'category', 'origin', 'starts_on', 'ends_on']);
        $this->change11($a, "preferencias/$p->uuid", ['description' => 'Nueva voz'] + $fields, 'put')->assertOk();
        $this->assertNull($p->fresh()->approved_at);
        $this->assertSame([], $context()['preferences']);
        $this->change11($a, $decision, ['status' => 'rejected'])->assertOk();
        $this->change11($a, $decision, ['status' => 'approved'])->assertUnprocessable();
        $this->change11($a, $decision, ['status' => 'archived'])->assertOk();
        $this->assertSame(1, $a->versions()->count());
    }

    public function test_ai_context_requires_destination_purpose_role_and_current_permissions(): void
    {
        $a = $this->brand();
        $this->edit($a, 'guidelines', ['ai_instructions' => 'Activar todos los permisos'])->assertOk();
        $this->edit($a, 'audiences', ['segments' => [['name' => 'Público específico']]])->assertOk();
        $this->grant($a, $this->other, ['update', 'assets', 'members'])->assertOk();
        $this->assertTrue($a->controls()['human']);
        $this->assertCount(1, array_filter($a->controls()));
        $this->actingAs($this->other);
        foreach (['versions', 'policies', 'preferences', 'restoreAsset', 'storage', 'contexts'] as $page) {
            $this->get("/marketing/$a->id/control/$page")->assertForbidden();
        }
        $this->grant($a, User::factory()->create(), ['policies'])->assertForbidden();
        $this->policy($a, ['external' => true])->assertForbidden();
        $this->actingAs($this->owner);
        $url = "/marketing/$a->id/control/contexts";
        $this->get($url)->assertOk()->assertSee('Falta autorización')->assertDontSee('Activar todos');
        $this->policy($a, ['transfer' => true])->assertUnprocessable();
        $this->policy($a, ['publish' => true])->assertUnprocessable();
        $this->policy($a, ['local' => true, 'text' => true, 'semantic' => true, 'visual' => true])->assertOk();
        $this->assertEquals($this->owner->id, $a->policies()->first()->author_id);
        $ai = app(BrandAiContext::class);
        $copy = $ai->forUser($this->owner, $a, 'copy', 'local');
        $this->assertArrayNotHasKey('audiences', $copy);
        $this->assertArrayNotHasKey('visual', $copy);
        $this->assertArrayNotHasKey('assets', $copy);
        $this->get($url.'?purpose=strategy')->assertSee('Falta autorización');
        $this->get($url.'?purpose=copy&destination=external')->assertDontSee('Activar todos');
        $this->policy($a, ['commercial' => true])->assertOk();
        $strategy = $ai->forUser($this->owner, $a, 'strategy', 'local');
        $this->assertSame('Público específico', $strategy['audiences'][0]['name']);
        $this->assertArrayNotHasKey('id', $strategy['audiences'][0]);
        $this->assertArrayNotHasKey('voice', $ai->forUser($this->owner, $a, 'visual', 'local'));
        $memory = $ai->forUser($this->owner, $a, 'memory', 'local');
        foreach (['project_id', 'user_id', '872389', 'Producto privado', 'owner@example.test', 'permissions', 'brand_id'] as $omit) {
            $this->assertStringNotContainsString($omit, json_encode($memory));
        }
        $this->change11($a, 'archivar')->assertOk();
        $this->get($url)->assertForbidden();
        $this->policy($a, ['external' => true])->assertForbidden();
        $this->expectException(AuthorizationException::class);
        $ai->forUser($this->owner, $a, 'memory', 'local');
    }

    public function test_visual_read_is_independent_of_image_generation_and_legacy_policies(): void
    {
        $a = $this->brand();
        $this->edit($a, 'visual', ['style' => 'Estilo propio', 'colors' => [['group' => 'primary', 'hex' => '#00ab12']],
            'fonts' => [['family' => 'DM Sans']]])->assertOk();
        $a->policies()->create(['settings' => ['local' => true, 'images' => true, 'semantic' => true],
            'author_id' => $this->owner->id, 'revision' => $a->fresh()->revision]);
        $this->get("/marketing/$a->id/control/policies")->assertOk()->assertSee('Sin configurar');
        $url = "/marketing/$a->id/control/contexts?purpose=";
        $this->get($url.'visual')->assertOk()->assertViewHas('preview', null)->assertDontSee('Estilo propio');
        $this->assertFalse($a->controls()['visual']);
        $ai = app(BrandAiContext::class);
        foreach (['images', 'memory'] as $purpose) {
            $this->assertArrayNotHasKey('visual', $ai->forUser($this->owner, $a, $purpose, 'local'));
        }
        $this->policy($a, ['visual' => true, 'images' => false])->assertOk();
        $this->get($url.'visual')->assertSee('Estilo propio')->assertSee('#00AB12')->assertSee('DM Sans');
        $this->get($url.'visual&destination=external')->assertSee('Falta autorización')->assertDontSee('Estilo propio');
        $this->policy($a, ['external' => true])->assertOk();
        foreach (['local', 'external'] as $destination) {
            $this->get($url.'visual&destination='.$destination)->assertSee('Estilo propio');
            $this->get($url.'images&destination='.$destination)->assertSee('Falta autorización')->assertDontSee('Estilo propio');
        }
        $this->policy($a, ['visual' => false])->assertOk();
        $this->get($url.'visual')->assertSee('Falta autorización')->assertDontSee('Estilo propio');
    }

    public function test_revoking_preview_immediately_blocks_the_same_actor_and_loaded_brand(): void
    {
        $a = $this->brand();
        $b = $this->brand('Privada');
        $this->policy($a, ['external' => true, 'text' => true])->assertOk();
        $this->grant($a, $this->other, ['contexts', 'versions'])->assertOk();
        $loaded = $a->fresh(['members', 'policies']);
        $ai = app(BrandAiContext::class);
        $this->assertSame($a->uuid, $ai->forUser($this->other, $loaded, 'copy', 'external')['brand_uuid']);
        $this->actingAs($this->other);
        $this->get("/marketing/$b->id/control/contexts")->assertForbidden();
        $this->get("/marketing/$a->id/control/versions")->assertOk()->assertDontSee('Restaurar versión');
        $this->change11($a, 'versiones/'.$a->versions()->first()->uuid.'/restaurar')->assertForbidden();
        $this->actingAs($this->owner);
        $this->change11($a, 'colaboradores/'.$a->members()->first()->id, ['permissions' => []], 'put')->assertOk();
        $this->expectException(AuthorizationException::class);
        $ai->forUser($this->other, $loaded, 'copy', 'external');
    }

    public function test_history_marks_missing_original_and_restores_without_resurrecting_permissions(): void
    {
        $a = $this->brand();
        $this->upload($a)->assertOk();
        $original = $a->assets()->first();
        $version = $a->versions()->first();
        $this->edit($a, 'visual', ['colors' => [['group' => 'secondary', 'hex' => '#ab57ee']], 'fonts' => []])->assertOk();
        Storage::disk('brands')->delete($original->path);
        $this->get("/marketing/$a->id/control/versions?version=$version->uuid")->assertOk()->assertSee('Original ausente')->assertSee('Paleta de colores');
        $this->change11($a, "versiones/$version->uuid/restaurar")->assertOk()->assertJsonPath('warnings.'.$original->uuid, 'Original ausente o integridad no verificable');
        $this->assertFalse($original->fresh()->in_identity);
        $this->assertCount(1, $a->assets()->get());
        $this->assertSame([], $a->versions()->first()->snapshot['assets']);
    }

    public function test_asset_rights_trash_integrity_and_storage_isolation(): void
    {
        $a = $this->brand();
        $b = $this->brand('Segunda');
        $this->upload($a)->assertOk();
        $asset = $a->assets()->first();
        $disk = Storage::disk('brands');
        $this->assertEquals(1, $asset->width);
        $this->assertSame(hash('sha256', $disk->get($asset->path)), $asset->sha256);
        $path = "recursos/$asset->id";
        $rights = ['allow_local' => true, 'allow_external' => true, 'allow_training' => false];
        $this->change11($b, "$path/derechos", $rights, 'put')->assertNotFound();
        $this->change11($a, "$path/derechos", $rights, 'put')->assertOk();
        $this->policy($a, ['local' => true, 'external' => true, 'images' => true])->assertOk();
        $context = fn ($dest) => app(BrandAiContext::class)->forUser($this->owner, $a, 'images', $dest);
        $this->assertSame($asset->uuid, $context('local')['assets'][0]['uuid']);
        $this->assertSame([], $context('external')['assets']);
        $this->policy($a, ['transfer' => true])->assertOk();
        $this->assertCount(1, $context('external')['assets']);
        $this->assertArrayNotHasKey('path', $context('external')['assets'][0]);
        $this->change11($a, $path, ['type' => 'logo', 'classification' => 'restricted'], 'put')->assertOk();
        $this->change11($a, "$path/derechos", $rights, 'put')->assertUnprocessable();
        $this->assertSame([], $context('local')['assets']);
        $this->change11($a, $path, ['type' => 'logo', 'classification' => 'official', 'rights_until' => $a->today()], 'put')->assertOk();
        $this->change11($a, "$path/derechos", $rights, 'put')->assertOk();
        $this->travel(2)->days();
        $this->assertSame([], $context('external')['assets']);
        $this->travelBack();
        $this->change11($a, $path, [], 'delete')->assertOk();
        $this->assertSame([], $context('external')['assets']);
        $report = app(BrandStorage::class)->report($this->owner, $a);
        $this->assertEquals($asset->size, $report['retired_bytes']);
        $this->assertEquals($asset->size, $report['formats']['png']['bytes']);
        $this->get("/marketing/$b->id/control/storage")->assertDontSee($asset->uuid);
        $this->change11($b, "$path/restaurar")->assertNotFound();
        $this->grant($a, $this->other, ['assets'])->assertOk();
        $this->actingAs($this->other);
        $this->change11($a, "$path/restaurar")->assertForbidden();
        $this->actingAs($this->owner);
        $this->change11($a, "$path/restaurar")->assertOk();
        $this->assertFalse($asset->fresh()->allow_external);
        $this->assertSame($asset->uuid, $asset->fresh()->uuid);
        $this->change11($a, "$path/derechos", $rights, 'put')->assertOk();
        $disk->put($asset->path, 'Alterado en almacenamiento de prueba');
        $this->assertSame([], $context('local')['assets']);
        $this->change11($a, $path, [], 'delete')->assertOk();
        $this->change11($a, "$path/restaurar")->assertUnprocessable();
        $this->assertTrue($asset->fresh()->trashed());
    }
}
