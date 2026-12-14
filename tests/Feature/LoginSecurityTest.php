<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;
    public function test_blocked_deleted_unknown_and_wrong_password_have_same_generic_error(): void {
        $password='MiClaveSegura2026';
        $blocked=User::factory()->create(['is_blocked'=>true,'password'=>$password]);
        $deleted=User::factory()->create(['password'=>$password]);$deleted->delete();
        $normal=User::factory()->create(['password'=>$password]);
        foreach([[$blocked->email,$password],[$deleted->email,$password],['missing@example.com',$password],[$normal->email,'WrongPassword2026']] as [$email,$pass]){
            $this->postJson('/api/login',['email'=>$email,'password'=>$pass])->assertUnprocessable()->assertJsonPath('message','Correo o contraseña incorrectos.');
            $this->assertGuest();
        }
        $this->postJson('/api/login',['email'=>'  '.strtoupper($normal->email).'  ','password'=>$password])->assertOk();
        $this->assertAuthenticatedAs($normal);
        $this->assertSame(1,session('auth_version'));
    }
    public function test_login_rate_limits_account_and_ip_and_supplies_retry_after(): void {
        for($i=0;$i<5;$i++)$this->postJson('/api/login',['email'=>'limited@example.com','password'=>'WrongPassword2026'])->assertUnprocessable();
        $this->postJson('/api/login',['email'=>'LIMITED@example.com','password'=>'WrongPassword2026'])->assertStatus(429)->assertHeader('Retry-After');
        for($i=0;$i<15;$i++)$this->postJson('/api/login',['email'=>'other'.$i.'@example.com','password'=>'WrongPassword2026'])->assertUnprocessable();
        $this->postJson('/api/login',['email'=>'another@example.com','password'=>'WrongPassword2026'])->assertStatus(429);
    }
    public function test_old_sessions_remain_revoked_after_unblocking_and_new_login_succeeds(): void {
        $user=User::factory()->create(['password'=>'MiClaveSegura2026','auth_version'=>3]);
        $this->actingAs($user)->withSession(['auth_version'=>1])->getJson('/api/trees/1')->assertUnauthorized();
        Auth::forgetGuards();$this->flushSession();
        $this->postJson('/api/login',['email'=>$user->email,'password'=>'MiClaveSegura2026'])->assertOk();
        $this->assertSame(3,session('auth_version'));
    }
    public function test_malformed_input_is_rejected_without_server_errors(): void {
        $this->postJson('/api/login',['email'=>['invalid'],'password'=>'WrongPassword2026'])->assertUnprocessable();
        $this->postJson('/api/register',['name'=>['invalid'],'email'=>['invalid'],'password'=>'MiClaveSegura2026','password_confirmation'=>'MiClaveSegura2026'])->assertUnprocessable();
    }
    public function test_client_telemetry_does_not_consume_the_registration_rate_limit(): void {
        for($i=0;$i<12;$i++)$this->postJson('/api/telemetry',['events'=>[['event'=>'ui.navigation','page'=>'login']]])->assertNoContent();
        $this->postJson('/api/register',['name'=>'Registro','email'=>'independent@example.com','password'=>'MiClaveSegura2026','password_confirmation'=>'MiClaveSegura2026'])->assertCreated();
    }
}
