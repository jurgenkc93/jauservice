<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BusinessWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_cannot_grant_admin_and_normal_users_only_access_family(): void
    {
        $this->postJson('/api/register',['name'=>'Usuario','email'=>'user@example.com','password'=>'MiClaveSegura2026','password_confirmation'=>'MiClaveSegura2026','is_admin'=>true,'isAdmin'=>true,'role'=>'admin'])->assertCreated();
        $user=User::where('email','user@example.com')->firstOrFail();
        $this->assertFalse($user->isAdmin());
        $this->assertFalse($user->fill(['is_admin'=>true])->isAdmin());
        $this->get('/inicio')->assertRedirect('/familia');
        $this->get('/familia')->assertOk()->assertSee('data-page="familia"',false)->assertDontSee('data-page="negocios"',false)->assertDontSee('data-page="movimientos"',false)->assertDontSee('data-page="inicio"',false);
        $tree=DB::table('family_trees')->where('owner_id',$user->id)->value('id');
        $this->getJson('/api/trees/'.$tree)->assertOk();
        $this->get('/familia/1')->assertOk();
        $this->get('/login')->assertOk();
        foreach(['/negocios','/negocios/1','/movimientos'] as $path)$this->get($path)->assertForbidden();
        foreach([['GET','/api/business-workspace'],['PUT','/api/business-workspace'],['POST','/api/business-workspace/import'],['GET','/api/business-sales/1'],['GET','/api/businesses/1/image'],['POST','/api/businesses/1/image']] as [$method,$path])$this->json($method,$path,['is_admin'=>true])->assertForbidden();
        $this->assertDatabaseCount('business_projects',0);
    }

    public function test_admin_can_access_both_sections_but_finances_remain_private_between_admins(): void
    {
        $owner=User::factory()->create(['is_admin'=>true]);
        app(BusinessWorkspace::class)->save($owner->id,['businesses'=>[['id'=>1,'name'=>'Privado','type'=>'Negocio','description'=>'','icon'=>'N']],'products'=>[],'movements'=>[],'sales'=>[],'closings'=>[]],0,(string)Str::uuid());
        $this->actingAs($owner);
        foreach(['/inicio','/negocios','/movimientos','/negocios/1'] as $path)$this->get($path)->assertOk();
        $this->get('/familia')->assertOk();$this->get('/negocios')->assertSee('data-page="negocios"',false);
        $this->getJson('/api/business-workspace')->assertOk()->assertJsonCount(1,'businesses');
        $this->actingAs(User::factory()->create(['is_admin'=>true]))->get('/negocios/1')->assertNotFound();
        $this->getJson('/api/business-workspace')->assertOk()->assertJsonCount(0,'businesses');
    }

    public function test_admin_command_promotes_existing_account_without_changing_password_or_duplicating_tree(): void
    {
        $user=app(\App\Services\CreateAccount::class)->create('Existente','existing@example.com','MiClaveSegura2026');
        $hash=$user->password;
        $this->artisan('app:admin',['email'=>$user->email])->assertSuccessful();
        $this->artisan('app:admin',['email'=>$user->email])->assertSuccessful();
        $this->assertTrue($user->fresh()->isAdmin());$this->assertSame($hash,$user->fresh()->password);
        $this->assertDatabaseCount('users',1);$this->assertDatabaseCount('family_trees',1);$this->assertDatabaseCount('family_members',1);
    }

    public function test_admin_command_creates_account_and_tree_with_hidden_password_prompts(): void
    {
        $this->artisan('app:admin',['email'=>'new-admin@example.com','--create'=>true,'--name'=>'Administrador'])
            ->expectsQuestion('Contraseña (mínimo 10 caracteres)','MiClaveSegura2026')
            ->expectsQuestion('Confirmar contraseña','MiClaveSegura2026')->assertSuccessful();
        $admin=User::where('email','new-admin@example.com')->firstOrFail();
        $this->assertTrue($admin->isAdmin());$this->assertTrue(Hash::check('MiClaveSegura2026',$admin->password));
        $this->assertDatabaseHas('family_trees',['owner_id'=>$admin->id]);
        $this->assertDatabaseHas('family_members',['user_id'=>$admin->id,'role'=>'owner']);
    }

    public function test_admin_command_rejects_invalid_or_missing_accounts_and_mismatched_passwords(): void
    {
        $this->artisan('app:admin',['email'=>'invalid'])->assertFailed();
        $this->artisan('app:admin',['email'=>'missing@example.com'])->assertFailed();
        $this->artisan('app:admin',['email'=>'invalid-admin@example.com','--create'=>true,'--name'=>'Administrador'])
            ->expectsQuestion('Contraseña (mínimo 10 caracteres)','MiClaveSegura2026')
            ->expectsQuestion('Confirmar contraseña','OtraClave2026')->assertFailed();
        $this->assertDatabaseCount('users',0);$this->assertDatabaseCount('family_trees',0);
    }
}
