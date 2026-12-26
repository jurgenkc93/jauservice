<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BusinessProject;
use App\Models\User;
use App\Services\BrandHistory;
use App\Services\Memory\BrandMemory;
use App\Services\Memory\MemoryIndex;
use App\Services\Memory\SimulatedIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandMemoryTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $reader;

    private Brand $a;

    private Brand $b;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('brands');
        $this->owner = User::factory()->create(['is_admin' => true]);
        $this->reader = User::factory()->create();
        $project = BusinessProject::create(['user_id' => $this->owner->id, 'client_id' => 81, 'content' => ['name' => 'Proyecto']]);
        $this->actingAs($this->owner);
        foreach (['a' => 'Limonada Aurora', 'b' => 'Taller Boreal'] as $key => $name) {
            $id = $this->postJson('/marketing', ['project_id' => $project->id, 'name' => $name])->assertCreated()->json('id');
            $this->$key = Brand::findOrFail($id);
        }
    }

    private function change(Brand $brand, string $path, array $data, string $method = 'put'): void
    {
        $this->json($method, "/marketing/$brand->id".$path, ['revision' => $brand->refresh()->revision] + $data)->assertOk();
        $brand->refresh();
    }

    private function enable(Brand $brand, bool $human = true): void
    {
        $this->change($brand, '/politicas', ['settings' => ['local' => true, 'semantic' => true, 'human' => $human]]);
    }

    private function preview(Brand $brand): array
    {
        return app(BrandMemory::class)->preview($brand, auth()->user());
    }

    private function form(Brand $brand): array
    {
        return ['brand_uuid' => $brand->uuid, 'revision' => $brand->revision, 'confirm' => 1, 'token' => $this->preview($brand)['token']];
    }

    private function sync(Brand $brand, string $operation = 'sync')
    {
        return $this->postJson("/marketing/$brand->id/memoria/$operation", $this->form($brand))->assertOk();
    }

    private function preference(Brand $brand, ?string $expires = null): string
    {
        $this->change($brand, '/preferencias', [
            'category' => 'writing', 'name' => 'Voz', 'priority' => 'high', 'origin' => 'manual',
            'description' => 'Estilo reservado', 'notes' => 'PIN privado 9876', 'ends_on' => $expires,
        ], 'post');
        $uuid = $brand->preferences()->first()->uuid;
        $this->change($brand, "/preferencias/$uuid/decision", ['status' => 'approved'], 'post');

        return $uuid;
    }

    private function manual(?string $expires = null)
    {
        $file = $this->a->assets()->make(['type' => 'manual', 'rights_until' => $expires, 'license' => 'Uso interno']);
        $body = 'PDF PRIVADO';
        $file->forceFill(['disk' => 'brands', 'path' => uniqid().'.pdf', 'mime' => 'application/pdf',
            'format' => 'pdf', 'size' => strlen($body), 'sha256' => hash('sha256', $body), 'allow_local' => true])->save();
        Storage::disk('brands')->put($file->path, $body);

        return $file;
    }

    public function test_closed_by_default_and_member_capabilities_are_separate(): void
    {
        $url = "/marketing/{$this->a->id}/control/memory";
        $post = "/marketing/{$this->a->id}/memoria/sync";
        $this->get($url)->assertOk()->assertSee('Bloqueado')->assertDontSee('Confirmo las fuentes');
        $this->postJson($post, ['confirm' => 1, 'revision' => 1, 'brand_uuid' => $this->a->uuid, 'token' => str_repeat('x', 64)])->assertForbidden();
        DB::table('business_collaborators')->insert(['project_id' => $this->a->project_id, 'user_id' => $this->reader->id]);
        $this->actingAs($this->reader)->get($url)->assertForbidden();
        $this->actingAs($this->owner);
        $this->enable($this->a);
        $this->enable($this->b);
        $this->change($this->a, '/colaboradores', ['email' => $this->reader->email, 'permissions' => ['memory']], 'post');
        $data = $this->form($this->a);
        $this->postJson($post, ['confirm' => 0] + $data)->assertUnprocessable();
        $this->postJson($post, ['brand_uuid' => $this->b->uuid] + $data)->assertForbidden();
        $this->postJson($post, ['actor_id' => $this->reader->id] + $data)->assertUnprocessable();
        $this->postJson($post, ['token' => $this->form($this->b)['token']] + $data)->assertConflict();
        $this->actingAs($this->reader)->get($url)->assertOk()->assertDontSee('Fuentes elegibles');
        $this->get("/marketing/{$this->b->id}/control/memory")->assertForbidden();
        $this->postJson($post, $data)->assertForbidden();
        $this->assertDatabaseCount('brand_memory_scopes', 0);
    }

    public function test_visual_fingerprint_follows_read_permission_independently_of_image_generation(): void
    {
        $a = $this->a;
        $this->enable($a, false);
        $this->change($a, '', ['section' => 'visual', 'data' => ['style' => 'Moderno', 'colors' => [], 'fonts' => []]]);
        $this->sync($a)->assertJson(['added' => 1]);
        $this->change($a, '/politicas', ['settings' => ['visual' => true]]);
        $this->sync($a)->assertJson(['added' => 1, 'removed' => 0]);
        $this->change($a, '/politicas', ['settings' => ['visual' => false, 'images' => true]]);
        $this->sync($a)->assertJson(['added' => 0, 'removed' => 1]);
    }

    public function test_preview_and_incremental_sync_only_change_eligible_differences(): void
    {
        $a = $this->a;
        $this->enable($a, false);
        $uuid = $this->preference($a);
        $this->get("/marketing/$a->id/control/memory")->assertOk()->assertSee($uuid)->assertDontSee('PIN privado')
            ->assertDontSee('Taller Boreal')->assertDontSee('Estilo reservado')->assertSee('Reconstruir');
        $this->assertDatabaseCount('brand_memory_runs', 0);
        $this->assertDatabaseCount('brand_memory_sources', 0);
        $this->sync($a)->assertJson(['added' => 2, 'modified' => 0, 'removed' => 0]);
        $this->sync($a)->assertJson(['added' => 0, 'modified' => 0, 'removed' => 0]);
        $this->assertDatabaseCount('brand_memory_sources', 2);
        $before = $this->preview($a)['scope'];
        $this->change($a, '', ['section' => 'general', 'data' => ['name' => 'Limonada Sol', 'status' => 'active', 'social' => []]]);
        $events = DB::table('brand_changes')->count();
        $this->artisan('memory:run sync --dry-run --batch=1')->expectsOutputToContain('cambios 1')->assertSuccessful();
        $this->assertEquals($before, $this->preview($a)['scope']);
        $this->assertDatabaseCount('brand_memory_runs', 2);
        $this->artisan('memory:run sync')->assertSuccessful();
        $after = $this->preview($a)['scope'];
        $this->assertSame($a->revision, (int) $after->revision);
        $this->assertNotSame($after->source_hash, $before->source_hash);
        $this->assertSame(2, (int) $after->identity_version);
        $this->assertDatabaseCount('brand_changes', $events);
        $this->artisan('memory:run sync')->expectsOutputToContain('revisados 0')->assertSuccessful();
        $this->assertDatabaseCount('brand_memory_runs', 3);
        foreach (['brand_memory_sources', 'brand_memory_runs', 'brand_memory_scopes'] as $table) {
            $json = DB::table($table)->get()->toJson();
            foreach (['Limonada', '9876', 'Estilo reservado', $this->owner->email] as $private) {
                $this->assertStringNotContainsString($private, $json);
            }
        }
    }

    public function test_human_confirmation_and_rebuild_are_scoped_and_stale_forms_fail(): void
    {
        $a = $this->a;
        $this->enable($a);
        $this->enable($this->b);
        $this->sync($a);
        $this->sync($this->b);
        $other = $this->preview($this->b);
        $old = $this->form($a);
        $this->change($a, '', ['section' => 'voice', 'data' => ['tone' => 'Preciso']]);
        $this->postJson("/marketing/$a->id/memoria/sync", $old)->assertConflict();
        $this->artisan('memory:run sync')->assertSuccessful();
        $this->assertSame(['identity'], $this->preview($a)['usable']);
        $this->assertSame('pending', $this->preview($a)['scope']->status);
        $this->sync($a, 'rebuild')->assertJson(['added' => 1]);
        $this->assertSame(['identity', 'voice'], $this->preview($a)['usable']);
        $this->artisan("memory:run rebuild --brand=$a->uuid --actor={$this->owner->id}")->assertSuccessful();
        $this->assertSame(['identity', 'voice'], $this->preview($a)['usable']);
        $this->assertEquals($other, $this->preview($this->b));
        $this->artisan('memory:run rebuild')->assertExitCode(2);
    }

    public function test_expiry_missing_and_damaged_files_block_use_without_an_event(): void
    {
        $a = $this->a;
        $this->enable($a);
        $today = $a->today();
        $this->preference($a, $today);
        $this->manual($today);
        $missing = $this->manual();
        $corrupt = $this->manual();
        $this->sync($a)->assertJson(['added' => 5]);
        $this->assertSame($today, $this->preview($a)['expires']);
        $old = $this->form($a);
        $this->travel(2)->days();
        Storage::disk('brands')->delete($missing->path);
        Storage::disk('brands')->put($corrupt->path, 'corrupt');
        $this->assertSame(['identity'], $this->preview($a)['usable']);
        $this->postJson("/marketing/$a->id/memoria/sync", $old)->assertConflict();
        $this->artisan('memory:run reconcile')->expectsOutputToContain('bajas 4')->assertSuccessful();
        $this->assertSame(4, $this->preview($a)['retired']);
        $this->assertSame(4, DB::table('brand_memory_sources')->whereNull('fingerprint')->count());
        $this->assertSame($a->revision, $a->fresh()->revision);
    }

    public function test_revocation_archive_and_policy_close_even_before_cleanup(): void
    {
        $a = $this->a;
        $this->enable($a);
        $this->enable($this->b);
        $this->change($a, '/colaboradores', ['email' => $this->reader->email, 'permissions' => ['memory', 'syncMemory', 'contexts']], 'post');
        $this->sync($a);
        $this->sync($this->b);
        $this->actingAs($this->reader);
        $this->sync($a);
        $this->actingAs($this->owner);
        $this->change($a, '/colaboradores/'.$a->members()->first()->id, ['permissions' => ['memory']]);
        $this->actingAs($this->reader);
        $this->assertSame([], $this->preview($a)['usable']);
        $this->artisan('memory:run sync --batch=1')->assertSuccessful();
        $this->assertSame('inactive', $this->preview($a)['scope']->status);
        $this->actingAs($this->owner);
        $this->assertSame(['identity'], $this->preview($a)['usable']);
        $this->change($a, '/archivar', [], 'post');
        $this->change($this->b, '/politicas', ['settings' => ['semantic' => false]]);
        $this->assertFalse($this->preview($a)['allowed']);
        $this->assertFalse($this->preview($this->b)['allowed']);
        $this->artisan('memory:run sync')->assertSuccessful();
        $this->assertSame(3, DB::table('brand_memory_sources')->whereNotNull('retired_at')->count());
    }

    public function test_pagination_and_confirmed_retirements_exclude_unauthorized_material(): void
    {
        $a = $this->a;
        $this->enable($a);
        $files = collect(range(1, 12))->map(fn () => $this->manual());
        $this->change($a, '/preferencias', ['category' => 'general', 'name' => 'Sin aprobar', 'priority' => 'high',
            'origin' => 'manual', 'description' => 'Propuesta privada'], 'post');
        $this->assertSame(13, $this->preview($a)['eligible']);
        $url = "/marketing/$a->id/control/memory";
        $this->get($url)->assertOk()->assertSee('Página 1 de 2')->assertDontSee('PDF PRIVADO')->assertDontSee('Propuesta privada');
        $this->get($url.'?page=2')->assertOk()->assertSee('Página 2 de 2')->assertSee('Identidad');
        $this->sync($a);
        $this->change($a, '/recursos/'.$files[0]->id, [], 'delete');
        $this->change($a, '/recursos/'.$files[1]->id.'/derechos', ['allow_local' => false, 'allow_external' => false, 'allow_training' => false]);
        $this->assertCount(11, $this->preview($a)['usable']);
        $this->artisan('memory:run reconcile --dry-run')->expectsOutputToContain('bajas 2')->assertSuccessful();
        $this->assertSame(0, DB::table('brand_memory_sources')->whereNull('fingerprint')->count());
        $this->sync($a)->assertJson(['removed' => 2]);
        $this->sync($a)->assertJson(['removed' => 0]);
        $this->assertTrue(Storage::disk('brands')->exists($files[0]->path));
    }

    public function test_actor_deleted_without_revision_and_other_scope_survives(): void
    {
        $a = $this->a;
        $this->enable($a);
        $this->change($a, '/colaboradores', ['email' => $this->reader->email, 'permissions' => ['memory', 'syncMemory', 'contexts']], 'post');
        $this->sync($a);
        $this->actingAs($this->reader);
        $this->sync($a);
        $this->reader->delete();
        $this->artisan('memory:run reconcile --batch=1')->assertSuccessful();
        $this->assertDatabaseHas('brand_memory_scopes', ['actor_id' => $this->reader->id, 'status' => 'inactive']);
        $this->assertDatabaseHas('brand_memory_scopes', ['actor_id' => $this->owner->id, 'status' => 'ready']);
        $this->assertSame(1, DB::table('brand_memory_sources')->whereNull('retired_at')->count());
    }

    public function test_transient_storage_failure_preserves_checkpoint_and_retry_is_idempotent(): void
    {
        $this->enable($this->a);
        $file = $this->manual();
        $this->sync($this->a);
        $before = $this->preview($this->a)['scope'];
        $file->forceFill(['disk' => 'unavailable'])->save();
        $this->assertTrue($this->preview($this->a)['failed']);
        $this->assertEquals($before, $this->preview($this->a)['scope']);
        $this->artisan('memory:run reconcile')->assertFailed();
        $this->assertSame(2, DB::table('brand_memory_sources')->whereNull('retired_at')->count());
        $file->forceFill(['disk' => 'brands'])->save();
        $this->assertSame([], $this->preview($this->a)['usable']);
        $this->artisan('memory:run sync')->expectsOutputToContain('altas 0')->assertSuccessful();
        $this->assertCount(2, $this->preview($this->a)['usable']);
    }

    public function test_failed_adapter_rolls_back_and_next_revision_remains_pending(): void
    {
        $a = $this->a;
        $this->enable($a, false);
        $this->sync($a);
        $revision = $a->revision;
        $this->change($a, '', ['section' => 'voice', 'data' => ['tone' => 'Nuevo']]);
        $fake = $this->mock(MemoryIndex::class);
        $fake->shouldReceive('entries')->andReturnUsing(fn ($id) => (new SimulatedIndex)->entries($id));
        $fake->shouldReceive('apply')->once()->andReturnUsing(function (...$args) use ($a) {
            (new SimulatedIndex)->apply(...$args);
            // Emulate a stale result before commit, then deliver the concurrent change after lock release.
            $a->fresh()->increment('revision');
        });
        $this->artisan('memory:run sync')->assertFailed();
        $this->assertDatabaseCount('brand_memory_sources', 1);
        $this->assertDatabaseHas('brand_memory_scopes', ['revision' => $revision]);
        $this->app->forgetInstance(MemoryIndex::class);
        $a->refresh()->increment('revision');
        BrandHistory::invalidate($a, 'update', $this->owner->id);
        $this->artisan('memory:run sync')->assertSuccessful();
        $this->assertDatabaseHas('brand_memory_scopes', ['revision' => $a->revision, 'failed_at' => null]);
        $this->assertDatabaseCount('brand_memory_sources', 2);
    }
}
