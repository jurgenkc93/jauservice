<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\CreateAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class TrustedRoleTest extends TestCase {
    use RefreshDatabase;
    public function test_three_roles_have_separate_pages_and_apis_independent_of_family_membership(): void {
        foreach(['user','trusted','admin'] as $role){
            $user=app(CreateAccount::class)->create($role,$role.'@example.com','MiClaveSegura2026');
            $user->forceFill(['is_admin'=>$role==='admin','access_role'=>$role==='trusted'?'trusted':'user'])->save();
            $this->actingAs($user)->withSession(['auth_version'=>1]);
            $this->get('/familia')->assertOk()->assertSee('data-page="familia"',false);
            $tree=\Illuminate\Support\Facades\DB::table('family_trees')->where('owner_id',$user->id)->value('id');
            $this->getJson('/api/trees/'.$tree)->assertOk();
            $foreign=app(CreateAccount::class)->create('Otra cuenta','foreign-'.$role.'@example.com','MiClaveSegura2026');
            $foreignTree=\Illuminate\Support\Facades\DB::table('family_trees')->where('owner_id',$foreign->id)->value('id');
            $this->getJson('/api/trees/'.$foreignTree)->assertForbidden();
            foreach(['/negocios','/movimientos'] as $path)$this->get($path)->assertStatus($role==='user'?403:200);
            $this->getJson('/api/business-workspace')->assertStatus($role==='user'?403:200);
            $this->getJson('/api/users')->assertStatus($role==='admin'?200:403);
            $this->getJson('/api/account')->assertOk()->assertJsonPath('user.role',$role);
            if($role!=='user')$this->get('/inicio')->assertOk()->assertSee('data-page="familia"',false);
        }
    }
    public function test_admin_can_assign_trusted_role_and_public_registration_cannot(): void {
        $admin=User::factory()->create(['is_admin'=>true,'password'=>'MiClaveSegura2026'])->fresh();
        $this->actingAs($admin)->withSession(['auth_version'=>1]);
        $this->postJson('/api/users',['name'=>'Confianza','email'=>'trusted@example.com','password'=>'MiClaveSegura2026','password_confirmation'=>'MiClaveSegura2026','current_password'=>'MiClaveSegura2026','role'=>'trusted'])->assertCreated()->assertJsonPath('user.role','trusted')->assertJsonPath('user.isAdmin',false);
        $this->postJson('/api/register',['name'=>'Normal','email'=>'normal@example.com','password'=>'MiClaveSegura2026','password_confirmation'=>'MiClaveSegura2026','access_role'=>'trusted','role'=>'trusted'])->assertCreated();
        $this->assertSame('user',User::where('email','normal@example.com')->first()->accessRole());
    }
}
