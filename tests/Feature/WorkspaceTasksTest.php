<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CreateAccount;
use App\Services\BusinessWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkspaceTasksTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $name, bool $admin = false): User
    {
        $u=app(CreateAccount::class)->create($name,strtolower($name).'@example.com','MiClaveSegura2026');
        $u->forceFill(['is_admin'=>$admin])->save();
        return $u->fresh();
    }

    private function actor(User $user, ?User $owner = null): static
    {
        return $this->actingAs($user)->withSession(['auth_version'=>$user->auth_version])
            ->withHeader('X-Workspace-Owner',(string)($owner??$user)->id);
    }

    private function task(array $extra = []): array
    {
        return array_replace(['id'=>(string)Str::uuid(),'title'=>'Planificar entrega','description'=>'Descripción de prueba',
            'business'=>null,'parent'=>null,'status'=>'Por hacer','priority'=>'Alta','tags'=>'Operación',
            'start'=>'2026-12-15','end'=>'2026-12-18','progress'=>0],$extra);
    }

    private function business(User $u): void
    {
        app(BusinessWorkspace::class)->save($u->id,['businesses'=>[['id'=>1,'name'=>'Negocio de '.$u->name,'type'=>'Negocio','description'=>'Proyecto','icon'=>'B']],
            'products'=>[],'movements'=>[],'sales'=>[],'closings'=>[]],0,(string)Str::uuid());
    }

    public function test_tasks_are_private_persisted_versioned_and_have_one_level(): void
    {
        $owner=$this->user('Owner',true);$other=$this->user('Other',true);$this->business($owner);
        $this->actor($owner)->getJson('/api/workspace-tasks')->assertOk()->assertJsonPath('tasks', [])->assertJsonCount(4, 'statuses');
        $parent=$this->task(['business'=>1]);
        $this->postJson('/api/workspace-tasks',$parent+['createdBy'=>$other->id])->assertCreated()->assertJsonPath('tasks.0.createdBy',(string)$owner->id);
        $child=$this->task(['business'=>1,'parent'=>$parent['id']]);
        $this->postJson('/api/workspace-tasks',$child)->assertCreated()->assertJsonCount(2,'tasks');
        $this->postJson('/api/workspace-tasks',$this->task(['business'=>1,'parent'=>$child['id']]))->assertUnprocessable();
        $this->postJson('/api/workspace-tasks',$this->task(['parent'=>$parent['id']]))->assertUnprocessable();
        $this->postJson('/api/workspace-tasks',$this->task(['business'=>999]))->assertUnprocessable();
        $this->postJson('/api/workspace-tasks',$this->task(['end'=>'2026-12-01']))->assertUnprocessable();
        $change=array_replace($parent,['revision'=>1,'status'=>'Terminada','progress'=>3,'start'=>'2026-12-20','end'=>'2026-12-22']);
        $this->putJson('/api/workspace-tasks/'.$parent['id'],$change)->assertOk()->assertJsonPath('tasks.0.progress',100)->assertJsonPath('tasks.0.revision',2);
        $this->putJson('/api/workspace-tasks/'.$parent['id'],$change)->assertConflict();
        $this->putJson('/api/workspace-tasks/'.$parent['id'],array_replace($change,['revision'=>2,'parent'=>$child['id']]))->assertUnprocessable();
        $this->actor($other)->getJson('/api/workspace-tasks')->assertJsonPath('tasks', []);
        $this->actor($other,$owner)->getJson('/api/workspace-tasks')->assertForbidden();
        $this->putJson('/api/workspace-tasks/'.$parent['id'],$change)->assertForbidden();
        $this->assertDatabaseCount('workspace_tasks',2);
    }

    public function test_statuses_are_versioned_per_owner_and_reassign_tasks_without_losing_progress(): void
    {
        $owner = $this->user('Owner');
        $other = $this->user('Other');
        $url = '/api/workspace-task-statuses';
        $status = ['name' => 'En espera', 'kind' => 'pending', 'position' => 2, 'revision' => 0];
        $id = $this->actor($owner)->postJson($url, $status)->assertCreated()
            ->assertJsonPath('statuses.1.name', 'En espera')->assertJsonPath('workflowRevision', 1)->json('statuses.1.id');
        $this->postJson($url, $status)->assertConflict();
        $this->postJson($url, ['name' => 'EN REVISION', 'kind' => 'active', 'revision' => 1])->assertUnprocessable();
        $task = $this->task(['status' => 'En espera', 'progress' => 25, 'tags' => ['Diseño', 'Pruebas']]);
        $this->postJson('/api/workspace-tasks', $task)->assertCreated();
        $this->actor($other)->getJson('/api/workspace-tasks')->assertJsonCount(4, 'statuses');
        $this->postJson('/api/workspace-tasks', $task)->assertUnprocessable();
        $this->actor($owner)->putJson("$url/$id", ['name' => 'Pausada', 'kind' => 'pending', 'revision' => 1])
            ->assertOk()->assertJsonPath('tasks.0.status', 'Pausada')->assertJsonPath('tasks.0.revision', 2)
            ->assertJsonPath('tasks.0.progress', 25)->assertJsonPath('tasks.0.tags', $task['tags']);
        $this->putJson('/api/workspace-tasks/'.$task['id'], $task + ['revision' => 1])->assertConflict();
        $this->deleteJson("$url/$id", ['revision' => 2])->assertUnprocessable();
        $this->deleteJson("$url/$id", ['revision' => 2, 'replacement' => $id])->assertUnprocessable();
        $this->putJson("$url/4", ['revision' => 2, 'name' => 'Entregada', 'kind' => 'done'])->assertOk();
        $this->deleteJson("$url/$id", ['revision' => 3, 'replacement' => 4])->assertOk()
            ->assertJsonCount(4, 'statuses')->assertJsonPath('tasks.0.status', 'Entregada')->assertJsonPath('tasks.0.progress', 100);
        $this->deleteJson("$url/4", ['revision' => 4, 'replacement' => 1])->assertUnprocessable();
        $this->putJson('/api/workspace-tasks/'.$task['id'], array_replace($task, ['status' => 'Por hacer', 'revision' => 3, 'progress' => 100]))
            ->assertOk()->assertJsonPath('tasks.0.progress', 0);
        $this->deleteJson("$url/2", ['revision' => 4])->assertOk()->assertJsonCount(3, 'statuses');
        $this->putJson("$url/1", ['revision' => 5, 'name' => 'Por hacer', 'kind' => 'pending', 'position' => 2])
            ->assertOk()->assertJsonPath('statuses.1.id', 1)->assertJsonPath('tasks.0.revision', 4);
    }

    public function test_tags_are_individual_selections_and_collaborators_use_the_owners_statuses(): void
    {
        $owner = $this->user('Owner', true);
        $reader = $this->user('Reader');
        $this->business($owner);
        $this->actor($owner)->postJson('/api/workspace-collaborators', ['business' => 1, 'userId' => $reader->id])->assertOk();
        $url = '/api/workspace-task-statuses';
        $status = ['name' => 'Entregada', 'kind' => 'done', 'revision' => 0];
        $this->postJson($url, $status)->assertCreated();
        $this->actor($reader, $owner)->postJson($url, $status)->assertForbidden();
        $this->putJson("$url/1", $status)->assertForbidden();
        $this->deleteJson("$url/1", ['revision' => 1])->assertForbidden();
        foreach ([[], [''], ['Diseño', 'diseno'], [str_repeat('x', 41)], [['a']]] as $invalid) {
            $this->postJson('/api/workspace-tasks', $this->task(['business' => 1, 'tags' => $invalid]))->assertUnprocessable();
        }
        $task = $this->task(['business' => 1, 'status' => 'Entregada', 'tags' => ['Diseño', 'A, B', 'Operación']]);
        $this->postJson('/api/workspace-tasks', $task)->assertCreated()->assertJsonPath('tasks.0.progress', 100);
        $this->getJson('/api/workspace-tasks')->assertJsonPath('tasks.0.tags', $task['tags']);
        $this->putJson('/api/workspace-tasks/'.$task['id'], array_replace($task, ['revision' => 1, 'tags' => 'Legado']))
            ->assertOk()->assertJsonPath('tasks.0.tags', ['Legado']);
    }

    public function test_multiple_parents_are_kept_in_one_project_and_one_level(): void
    {
        $owner = $this->user('Owner', true);
        $this->business($owner);
        $this->actor($owner);
        $url = '/api/workspace-tasks';
        $one = $this->task(['business' => 1]);
        $two = $this->task(['business' => 1]);
        $three = $this->task(['business' => 1]);
        $private = $this->task();
        foreach ([$one, $two, $three, $private] as $task) {
            $this->postJson($url, $task)->assertCreated();
        }
        $parents = [$two['id'], $one['id']];
        $child = $this->task(['business' => 1, 'parents' => $parents]);
        $this->postJson($url, $child)->assertCreated()->assertJsonPath('tasks.4.parent', $two['id'])
            ->assertJsonPath('tasks.4.parents', $parents);
        foreach ([$one['id'], $child['id'], $private['id'], (string) Str::uuid()] as $invalid) {
            $this->postJson($url, $this->task(['business' => 1, 'parents' => [$one['id'], $invalid]]))->assertUnprocessable();
        }
        $this->putJson($url.'/'.$one['id'], $one + ['revision' => 1, 'parents' => [$three['id']]])->assertUnprocessable();
        $this->putJson($url.'/'.$one['id'], array_replace($one, ['revision' => 1, 'business' => null]))->assertUnprocessable();
        $this->putJson($url.'/'.$child['id'], array_replace($child, ['revision' => 1, 'parents' => [$child['id']]]))->assertUnprocessable();
        $legacy = array_replace($child, ['parent' => $two['id'], 'revision' => 1]);
        unset($legacy['parents']);
        $this->putJson($url.'/'.$child['id'], $legacy)->assertOk()->assertJsonPath('tasks.4.parents', $parents);
        $this->putJson($url.'/'.$child['id'], array_replace($child, ['revision' => 2, 'parents' => [$one['id']]]))
            ->assertOk()->assertJsonPath('tasks.4.parents', [$one['id']])->assertJsonPath('tasks.4.parent', $one['id']);
        $this->assertDatabaseCount('workspace_task_extra_parents', 0);
        $this->putJson($url.'/'.$child['id'], array_replace($child, ['revision' => 3, 'parents' => []]))
            ->assertOk()->assertJsonPath('tasks.4.parents', [])->assertJsonPath('tasks.4.parent', null);
    }

    public function test_description_preview_and_storage_share_the_same_html_rules(): void
    {
        $owner = $this->user('Writer');
        $url = '/api/workspace-tasks';
        $raw = '<h3>Revisión</h3><ul><li><strong onclick="bad()">Diseño &amp; color</strong></li></ul>'
            .'<script>bad()</script><img src="x"><a href="javascript:bad()">Texto</a>';
        $clean = '<h3>Revisión</h3><ul><li><strong>Diseño &amp; color</strong></li></ul>Texto';
        $this->actor($owner)->postJson($url.'/preview', ['descriptionHtml' => $raw])
            ->assertOk()->assertJsonPath('html', $clean);
        $this->assertDatabaseCount('workspace_tasks', 0);
        $task = $this->task(['descriptionHtml' => $raw]);
        $this->postJson($url, $task)->assertCreated()
            ->assertJsonPath('tasks.0.descriptionHtml', $clean)
            ->assertJsonPath('tasks.0.description', "Revisión\nDiseño & color\nTexto");
        $this->assertDatabaseHas('workspace_tasks', ['client_id' => $task['id'], 'description_html' => $clean]);
        $saved = $this->getJson($url)->json('tasks.0');
        $this->putJson($url.'/'.$task['id'], array_replace($saved, ['status' => 'En curso']))
            ->assertOk()->assertJsonPath('tasks.0.descriptionHtml', $clean);
        $this->putJson($url.'/'.$task['id'], array_replace($saved, ['revision' => 2, 'descriptionHtml' => '']))
            ->assertOk()->assertJsonPath('tasks.0.descriptionHtml', null)->assertJsonPath('tasks.0.description', '');
        $this->postJson($url, $this->task(['description' => 'Usar <strong> como ejemplo']))
            ->assertCreated()->assertJsonPath('tasks.1.descriptionHtml', null)
            ->assertJsonPath('tasks.1.description', 'Usar <strong> como ejemplo');
        $this->postJson($url, $this->task(['descriptionHtml' => '<b>'.str_repeat('ñ', 1000).'</b>']))->assertCreated();
        $this->postJson($url, $this->task(['descriptionHtml' => '<b>'.str_repeat('ñ', 1001).'</b>']))->assertUnprocessable();
    }

    public function test_project_collaboration_is_immediate_and_roles_stay_unchanged(): void
    {
        $owner=$this->user('Owner',true);$collab=$this->user('Reader');$outsider=$this->user('Outsider',true);
        $this->business($owner);$tree=DB::table('family_trees')->where('owner_id',$owner->id)->value('id');
        $task=$this->task(['business'=>1]);
        $this->actor($owner)->postJson('/api/workspace-tasks',$task)->assertCreated();
        $this->postJson('/api/workspace-collaborators/lookup',['business'=>1,'email'=>$collab->email])->assertOk()->assertJsonPath('user.role','user');
        $this->postJson('/api/workspace-collaborators',['business'=>1,'userId'=>$collab->id,'role'=>'admin'])->assertUnprocessable();
        $this->postJson('/api/workspace-collaborators',['business'=>1,'userId'=>$collab->id])->assertOk()->assertJsonCount(2,'members');
        $this->postJson('/api/workspace-collaborators',['business'=>1,'userId'=>$collab->id])->assertOk();
        $this->assertDatabaseCount('business_collaborators',1);
        $this->actor($collab,$owner)->getJson('/api/workspace-tasks')->assertOk()->assertJsonPath('tasks.0.canEdit',false);
        $this->getJson('/api/business-workspace')->assertOk()->assertJsonPath('businesses.0.name','Negocio de Owner');
        $this->get('/negocios')->assertOk();$this->get('/movimientos')->assertOk();
        $this->get('/familia')->assertOk()->assertSee('workspace-shared');
        $this->getJson('/api/trees/'.$tree)->assertForbidden();
        $this->putJson('/api/trees/'.$tree,['people'=>[],'revision'=>1])->assertForbidden();
        $this->postJson('/api/trees/'.$tree.'/invitations',[])->assertForbidden();
        $this->putJson('/api/business-workspace',[])->assertForbidden();
        $this->postJson('/api/businesses/1/image',[])->assertForbidden();
        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/workspace-collaborators',['business'=>1,'userId'=>$outsider->id])->assertForbidden();
        $this->deleteJson('/api/workspace-collaborators/'.$owner->id)->assertForbidden();
        $this->putJson('/api/workspace-tasks/'.$task['id'],$task+['revision'=>1])->assertForbidden();
        $own=$this->task(['parent'=>$task['id'],'business'=>1,'createdBy'=>$owner->id]);
        $this->postJson('/api/workspace-tasks',$own)->assertCreated()->assertJsonPath('tasks.1.createdBy',(string)$collab->id);
        $this->putJson('/api/workspace-tasks/'.$own['id'],array_replace($own,['revision'=>1,'title'=>'Nueva fecha','start'=>'2026-12-20','end'=>'2026-12-21']))->assertOk();
        $comment=['id'=>(string)Str::uuid(),'text'=>'Comentario <script> como texto','author'=>$owner->name];
        $this->postJson('/api/workspace-tasks/'.$task['id'].'/comments',$comment)->assertCreated()->assertJsonPath('tasks.0.comments.0.author','Reader');
        $this->postJson('/api/workspace-tasks/'.$task['id'].'/comments',$comment)->assertCreated();
        $this->assertDatabaseCount('workspace_task_comments',1);
        $this->postJson('/api/workspace-tasks/'.Str::uuid().'/comments',$comment)->assertNotFound();
        $this->actor($outsider,$owner)->getJson('/api/workspace-tasks')->assertForbidden();
        $this->assertSame('user',$collab->fresh()->accessRole());
        $this->actor($owner)->deleteJson('/api/workspace-collaborators/'.$collab->id,['business'=>1])->assertOk();
        $this->actor($collab,$owner)->getJson('/api/workspace-tasks')->assertForbidden();
        $this->getJson('/api/business-workspace')->assertForbidden();$this->getJson('/api/trees/'.$tree)->assertForbidden();
        $this->assertDatabaseCount('workspace_tasks',2);$this->assertDatabaseCount('workspace_task_comments',1);
    }

    public function test_space_selection_blocked_users_and_membership_do_not_propagate(): void
    {
        $owner=$this->user('Owner',true);$collab=$this->user('Reader');$third=$this->user('Third');$this->business($owner);$this->business($collab);
        $this->actor($owner)->postJson('/api/workspace-collaborators',['business'=>1,'userId'=>$collab->id])->assertOk();
        $this->actor($collab)->postJson('/api/workspace-collaborators',['business'=>1,'userId'=>$third->id])->assertOk();
        $this->actor($third,$owner)->getJson('/api/workspace-tasks')->assertForbidden();
        $this->actor($collab)->postJson('/api/workspaces/select',['ownerId'=>$owner->id])->assertOk()->assertSessionHas('workspace_owner',$owner->id);
        $this->postJson('/api/workspaces/select',['ownerId'=>$third->id])->assertForbidden();
        $this->actor($owner)->postJson('/api/workspace-collaborators',['business'=>1,'userId'=>$owner->id])->assertUnprocessable();
        $third->forceFill(['is_blocked'=>true])->save();
        $this->postJson('/api/workspace-collaborators',['business'=>1,'userId'=>$third->id])->assertNotFound();
        $owner->forceFill(['is_blocked'=>true])->save();
        $this->actor($collab,$owner)->getJson('/api/workspace-tasks')->assertForbidden();
    }

    public function test_images_and_family_documents_follow_the_shared_read_permissions(): void
    {
        \Illuminate\Support\Facades\Storage::fake('business');
        \Illuminate\Support\Facades\Storage::fake('family');
        $owner=$this->user('Owner',true);$reader=$this->user('Reader');$stranger=$this->user('Stranger',true);
        $this->business($owner);
        $image=\Illuminate\Http\UploadedFile::fake()->createWithContent('cover.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        $url=$this->actor($owner)->post('/api/businesses/1/image',['revision'=>1,'image'=>$image],['Accept'=>'application/json'])->assertOk()->json('businesses.0.imageUrl');
        $tree=DB::table('family_trees')->where('owner_id',$owner->id)->first();$person=json_decode($tree->people,true)[0]['id'];
        $profile=DB::table('family_profiles')->insertGetId(['tree_id'=>$tree->id,'person_id'=>$person,'revision'=>1,'content'=>json_encode(['stories'=>[],'documents'=>[['id'=>'doc1','title'=>'Documento','name'=>'doc.txt']]]),'created_at'=>now(),'updated_at'=>now()]);
        \Illuminate\Support\Facades\Storage::disk('family')->put('shared/doc.txt','Documento compartido');
        $asset=DB::table('family_assets')->insertGetId(['profile_id'=>$profile,'client_id'=>'doc1','kind'=>'document','path'=>'shared/doc.txt','name'=>'doc.txt','mime'=>'text/plain','size'=>21,'created_at'=>now(),'updated_at'=>now()]);
        $this->postJson('/api/workspace-collaborators',['business'=>1,'userId'=>$reader->id])->assertOk();
        $this->actor($reader,$owner)->get($url)->assertOk();
        $this->get('/api/family-assets/'.$asset)->assertForbidden();
        $this->actor($stranger)->get($url)->assertNotFound();
        $this->get('/api/family-assets/'.$asset)->assertForbidden();
        $this->actor($owner)->deleteJson('/api/workspace-collaborators/'.$reader->id,['business'=>1])->assertOk();
        $this->actor($reader,$owner)->get($url)->assertNotFound();
        $this->get('/api/family-assets/'.$asset)->assertForbidden();
    }

    public function test_access_is_limited_to_the_selected_business_and_revocation_is_independent(): void
    {
        $owner=$this->user('Owner',true);$reader=$this->user('Reader');$privateReader=$this->user('PrivateReader');
        $this->business($owner);
        $service=app(BusinessWorkspace::class);$state=$service->snapshot($owner->id);
        $state['businesses'][]=['id'=>2,'name'=>'Proyecto reservado','type'=>'Trabajo independiente','description'=>'Privado','icon'=>'P'];
        foreach([1,2] as $business){
            $state['products'][]=['id'=>'p'.$business,'business'=>$business,'name'=>'Producto '.$business,'priceCents'=>100];
            $state['movements'][]=['id'=>'m'.$business,'business'=>$business,'type'=>'income','amount'=>10,'date'=>'2026-12-15','concept'=>'Ingreso '.$business,'category'=>'Servicios','method'=>'Efectivo','notes'=>''];
        }
        $service->save($owner->id,$state,1,(string)Str::uuid());
        $one=$this->task(['business'=>1]);$two=$this->task(['business'=>2]);$unassigned=$this->task();
        $this->actor($owner)->postJson('/api/workspace-tasks',$one)->assertCreated();
        $this->postJson('/api/workspace-tasks',$two)->assertCreated();$this->postJson('/api/workspace-tasks',$unassigned)->assertCreated();
        $this->postJson('/api/workspace-collaborators',['userId'=>$reader->id])->assertUnprocessable();
        $this->postJson('/api/workspace-collaborators',['business'=>1,'userId'=>$reader->id])->assertOk();
        $this->postJson('/api/workspace-collaborators',['business'=>2,'userId'=>$privateReader->id])->assertOk();
        $this->actor($reader,$owner)->getJson('/api/business-workspace')->assertOk()->assertJsonCount(1,'businesses')->assertJsonCount(1,'products')->assertJsonCount(1,'movements')->assertJsonPath('businesses.0.id',1);
        $this->get('/negocios/2')->assertNotFound();$this->get('/negocios/1')->assertOk()->assertDontSee('Proyecto reservado');
        $this->getJson('/api/workspace-collaborators?business=2')->assertNotFound();
        $this->getJson('/api/workspace-collaborators?business=1')->assertOk()->assertJsonCount(2,'members')->assertJsonCount(2,'allMembers');
        $this->getJson('/api/workspace-tasks')->assertOk()->assertJsonCount(1,'tasks')->assertJsonPath('tasks.0.id',$one['id']);
        $this->postJson('/api/workspace-tasks',$this->task(['business'=>2]))->assertForbidden();
        $this->postJson('/api/workspace-tasks',$this->task())->assertForbidden();
        $this->putJson('/api/workspace-tasks/'.$two['id'],array_replace($two,['revision'=>1,'business'=>1]))->assertNotFound();
        $this->postJson('/api/workspace-tasks/'.$two['id'].'/comments',['id'=>(string)Str::uuid(),'text'=>'Fuera del proyecto'])->assertNotFound();
        $this->actor($owner)->postJson('/api/workspace-collaborators',['business'=>2,'userId'=>$reader->id])->assertOk();
        $this->actor($reader,$owner)->getJson('/api/workspace-tasks')->assertJsonCount(2,'tasks');
        $authored=$this->task(['business'=>1]);$this->postJson('/api/workspace-tasks',$authored)->assertCreated();
        $this->actor($owner)->deleteJson('/api/workspace-collaborators/'.$reader->id,['business'=>1])->assertOk();
        $this->actor($reader,$owner)->getJson('/api/business-workspace')->assertOk()->assertJsonCount(1,'businesses')->assertJsonPath('businesses.0.id',2);
        $this->getJson('/api/workspace-tasks')->assertJsonCount(1,'tasks')->assertJsonPath('tasks.0.id',$two['id']);
        // Authorship cannot be used to move a revoked project's task into an accessible one.
        $this->putJson('/api/workspace-tasks/'.$authored['id'],array_replace($authored,['revision'=>1,'business'=>2]))->assertNotFound();
        $this->getJson('/api/workspace-collaborators?business=1')->assertNotFound();
        $this->actor($owner)->getJson('/api/workspace-tasks')->assertJsonCount(4,'tasks');
    }

    public function test_a_collaborators_tasks_are_visible_to_every_member_of_the_same_business(): void
    {
        $owner = $this->user('Owner', true);
        $author = $this->user('Author');
        $peer = $this->user('Peer');
        $this->business($owner);
        $this->actor($owner)->postJson('/api/workspace-tasks', $this->task(['title' => 'Personal']))->assertCreated();
        foreach ([$author, $peer] as $member) {
            $this->postJson('/api/workspace-collaborators', ['business' => 1, 'userId' => $member->id])->assertOk();
        }

        $root = $this->task(['business' => 1, 'title' => 'Entrega en equipo']);
        $child = $this->task(['business' => 1, 'parent' => $root['id'], 'title' => 'Preparar datos']);
        $this->actor($author, $owner)->postJson('/api/workspace-tasks', $root)->assertCreated();
        $this->postJson('/api/workspace-tasks', $child)->assertCreated();
        $this->postJson('/api/workspace-tasks/'.$child['id'].'/comments', [
            'id' => (string) Str::uuid(), 'text' => 'Datos listos',
        ])->assertCreated();

        foreach ([$owner, $peer] as $viewer) {
            $board = $this->actor($viewer, $owner)->get('/tareas')->assertOk()->viewData('collaboration')['taskBoard'];
            $this->assertSame($board, $this->getJson('/api/workspace-tasks')->assertOk()->json());
            $tasks = collect($board['tasks'])->keyBy('id');
            $this->assertCount($viewer === $owner ? 3 : 2, $tasks);
            $this->assertSame((string) $author->id, $tasks[$root['id']]['createdBy']);
            $this->assertSame($viewer === $owner, $tasks[$root['id']]['canEdit']);
            $this->assertSame($root['id'], $tasks[$child['id']]['parent']);
            $this->assertSame('Datos listos', $tasks[$child['id']]['comments'][0]['text']);
        }
        $this->putJson('/api/workspace-tasks/'.$root['id'], $root + ['revision' => 1])->assertForbidden();
        $this->actor($owner)->deleteJson('/api/workspace-collaborators/'.$author->id, ['business' => 1])->assertOk();
        $this->actor($author, $owner)->getJson('/api/workspace-tasks')->assertForbidden();
        $this->actor($peer, $owner)->getJson('/api/workspace-tasks')->assertJsonCount(2, 'tasks');
    }

    public function test_legacy_space_access_is_migrated_only_to_existing_projects(): void
    {
        $owner=$this->user('Owner',true);$reader=$this->user('Reader');$this->business($owner);
        DB::table('workspace_collaborators')->insert(['owner_id'=>$owner->id,'user_id'=>$reader->id,'created_at'=>now(),'updated_at'=>now()]);
        $migration=require database_path('migrations/2026_12_20_000000_scope_collaborators_to_businesses.php');
        $migration->copyExistingAccess();$migration->copyExistingAccess();
        $this->assertDatabaseCount('business_collaborators',1);
        $service=app(BusinessWorkspace::class);$state=$service->snapshot($owner->id);
        $state['businesses'][]=['id'=>2,'name'=>'Nuevo proyecto','type'=>'Negocio','description'=>'Nuevo','icon'=>'N'];
        $service->save($owner->id,$state,1,(string)Str::uuid());
        $this->actor($reader,$owner)->getJson('/api/business-workspace')->assertJsonCount(1,'businesses')->assertJsonPath('businesses.0.id',1);
        $this->actor($owner)->deleteJson('/api/workspace-collaborators/'.$reader->id,['business'=>1])->assertOk();
        $this->assertDatabaseCount('workspace_collaborators',1); // Archived rows no longer grant access.
        $this->actor($reader,$owner)->getJson('/api/business-workspace')->assertForbidden();
    }
}
