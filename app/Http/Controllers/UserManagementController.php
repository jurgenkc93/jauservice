<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CreateAccount;
use App\Support\AccountRules;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    private function payload(User $user): array
    {
        return ['id'=>$user->id,'name'=>$user->name,'email'=>$user->email,'isAdmin'=>$user->isAdmin(),'role'=>$user->accessRole(),
            'isBlocked'=>$user->is_blocked,'revision'=>$user->account_revision,'createdAt'=>$user->created_at?->toIso8601String()];
    }

    public function index(Request $request)
    {
        $data=$request->validate(['search'=>'nullable|string|max:100','page'=>'sometimes|integer|min:1']);
        $query=User::query()->orderBy('id');
        if($search=trim($data['search']??''))$query->where(function($query)use($search){
            $query->where('name','like','%'.$search.'%')->orWhere('email','like','%'.$search.'%');
        });
        $page=$query->paginate(20);
        return response()->json(['users'=>$page->getCollection()->map(fn($user)=>$this->payload($user)),
            'page'=>$page->currentPage(),'lastPage'=>$page->lastPage(),'total'=>$page->total()]);
    }

    private function validateAccount(Request $request,?int $id=null): array
    {
        $request->merge(['name'=>is_string($request->input('name'))?trim($request->input('name')):$request->input('name'),
            'email'=>is_string($request->input('email'))?strtolower(trim($request->input('email'))):$request->input('email')]);
        return $request->validate([
            'current_password'=>'required|string|max:128|current_password:web',
            'name'=>'required|string|max:100','email'=>['required','email','max:254',Rule::unique('users','email')->ignore($id)],
            'isAdmin'=>['required_without:role','boolean',Rule::prohibitedIf($request->has('role'))],'role'=>'required_without:isAdmin|in:user,trusted,admin',
            'password'=>[$id?'nullable':'required','string','max:128','confirmed',AccountRules::password()],
            'revision'=>$id?'required|integer|min:1':'prohibited',
        ]);
    }

    private function lockActor(Request $request): void
    {
        // Serialize role/status changes to preserve at least one active administrator.
        User::where(fn($query)=>$query->where('is_admin',true)->orWhere('is_superadmin',true))->orderBy('id')->lockForUpdate()->get();
        $actor=User::whereKey($request->user()->id)->lockForUpdate()->first();
        abort_unless($actor && $actor->isAdmin() && !$actor->is_blocked && $actor->auth_version===(int)($request->user()->auth_version??1),403);
    }

    public function store(Request $request,CreateAccount $accounts)
    {
        $data=$this->validateAccount($request);
        $user=$this->transaction(function()use($request,$accounts,$data){
            $this->lockActor($request);
            $user=$accounts->create($data['name'],$data['email'],$data['password']);
            $role=$data['role']??($data['isAdmin']?'admin':'user');
            $user->forceFill(['is_admin'=>$role==='admin','access_role'=>$role==='trusted'?'trusted':'user'])->save();
            return $user->fresh();
        });
        Audit::write('account.created',['target_user_id'=>$user->id]);
        return response()->json(['user'=>$this->payload($user)],201);
    }

    public function update(Request $request,int $user)
    {
        $target=User::findOrFail($user);
        abort_if($target->isSuperadmin(),403,'Las cuentas Superadmin se gestionan desde su propia configuración de cuenta.');
        $data=$this->validateAccount($request,$user);
        return $this->mutate($request,$user,'updated',function(User $target)use($request,$data){
            $role=$data['role']??($data['isAdmin']?'admin':'user');
            abort_if($target->id===$request->user()->id && $target->accessRole()!==$role,422,'No puedes quitarte tu propio rol de administrador.');
            $security=$target->accessRole()!==$role || $target->email!==$data['email'] || !empty($data['password']);
            $target->fill(['name'=>$data['name'],'email'=>$data['email']]);
            $target->forceFill(['is_admin'=>$role==='admin','access_role'=>$role==='trusted'?'trusted':'user']);
            if(!empty($data['password']))$target->password=$data['password'];
            if($security)$this->revoke($target);
        },$data['revision']);
    }

    public function status(Request $request,int $user)
    {
        $data=$request->validate(['current_password'=>'required|string|max:128|current_password:web','isBlocked'=>'required|boolean','revision'=>'required|integer|min:1']);
        return $this->mutate($request,$user,$data['isBlocked']?'blocked':'unblocked',function(User $target)use($request,$data){
            abort_if($target->id===$request->user()->id,422,'No puedes bloquear tu propia cuenta.');
            $target->forceFill(['is_blocked'=>(bool)$data['isBlocked']]);
            $this->revoke($target);
        },$data['revision']);
    }

    public function destroy(Request $request,int $user)
    {
        $data=$request->validate(['current_password'=>'required|string|max:128|current_password:web','revision'=>'required|integer|min:1']);
        return $this->mutate($request,$user,'deleted',function(User $target)use($request){
            abort_if($target->id===$request->user()->id,422,'No puedes eliminar tu propia cuenta.');
            $target->forceFill(['deleted_at'=>now()]);$this->revoke($target);
        },$data['revision']);
    }

    private function revoke(User $user): void
    {
        $user->forceFill(['auth_version'=>$user->auth_version+1,'remember_token'=>Str::random(60)]);
    }

    private function transaction(callable $operation): User
    {
        try{return DB::transaction($operation,3);}
        catch(\Illuminate\Database\UniqueConstraintViolationException){
            throw \Illuminate\Validation\ValidationException::withMessages(['email'=>'El correo ya está registrado.']);
        }
    }

    private function mutate(Request $request,int $id,string $event,callable $change,int $revision)
    {
        $user=$this->transaction(function()use($request,$id,$change,$revision){
            $this->lockActor($request);
            $target=User::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($target->isSuperadmin(),403,'No puedes modificar, bloquear ni eliminar una cuenta Superadmin desde Usuarios.');
            abort_unless($target->account_revision===$revision,409,'Otro administrador modificó la cuenta. Actualiza la lista antes de guardar.');
            $wasActiveAdmin=$target->isAdmin()&&!$target->is_blocked;
            $change($target);
            if($wasActiveAdmin && (!$target->isAdmin() || $target->is_blocked || $target->deleted_at))
                abort_if(User::where(fn($query)=>$query->where('is_admin',true)->orWhere('is_superadmin',true))->where('is_blocked',false)->count()<=1,422,'Debe quedar al menos un administrador activo.');
            $target->forceFill(['account_revision'=>$target->account_revision+1])->save();
            if($target->wasChanged('auth_version') && config('session.driver')==='database')DB::table('sessions')->where('user_id',$id)->when($id===$request->user()->id,fn($query)=>$query->where('id','!=',$request->session()->getId()))->delete();
            return $target;
        });
        if($id===$request->user()->id){$request->session()->regenerate();$request->session()->put('auth_version',$user->auth_version);}
        Audit::write('account.'.$event,['target_user_id'=>$id]);
        return response()->json(['user'=>$event==='deleted'?null:$this->payload($user)]);
    }
}
