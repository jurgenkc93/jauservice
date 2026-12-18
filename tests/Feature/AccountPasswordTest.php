<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CreateAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountPasswordTest extends TestCase
{
    use RefreshDatabase;
    private const OLD='MiClaveSegura2026';
    private const NEW='NuevaClaveSegura2027';
    private function login(User $user): void {
        $this->postJson('/api/login',['email'=>$user->email,'password'=>self::OLD])->assertOk();
    }
    private function data(array $extra=[]): array {
        return array_replace(['current_password'=>self::OLD,'password'=>self::NEW,'password_confirmation'=>self::NEW],$extra);
    }
    public function test_both_roles_can_change_own_password_preserving_current_session_and_revoking_others(): void {
        foreach([false,true] as $admin){
            $user=app(CreateAccount::class)->create('Cuenta','account-'.(int)$admin.'@example.com',self::OLD);
            $user->forceFill(['is_admin'=>$admin])->save();
            $other=User::factory()->create();$otherHash=$other->password;
            $this->login($user);$oldSession=session()->getId();$oldToken=csrf_token();
            $this->get('/login')->assertOk()->assertSee('family-collaboration.js');
            $this->putJson('/api/account/password',$this->data(['user_id'=>$other->id,'is_admin'=>true]))->assertOk()->assertJsonStructure(['message','csrfToken']);
            $this->assertNotSame($oldSession,session()->getId());$this->assertNotSame($oldToken,csrf_token());
            $this->assertTrue(Hash::check(self::NEW,$user->fresh()->password));
            $this->assertSame($admin,$user->fresh()->isAdmin());$this->assertSame($otherHash,$other->fresh()->password);
            Auth::forgetGuards();$this->get($admin?'/inicio':'/familia')->assertOk();
            $this->postJson('/api/logout')->assertOk();Auth::forgetGuards();$this->flushSession();
            $this->postJson('/api/login',['email'=>$user->email,'password'=>self::OLD])->assertUnprocessable();
            $this->postJson('/api/login',['email'=>$user->email,'password'=>self::NEW])->assertOk();
            Auth::forgetGuards();$this->actingAs($user->fresh())->withSession(['auth_version'=>1])->getJson('/api/trees/1')->assertUnauthorized();
            Auth::forgetGuards();$this->flushSession();
        }
    }
    public function test_validation_and_rate_limit_do_not_change_password_on_failure(): void {
        $user=User::factory()->create(['password'=>self::OLD]);$this->login($user);
        foreach([
            ['current_password'=>'WrongPassword2026'],['password'=>'weak','password_confirmation'=>'weak'],
            ['password_confirmation'=>'DifferentPassword2027'],['password'=>self::OLD,'password_confirmation'=>self::OLD],
        ] as $invalid)$this->putJson('/api/account/password',$this->data($invalid))->assertUnprocessable();
        $this->assertTrue(Hash::check(self::OLD,$user->fresh()->password));
        $this->putJson('/api/account/password',$this->data())->assertOk();
        $this->putJson('/api/account/password',$this->data(['current_password'=>self::NEW]))->assertStatus(429);
    }
    public function test_guests_blocked_accounts_and_missing_csrf_cannot_change_password(): void {
        $this->putJson('/api/account/password',$this->data())->assertUnauthorized();
        $this->get('/login')->assertDontSee('account-password-form');
        $user=User::factory()->create(['password'=>self::OLD,'is_blocked'=>true]);
        $this->actingAs($user)->withSession(['auth_version'=>1])->putJson('/api/account/password',$this->data())->assertUnauthorized();
        $user->forceFill(['is_blocked'=>false])->save();$this->actingAs($user)->withSession(['auth_version'=>1]);
        $this->app['env']='local';
        try{$this->putJson('/api/account/password',$this->data())->assertStatus(419);}finally{$this->app['env']='testing';}
        $this->assertTrue(Hash::check(self::OLD,$user->fresh()->password));
    }
}
