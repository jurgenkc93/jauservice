<?php

namespace App\Http\Controllers;

use App\Mail\FamilyInvitation;
use App\Models\User;
use App\Support\FamilyAccess;
use App\Support\FamilyPeople;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class FamilyCollaborationController extends Controller
{
    public function register(Request $r)
    {
        $r->merge(['email'=>is_string($r->input('email'))?strtolower(trim($r->input('email'))):$r->input('email')]);
        $r->merge(['name'=>is_string($r->input('name'))?trim($r->input('name')):$r->input('name')]);
        $d=$r->validate(['name'=>'required|string|max:100','email'=>'required|email|max:254|unique:users,email','password'=>['required','string','max:128','confirmed',\App\Support\AccountRules::password()]]);
        $user=app(\App\Services\CreateAccount::class)->create($d['name'],$d['email'],$d['password']);
        Auth::login($user);$r->session()->regenerate();$r->session()->put('auth_version',$user->fresh()->auth_version);return response()->json(['ok'=>true],201);
    }
    public function login(Request $r)
    {
        $r->merge(['email'=>is_string($r->input('email'))?strtolower(trim($r->input('email'))):$r->input('email')]);
        $d=$r->validate(['email'=>'required|email|max:254','password'=>'required|string|max:128']);
        abort_unless(Auth::attempt(['email'=>$d['email'],'password'=>$d['password'],'is_blocked'=>false]),422,'Correo o contraseña incorrectos.');
        $r->session()->regenerate();$r->session()->put('auth_version',$r->user()->auth_version);return response()->json(['ok'=>true,'redirect'=>$r->user()->canManageFinance()?'/inicio':'/familia']);
    }
    public function logout(Request $r)
    {Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return response()->json(['ok'=>true]);}
    private function tree(Request $r,int $id)
    {
        return FamilyAccess::tree($r, $id);
    }
    public function show(Request $r,int $id)
    {$t=$this->tree($r,$id);return response()->json(['people'=>json_decode($t->people,true),'revision'=>$t->revision]);}
    public function select(Request $r,int $id)
    {$this->tree($r,$id);$r->session()->put('active_tree_id',$id);return response()->json(['ok'=>true]);}
    public function update(Request $r,int $id)
    {
        $this->tree($r,$id);
        $d=$r->validate(['revision'=>'required|integer|min:1','people'=>'required|array|min:1|max:3000']);
        $d['people']=FamilyPeople::validate($d['people']);
        $auditBefore=$auditAfter=[];
        $revision=DB::transaction(function () use ($d,$id,&$auditBefore,&$auditAfter) {
            $current=DB::table('family_trees')->where('id',$id)->lockForUpdate()->first();
            abort_unless((int)$current->revision===(int)$d['revision'],409,'Otro colaborador modificó el árbol. Actualiza antes de guardar.');
            $old=collect(json_decode($current->people,true))->keyBy('id');
            $auditBefore=$old->values()->all();
            $people=$d['people'];
            foreach($old as $person){abort_if(!empty($person['userId'])&&!collect($people)->contains('id',$person['id']),422,'No se puede eliminar el perfil de un usuario vinculado.');}
            // User/profile bindings are assigned only by invitation acceptance, never by client edits.
            foreach($people as &$person){unset($person['userId']);if(isset($old[$person['id']]['userId']))$person['userId']=$old[$person['id']]['userId'];}unset($person);
            $auditAfter=$people;
            DB::table('family_trees')->where('id',$id)->update(['people'=>json_encode($people),'revision'=>$current->revision+1,'updated_at'=>now()]);return $current->revision+1;
        });
        Audit::changes('family.people',$auditBefore,$auditAfter,['tree_id'=>$id,'revision'=>$revision]);
        return response()->json(['revision'=>$revision]);
    }
    public function import(Request $r, int $id)
    {
        $this->tree($r, $id);
        $d = $r->validate(['source'=>'required|string|regex:/^[a-zA-Z0-9_-]{16,64}$/', 'people'=>'required|array|min:1|max:3000', 'reuseExisting'=>'sometimes|boolean']);
        $incoming = FamilyPeople::validate($d['people']);
        $result = DB::transaction(function () use ($r, $id, $d, $incoming) {
            $tree = FamilyAccess::tree($r, $id, true);
            $people = json_decode($tree->people, true);
            $mapping = DB::table('family_imports')->where('tree_id', $id)->where('user_id', $r->user()->id)
                ->where('source', $d['source'])->pluck('person_id', 'source_person_id')->map(fn ($v) => (int)$v)->all();
            $next = max(array_column($people, 'id')) + 1;
            $existing = collect($people)->keyBy('id');
            $new = [];
            foreach ($incoming as $person) {
                if (isset($mapping[$person['id']])) continue;
                $reuse = !empty($d['reuseExisting']) && isset($existing[$person['id']]) && $existing[$person['id']]['name'] === $person['name'];
                $mapping[$person['id']] = $reuse ? $person['id'] : $next++;
                if (!$reuse) $new[] = $person;
                DB::table('family_imports')->insert(['tree_id'=>$id, 'user_id'=>$r->user()->id, 'source'=>$d['source'],
                    'source_person_id'=>$person['id'], 'person_id'=>$mapping[$person['id']], 'created_at'=>now(), 'updated_at'=>now()]);
            }
            foreach ($new as $person) {
                $sourceId = $person['id'];
                unset($person['userId']);
                $person['id'] = $mapping[$sourceId];
                $person['mother'] = $mapping[$person['mother']] ?? 0;
                $person['father'] = $mapping[$person['father']] ?? 0;
                $person['spouses'] = array_map(fn ($v) => $mapping[$v], $person['spouses']);
                foreach (['legacyParent', 'referencePerson', 'referenceId', 'spouse'] as $key) {
                    if (isset($person[$key])) $person[$key] = $mapping[$person[$key]] ?? 0;
                }
                if (isset($person['partnerLabels'])) {
                    $labels = [];
                    foreach ($person['partnerLabels'] as $partner => $label) {
                        if (isset($mapping[$partner])) $labels[$mapping[$partner]] = $label;
                    }
                    $person['partnerLabels'] = $labels;
                }
                if (($person['relation'] ?? '') === 'Yo') $person['relation'] = 'Familiar';
                $people[] = $person;
            }
            FamilyPeople::validate($people);
            $revision = (int)$tree->revision + (count($new) ? 1 : 0);
            if ($new) DB::table('family_trees')->where('id', $id)->update(['people'=>json_encode($people), 'revision'=>$revision, 'updated_at'=>now()]);
            return ['people'=>$people, 'revision'=>$revision, 'mapping'=>(object)$mapping,
                'imported'=>count($new), 'skipped'=>count($incoming)-count($new)];
        });
        return response()->json($result);
    }
    public function invite(Request $r,int $id)
    {
        $tree=$this->tree($r,$id);$d=$r->validate(['email'=>'required|email|max:254','personId'=>'nullable|integer']);
        $email=strtolower($d['email']);
        if(!empty($d['personId'])){
            $p=collect(json_decode($tree->people,true))->firstWhere('id',$d['personId']);
            abort_unless($p,422,'No se encontró el familiar.');abort_if(!empty($p['deceased'])||!empty($p['death']),422,'Un perfil histórico no puede recibir una cuenta de colaboración.');
            abort_if(!empty($p['userId']),422,'Este familiar ya está vinculado a un usuario.');
        }
        $token=Str::random(64);$url=url('/invitaciones/'.$token);
        DB::table('family_invitations')->insert(['tree_id'=>$id,'created_by'=>$r->user()->id,'email'=>$email,'person_id'=>$d['personId']??null,'token_hash'=>hash('sha256',$token),'expires_at'=>now()->addDays(7),'created_at'=>now(),'updated_at'=>now()]);
        $sent = false;
        if (! in_array(config('mail.default'), ['log', 'array'], true)) {
            try {
                Mail::to($email)->send(new FamilyInvitation($tree->name, $email, $url));
                $sent = true;
            } catch (\Throwable $e) {
                Audit::write('family.invitation.delivery_failed', [
                    'tree_id' => $id,
                    'exception_type' => $e::class,
                ], 'warning');
            }
        }

        return response()->json([
            'url' => $url,
            'emailSent' => $sent,
            'message' => $sent ? 'Invitación enviada.' : 'Invitación creada. Copia el enlace y compártelo con esta persona. El envío de correo no está configurado o no estuvo disponible.',
        ], 201);
    }
    public function accept(Request $r,string $token)
    {
        DB::transaction(function () use ($r,$token){
            $i=DB::table('family_invitations')->where('token_hash',hash('sha256',$token))->lockForUpdate()->first();
            abort_unless($i&&!$i->accepted_at&&now()->lt($i->expires_at),410,'La invitación venció o ya se utilizó.');
            abort_unless(strtolower($r->user()->email)===$i->email,403,'Inicia sesión con el correo al que se envió la invitación.');
            $tree=DB::table('family_trees')->where('id',$i->tree_id)->lockForUpdate()->first();$people=json_decode($tree->people,true);
            $bound=false;
            foreach($people as &$p){if(!empty($i->person_id)&&$p['id']===$i->person_id){
                abort_if(!empty($p['userId'])&&$p['userId']!==$r->user()->id,409,'El perfil ya fue vinculado a otra cuenta.');
                $p['userId']=$r->user()->id;$p['email']=$r->user()->email;$bound=true;
            }}unset($p);
            if(!$bound&&!collect($people)->contains('userId',$r->user()->id)){
                $people[]=['id'=>max(array_column($people,'id'))+1,'name'=>$r->user()->name,'userId'=>$r->user()->id,'email'=>$r->user()->email,'relation'=>'Familiar','birth'=>'','death'=>'','sex'=>'','mother'=>0,'father'=>0,'spouses'=>[]];
            }
            DB::table('family_members')->insertOrIgnore(['tree_id'=>$i->tree_id,'user_id'=>$r->user()->id,'role'=>'collaborator','created_at'=>now(),'updated_at'=>now()]);
            DB::table('family_trees')->where('id',$tree->id)->update(['people'=>json_encode($people),'revision'=>$tree->revision+1,'updated_at'=>now()]);
            DB::table('family_invitations')->where('id',$i->id)->update(['accepted_at'=>now()]);$r->session()->put('active_tree_id',$i->tree_id);
        });return response()->json(['ok'=>true]);
    }
}
