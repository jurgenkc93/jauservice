<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\WorkspaceAccess;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkspaceCollaborationController extends Controller
{
    public function index(Request $r)
    {
        $owner = WorkspaceAccess::owner($r);
        $d=$r->validate(['business'=>'nullable|integer|min:1']);
        $ids=WorkspaceAccess::businessIds($r->user()->id,$owner);
        $business=isset($d['business'])?(int)$d['business']:($ids[0]??null);
        if($business!==null)WorkspaceAccess::project($r->user()->id,$owner,$business);
        return response()->json(['ownerId'=>$owner,'business'=>$business,
            'members'=>$business!==null?WorkspaceAccess::members($owner,$business):[],
            'allMembers'=>WorkspaceAccess::members($owner,null,$r->user()->id),'spaces'=>WorkspaceAccess::spaces($r->user())]);
    }

    public function select(Request $r)
    {
        $data = $r->validate(['ownerId' => 'required|integer|min:1']);
        abort_unless(WorkspaceAccess::canRead($r->user()->id, $data['ownerId']), 403);
        $r->session()->put('workspace_owner', (int) $data['ownerId']);
        $r->session()->forget('active_tree_id');
        return response()->json(['ok' => true]);
    }

    public function lookup(Request $r)
    {
        $owner = WorkspaceAccess::own($r);
        $data = $r->validate(['email' => 'required|email|max:254','business'=>'required|integer|min:1']);
        WorkspaceAccess::project($owner,$owner,(int)$data['business']);
        $user = User::where('email', strtolower(trim($data['email'])))->where('is_blocked', false)->first();
        abort_unless($user && $user->id !== $owner, 404, 'No se encontró otra cuenta activa con ese correo.');
        return response()->json(['user' => WorkspaceAccess::person($user)]);
    }

    public function store(Request $r)
    {
        $owner = WorkspaceAccess::own($r);
        $d = $r->validate(['userId' => 'required|integer|min:1', 'role' => 'prohibited','business'=>'required|integer|min:1']);
        DB::transaction(function () use ($r, $owner, $d) {
            User::whereKey($owner)->lockForUpdate()->firstOrFail();
            $project=WorkspaceAccess::project($owner,$owner,(int)$d['business']);
            $user = User::whereKey($d['userId'])->where('is_blocked', false)->lockForUpdate()->firstOrFail();
            abort_if($user->id === $owner, 422, 'Ya eres el propietario de este espacio.');
            if (!DB::table('business_collaborators')->where('project_id', $project->id)->where('user_id', $user->id)->exists()) {
                DB::table('business_collaborators')->insert(['project_id' => $project->id, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
        Audit::write('business.collaborator.added', ['owner_id'=>$owner,'business_id'=>$d['business'],'target_user_id'=>$d['userId']]);
        return $this->index($r);
    }

    public function destroy(Request $r, int $user)
    {
        $owner = WorkspaceAccess::own($r);
        $d=$r->validate(['business'=>'required|integer|min:1']);
        DB::transaction(function () use ($owner, $user, $d) {
            User::whereKey($owner)->lockForUpdate()->firstOrFail();
            $project=WorkspaceAccess::project($owner,$owner,(int)$d['business']);
            DB::table('business_collaborators')->where('project_id',$project->id)->where('user_id',$user)->delete();
        });
        Audit::write('business.collaborator.removed', ['owner_id'=>$owner,'business_id'=>$d['business'],'target_user_id'=>$user]);
        return $this->index($r);
    }
}
