<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AccountRules;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountPasswordController extends Controller
{
    public function update(Request $request)
    {
        $data=$request->validate([
            'current_password'=>'required|string|max:128|current_password:web',
            'password'=>['required','string','max:128','confirmed','different:current_password',AccountRules::password()],
        ]);
        $user=DB::transaction(function()use($request,$data){
            $user=User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless(!$user->is_blocked && $user->auth_version===(int)($request->user()->auth_version??1),401,'Tu sesión terminó. Inicia sesión nuevamente.');
            // Recheck under the lock in case another session changed the password during validation.
            if(!Hash::check($data['current_password'],$user->password))throw \Illuminate\Validation\ValidationException::withMessages(['current_password'=>'La contraseña actual no es correcta.']);
            $user->forceFill(['password'=>$data['password'],'auth_version'=>$user->auth_version+1,
                'account_revision'=>$user->account_revision+1,'remember_token'=>Str::random(60)])->save();
            if(config('session.driver')==='database')DB::table('sessions')->where('user_id',$user->id)->where('id','!=',$request->session()->getId())->delete();
            return $user;
        },3);
        $request->session()->regenerate(true);
        $request->session()->put('auth_version',$user->auth_version);
        $request->session()->regenerateToken();
        Auth::setUser($user);
        Audit::write('account.password.changed',['actor_id'=>$user->id]);
        return response()->json(['message'=>'Contraseña actualizada. Se cerraron las demás sesiones.','csrfToken'=>$request->session()->token()]);
    }
}
