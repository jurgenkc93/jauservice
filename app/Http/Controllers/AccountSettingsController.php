<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountSettingsController extends Controller
{
    private function payload(User $user): array {
        return ['name'=>$user->name,'email'=>$user->email,'isAdmin'=>$user->isAdmin(),'role'=>$user->accessRole(),'revision'=>$user->account_revision,
            'timezone'=>$user->timezone??'UTC','locale'=>$user->locale??'es-MX','createdAt'=>$user->created_at?->toIso8601String()];
    }
    public function show(Request $request) {
        return response()->json(['user'=>$this->payload($request->user())]);
    }
    private function locked(Request $request,int $revision): User {
        $user=User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
        abort_unless(!$user->is_blocked && $user->auth_version===(int)($request->user()->auth_version??1),401,'Tu sesión terminó. Inicia sesión nuevamente.');
        abort_unless($user->account_revision===$revision,409,'La cuenta cambió en otra sesión. Actualiza la configuración antes de guardar.');
        return $user;
    }
    private function checkPassword(User $user,string $password): void {
        if(!Hash::check($password,$user->password))throw ValidationException::withMessages(['current_password'=>'La contraseña actual no es correcta.']);
    }
    private function sessionsQuery(int $user) {
        return DB::connection(config('session.connection'))->table(config('session.table','sessions'))->where('user_id',$user);
    }
    private function revoke(User $user,Request $request): void {
        $user->forceFill(['auth_version'=>$user->auth_version+1,'remember_token'=>Str::random(60)]);
        if(config('session.driver')==='database')$this->sessionsQuery($user->id)->where('id','!=',$request->session()->getId())->delete();
    }
    private function finish(Request $request,User $user,string $event,bool $rotate=false) {
        if($rotate){$request->session()->regenerate(true);$request->session()->regenerateToken();}
        $request->session()->put('auth_version',$user->auth_version);Auth::setUser($user);
        Audit::write($event,['actor_id'=>$user->id]);
        return response()->json(['user'=>$this->payload($user),'csrfToken'=>$request->session()->token()]);
    }
    public function profile(Request $request) {
        $request->merge(['name'=>is_string($request->input('name'))?trim($request->input('name')):$request->input('name'),
            'email'=>is_string($request->input('email'))?strtolower(trim($request->input('email'))):$request->input('email')]);
        $data=$request->validate(['name'=>'required|string|max:100','email'=>['required','email','max:254',Rule::unique('users','email')->ignore($request->user()->id)],
            'current_password'=>'required|string|max:128|current_password:web','revision'=>'required|integer|min:1']);
        $rotate=false;
        try{$user=DB::transaction(function()use($request,$data,&$rotate){
            $user=$this->locked($request,$data['revision']);$this->checkPassword($user,$data['current_password']);
            $rotate=$user->email!==$data['email'];
            $user->fill(['name'=>$data['name'],'email'=>$data['email']]);
            if($rotate){$user->email_verified_at=null;$this->revoke($user,$request);}
            $user->forceFill(['account_revision'=>$user->account_revision+1])->save();return $user;
        },3);}catch(\Illuminate\Database\UniqueConstraintViolationException){throw ValidationException::withMessages(['email'=>'El correo ya está registrado.']);}
        return $this->finish($request,$user,'account.profile.updated',$rotate);
    }
    public function preferences(Request $request) {
        $data=$request->validate(['locale'=>'required|in:es-MX,en-US','timezone'=>'required|timezone:all','revision'=>'required|integer|min:1']);
        $user=DB::transaction(function()use($request,$data){
            $user=$this->locked($request,$data['revision']);
            $user->forceFill(['locale'=>$data['locale'],'timezone'=>$data['timezone'],'account_revision'=>$user->account_revision+1])->save();return $user;
        },3);
        return $this->finish($request,$user,'account.preferences.updated');
    }
    public function sessions(Request $request) {
        $supported=config('session.driver')==='database';$sessions=[];
        if($supported)$sessions=$this->sessionsQuery($request->user()->id)
            ->where('last_activity','>=',now()->subMinutes((int)config('session.lifetime',120))->timestamp)
            ->orderByDesc('last_activity')->limit(50)->get(['id','ip_address','user_agent','last_activity'])
            ->map(fn($session)=>['current'=>hash_equals($request->session()->getId(),$session->id),
                'ip'=>$session->ip_address,'device'=>Str::limit($session->user_agent??'Dispositivo desconocido',200),
                'lastSeen'=>gmdate('c',$session->last_activity)])->all();
        return response()->json(['canListSessions'=>$supported,'sessions'=>$sessions]);
    }
    public function revokeSessions(Request $request) {
        $data=$request->validate(['current_password'=>'required|string|max:128|current_password:web','revision'=>'required|integer|min:1']);
        $user=DB::transaction(function()use($request,$data){
            $user=$this->locked($request,$data['revision']);$this->checkPassword($user,$data['current_password']);
            $this->revoke($user,$request);$user->forceFill(['account_revision'=>$user->account_revision+1])->save();return $user;
        },3);
        return $this->finish($request,$user,'account.sessions.revoked',true);
    }
}
