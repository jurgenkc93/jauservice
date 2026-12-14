<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\CreateAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class AccountSettingsTest extends TestCase {
    use RefreshDatabase;
    private function account(): User {
        $user=app(CreateAccount::class)->create('Mi cuenta','profile@example.com','MiClaveSegura2026');
        $this->actingAs($user)->withSession(['auth_version'=>1]);return $user;
    }
    public function test_profile_is_private_validated_and_does_not_grant_roles_or_modify_other_accounts(): void {
        $this->getJson('/api/account')->assertUnauthorized();$user=$this->account();$other=User::factory()->create();
        $this->putJson('/api/account/profile',['name'=>'Editado','email'=>'EDITED@example.com','current_password'=>'WrongPassword2026','revision'=>1])->assertUnprocessable();
        $data=['name'=>'Editado','email'=>'EDITED@example.com','current_password'=>'MiClaveSegura2026','revision'=>1,'is_admin'=>true,'access_role'=>'trusted','user_id'=>$other->id];
        $this->putJson('/api/account/profile',$data)->assertOk()->assertJsonPath('user.email','edited@example.com')->assertJsonPath('user.role','user');
        $this->assertSame(2,$user->fresh()->auth_version);$this->assertNull($user->fresh()->email_verified_at);$this->assertSame($other->email,$other->fresh()->email);
        $this->getJson('/api/account')->assertOk()->assertJsonPath('user.name','Editado');
        $this->putJson('/api/account/profile',$data)->assertConflict();
        $data['revision']=2;$data['email']=$other->email;$this->putJson('/api/account/profile',$data)->assertUnprocessable();
        $this->assertDatabaseHas('family_trees',['owner_id'=>$user->id]);
    }
    public function test_preferences_persist_with_valid_values_and_do_not_change_server_timezone_or_role(): void {
        $user=$this->account();$zone=date_default_timezone_get();
        $this->putJson('/api/account/preferences',['locale'=>'en-US','timezone'=>'America/Tijuana','revision'=>1,'is_admin'=>true])->assertOk()->assertJsonPath('user.locale','en-US')->assertJsonPath('user.timezone','America/Tijuana');
        $this->assertSame($zone,date_default_timezone_get());$this->assertFalse($user->fresh()->isAdmin());
        $this->get('/familia')->assertOk();
        $this->getJson('/api/account')->assertJsonPath('user.timezone','America/Tijuana');
        $this->putJson('/api/account/preferences',['locale'=>'unsupported','timezone'=>'Invalid/Zone','revision'=>2])->assertUnprocessable();
        $this->putJson('/api/account/preferences',['locale'=>'es-MX','timezone'=>'UTC','revision'=>1])->assertConflict();
    }
    public function test_revoke_other_sessions_preserves_current_account_and_rejects_old_version(): void {
        $user=$this->account();$token=csrf_token();
        $this->postJson('/api/account/sessions/revoke',['current_password'=>'WrongPassword2026','revision'=>1])->assertUnprocessable();
        $this->postJson('/api/account/sessions/revoke',['current_password'=>'MiClaveSegura2026','revision'=>1])->assertOk();
        $this->assertNotSame($token,csrf_token());$this->getJson('/api/account')->assertOk();
        Auth::forgetGuards();$this->actingAs($user->fresh())->withSession(['auth_version'=>1])->getJson('/api/account')->assertUnauthorized();
    }
    public function test_sessions_are_scoped_and_never_return_session_ids_payloads_or_other_users(): void {
        $user=$this->account();$other=User::factory()->create();config(['session.driver'=>'database']);
        foreach([[$user->id,'owned-session',time()],[$other->id,'foreign-session',time()],[$user->id,'expired-session',1]] as [$id,$session,$last])
            DB::table('sessions')->insert(['id'=>$session,'user_id'=>$id,'payload'=>'private-session-payload','user_agent'=>'Test browser','ip_address'=>'127.0.0.1','last_activity'=>$last]);
        $response=$this->getJson('/api/account/sessions')->assertOk()->assertJsonPath('canListSessions',true);
        $this->assertStringNotContainsString('foreign-session',$response->getContent());
        $this->assertStringNotContainsString('owned-session',$response->getContent());
        $this->assertStringNotContainsString('private-session-payload',$response->getContent());
        $this->assertNotEmpty($response->json('sessions'));
    }
    public function test_financial_calendar_uses_account_timezone_without_changing_stored_timestamp_timezone(): void {
        $user=$this->account();$user->forceFill(['access_role'=>'trusted','timezone'=>'Pacific/Kiritimati'])->save();$this->actingAs($user);
        $this->travelTo(\Carbon\Carbon::parse('2026-12-14T23:30:00Z'));
        $state=['businesses'=>[['id'=>1,'name'=>'Proyecto','type'=>'Negocio','description'=>'','icon'=>'N']],'products'=>[],'sales'=>[],'closings'=>[],
            'movements'=>[['id'=>'one','business'=>1,'date'=>'2026-12-15','type'=>'income','amount'=>10,'concept'=>'Local today','category'=>'Ventas','method'=>'Efectivo','notes'=>'']]];
        $this->putJson('/api/business-workspace',['state'=>$state,'revision'=>0,'operationId'=>(string)\Illuminate\Support\Str::uuid()])->assertOk();
        $this->assertSame('UTC',config('app.timezone'));$this->travelBack();
    }
}
