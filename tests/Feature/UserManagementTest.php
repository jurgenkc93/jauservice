<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;
    private const PASSWORD='MiClaveSegura2026';
    private function admin(): User {
        $user=User::factory()->create(['is_admin'=>true,'password'=>self::PASSWORD])->fresh();
        $this->actingAs($user)->withSession(['auth_version'=>$user->auth_version]);return $user;
    }
    private function data(array $extra=[]): array {
        return array_replace(['name'=>'Nueva cuenta','email'=>'new@example.com','isAdmin'=>false,'password'=>self::PASSWORD,
            'password_confirmation'=>self::PASSWORD,'current_password'=>self::PASSWORD],$extra);
    }

    public function test_only_admins_can_manage_users_and_listing_excludes_secrets(): void {
        $this->getJson('/api/users')->assertUnauthorized();
        $normal=User::factory()->create();$this->actingAs($normal);
        $this->get('/usuarios')->assertForbidden();
        foreach([['GET','/api/users'],['POST','/api/users'],['PUT','/api/users/1'],['PATCH','/api/users/1/status'],['DELETE','/api/users/1']] as [$method,$path])$this->json($method,$path,$this->data())->assertForbidden();
        $admin=$this->admin();User::factory()->count(22)->create();
        $this->get('/usuarios')->assertOk()->assertSee('data-page="usuarios"',false)->assertSee('user-management.js');
        $list=$this->getJson('/api/users')->assertOk()->assertJsonCount(20,'users')->assertJsonPath('total',24)->json();
        $this->assertSame(['id','name','email','isAdmin','role','isBlocked','revision','createdAt'],array_keys($list['users'][0]));
        $this->assertStringNotContainsString($admin->password,json_encode($list));
        $this->getJson('/api/users?search='.urlencode($admin->email))->assertJsonCount(1,'users');
    }

    public function test_create_edit_block_unblock_delete_and_conflicts_preserve_family_records(): void {
        $this->admin();
        $id=$this->postJson('/api/users',$this->data())->assertCreated()->assertJsonPath('user.isAdmin',false)->json('user.id');
        $this->assertDatabaseHas('family_trees',['owner_id'=>$id]);$this->assertDatabaseHas('family_members',['user_id'=>$id,'role'=>'owner']);
        $this->putJson('/api/users/'.$id,$this->data(['name'=>'Editado','email'=>'EDITED@example.com','isAdmin'=>true,'revision'=>1,'password'=>'OtraClaveSegura2026','password_confirmation'=>'OtraClaveSegura2026']))->assertOk()->assertJsonPath('user.revision',2)->assertJsonPath('user.email','edited@example.com');
        $target=User::findOrFail($id);$this->assertTrue(Hash::check('OtraClaveSegura2026',$target->password));$this->assertSame(2,$target->auth_version);
        $this->putJson('/api/users/'.$id,$this->data(['revision'=>1]))->assertConflict();
        $this->patchJson('/api/users/'.$id.'/status',['current_password'=>self::PASSWORD,'isBlocked'=>true,'revision'=>2])->assertOk()->assertJsonPath('user.isBlocked',true);
        $this->patchJson('/api/users/'.$id.'/status',['current_password'=>self::PASSWORD,'isBlocked'=>false,'revision'=>3])->assertOk()->assertJsonPath('user.isBlocked',false);
        $this->deleteJson('/api/users/'.$id,['current_password'=>self::PASSWORD,'revision'=>4])->assertOk();
        $this->assertNull(User::find($id));$this->assertNotNull(User::withTrashed()->find($id)->deleted_at);
        $this->assertDatabaseHas('family_trees',['owner_id'=>$id]);
        $this->getJson('/api/users?search=edited@example.com')->assertJsonCount(0,'users');
        $this->postJson('/api/users',$this->data(['email'=>'edited@example.com']))->assertUnprocessable();
    }

    public function test_validation_requires_admin_password_strong_confirmed_password_unique_email_and_revision(): void {
        $this->admin();
        $this->postJson('/api/users',$this->data(['current_password'=>'WrongPassword2026']))->assertUnprocessable();
        foreach(['lowercaseonly123','UPPERCASEONLY123','MissingNumbers','Short1'] as $password)$this->postJson('/api/users',$this->data(['password'=>$password,'password_confirmation'=>$password]))->assertUnprocessable();
        $this->postJson('/api/users',$this->data(['password_confirmation'=>'DifferentPassword2026']))->assertUnprocessable();
        $this->postJson('/api/users',$this->data(['email'=>'invalid']))->assertUnprocessable();
        $this->postJson('/api/users',$this->data(['name'=>'   ']))->assertUnprocessable();
        $this->postJson('/api/users',$this->data(['email'=>['invalid']]))->assertUnprocessable();
        $long='Aa1'.str_repeat('x',70);
        $this->postJson('/api/users',$this->data(['password'=>$long,'password_confirmation'=>$long]))->assertUnprocessable();
        $null="ValidPassword1\0Bad";
        $this->postJson('/api/users',$this->data(['password'=>$null,'password_confirmation'=>$null]))->assertUnprocessable();
        $id=$this->postJson('/api/users',$this->data())->assertCreated()->json('user.id');
        $this->postJson('/api/users',$this->data(['email'=>'NEW@example.com']))->assertUnprocessable();
        $this->putJson('/api/users/'.$id,$this->data(['revision'=>1,'password'=>null,'password_confirmation'=>null]))->assertOk();
        $this->putJson('/api/users/'.$id,$this->data())->assertUnprocessable();
        $this->assertDatabaseCount('users',2);$this->assertDatabaseCount('family_trees',1);
    }

    public function test_admin_cannot_delete_block_or_demote_self_and_mutations_require_csrf(): void {
        $admin=$this->admin();
        $this->deleteJson('/api/users/'.$admin->id,['current_password'=>self::PASSWORD,'revision'=>1])->assertUnprocessable();
        $this->patchJson('/api/users/'.$admin->id.'/status',['current_password'=>self::PASSWORD,'revision'=>1,'isBlocked'=>true])->assertUnprocessable();
        $this->putJson('/api/users/'.$admin->id,$this->data(['email'=>$admin->email,'revision'=>1,'isAdmin'=>false]))->assertUnprocessable();
        $this->assertTrue($admin->fresh()->isAdmin());
        $this->app['env']='local';
        try{$this->postJson('/api/users',$this->data())->assertStatus(419);}finally{$this->app['env']='testing';}
    }

    public function test_security_edit_revokes_previous_sessions_even_without_database_session_driver(): void {
        $admin=$this->admin();$target=User::factory()->create(['password'=>self::PASSWORD])->fresh();
        $this->putJson('/api/users/'.$target->id,$this->data(['email'=>$target->email,'revision'=>1]))->assertOk();
        Auth::forgetGuards();
        $this->actingAs($target->fresh())->withSession(['auth_version'=>1])->getJson('/api/trees/1')->assertUnauthorized();
        $this->actingAs($admin)->withSession(['auth_version'=>1])->patchJson('/api/users/'.$target->id.'/status',['current_password'=>self::PASSWORD,'isBlocked'=>true,'revision'=>2])->assertOk();
        Auth::forgetGuards();
        $this->actingAs($target->fresh())->withSession(['auth_version'=>$target->fresh()->auth_version])->getJson('/api/trees/1')->assertUnauthorized();
    }
    public function test_account_actions_are_audited_without_names_emails_or_passwords(): void {
        $this->admin();$logs=new \Monolog\Handler\TestHandler();\Illuminate\Support\Facades\Log::channel('audit')->pushHandler($logs);
        $id=$this->postJson('/api/users',$this->data(['name'=>'Private User Marker','email'=>'private-user-marker@example.com']))->assertCreated()->json('user.id');
        $this->patchJson('/api/users/'.$id.'/status',['current_password'=>self::PASSWORD,'isBlocked'=>true,'revision'=>1])->assertOk();
        $this->deleteJson('/api/users/'.$id,['current_password'=>self::PASSWORD,'revision'=>2])->assertOk();
        $records=$logs->getRecords();$events=array_map(fn($record)=>$record->message,$records);
        foreach(['account.created','account.blocked','account.deleted'] as $event)$this->assertContains($event,$events);
        $encoded=json_encode($records);
        foreach(['Private User Marker','private-user-marker@example.com',self::PASSWORD] as $secret)$this->assertStringNotContainsString($secret,$encoded);
    }
}
