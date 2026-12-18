<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\CreateAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SuperadminTest extends TestCase
{
    use RefreshDatabase;
    public function test_admin_cannot_change_superadmin_role_password_email_status_or_delete_account(): void {
        $owner=User::factory()->create(['is_superadmin'=>true,'is_admin'=>true,'password'=>'MiClaveSegura2026'])->fresh();
        $hash=$owner->password;$email=$owner->email;
        $admin=User::factory()->create(['is_admin'=>true,'password'=>'MiClaveSegura2026'])->fresh();
        $this->actingAs($admin)->withSession(['auth_version'=>1]);
        foreach(['user','trusted','admin'] as $role)$this->putJson('/api/users/'.$owner->id,[
            'name'=>'Changed','email'=>'changed@example.com','role'=>$role,'password'=>'OtraClaveSegura2026','password_confirmation'=>'OtraClaveSegura2026','current_password'=>'MiClaveSegura2026','revision'=>1,
        ])->assertForbidden();
        $this->patchJson('/api/users/'.$owner->id.'/status',['isBlocked'=>true,'revision'=>1,'current_password'=>'MiClaveSegura2026'])->assertForbidden();
        $this->deleteJson('/api/users/'.$owner->id,['revision'=>1,'current_password'=>'MiClaveSegura2026'])->assertForbidden();
        $this->assertTrue($owner->fresh()->isSuperadmin());$this->assertFalse($owner->fresh()->is_blocked);
        $this->assertSame($hash,$owner->fresh()->password);$this->assertSame($email,$owner->fresh()->email);$this->assertSame(1,$owner->fresh()->account_revision);
    }
    public function test_superadmin_cannot_be_granted_through_registration_or_user_management(): void {
        $this->postJson('/api/register',['name'=>'Normal','email'=>'normal@example.com','password'=>'MiClaveSegura2026','password_confirmation'=>'MiClaveSegura2026','is_superadmin'=>true,'role'=>'superadmin'])->assertCreated();
        $normal=User::where('email','normal@example.com')->first();$this->assertFalse($normal->isSuperadmin());
        $this->assertFalse($normal->fill(['is_superadmin'=>true])->isSuperadmin());
        $admin=User::factory()->create(['is_admin'=>true,'password'=>'MiClaveSegura2026'])->fresh();$this->actingAs($admin)->withSession(['auth_version'=>1]);
        $data=['name'=>'New','email'=>'new@example.com','role'=>'superadmin','current_password'=>'MiClaveSegura2026','password'=>'MiClaveSegura2026','password_confirmation'=>'MiClaveSegura2026'];
        $this->postJson('/api/users',$data)->assertUnprocessable();
        $data['role']='admin';$data['is_superadmin']=true;
        $id=$this->postJson('/api/users',$data)->assertCreated()->json('user.id');$this->assertFalse(User::find($id)->isSuperadmin());
    }
    public function test_console_promotion_is_idempotent_preserves_password_and_admin_command_cannot_downgrade(): void {
        $user=app(CreateAccount::class)->create('Propietario','owner@example.com','MiClaveSegura2026');$hash=$user->password;
        $this->artisan('app:superadmin',['email'=>$user->email])->assertSuccessful();
        $version=$user->fresh()->auth_version;
        $this->artisan('app:superadmin',['email'=>$user->email])->assertSuccessful();
        $this->artisan('app:admin',['email'=>$user->email])->assertSuccessful();
        $this->assertSame('superadmin',$user->fresh()->accessRole());$this->assertSame($hash,$user->fresh()->password);
        $this->assertSame($version,$user->fresh()->auth_version);$this->assertDatabaseCount('users',1);$this->assertDatabaseCount('family_trees',1);
        $this->actingAs($user->fresh())->withSession(['auth_version'=>$version]);
        foreach(['/usuarios','/familia','/negocios','/inicio'] as $path)$this->get($path)->assertOk();
        $this->putJson('/api/account/profile',['name'=>'Mi nombre','email'=>$user->email,'current_password'=>'MiClaveSegura2026','revision'=>$user->fresh()->account_revision,'is_superadmin'=>false])->assertOk();
        $this->assertTrue($user->fresh()->isSuperadmin());
    }
    public function test_console_can_create_superadmin_and_web_cannot_downgrade_it_even_from_another_superadmin(): void {
        $this->artisan('app:superadmin',['email'=>'new-super@example.com','--create'=>true,'--name'=>'Superadmin'])
            ->expectsQuestion('Contraseña (mínimo 10 caracteres)','MiClaveSegura2026')->expectsQuestion('Confirmar contraseña','MiClaveSegura2026')->assertSuccessful();
        $owner=User::where('email','new-super@example.com')->firstOrFail();$this->assertTrue($owner->isSuperadmin());
        $other=User::factory()->create(['is_superadmin'=>true,'is_admin'=>true,'password'=>'MiClaveSegura2026'])->fresh();
        $this->actingAs($other)->withSession(['auth_version'=>1])->deleteJson('/api/users/'.$owner->id,['current_password'=>'MiClaveSegura2026','revision'=>$owner->account_revision])->assertForbidden();
    }
}
