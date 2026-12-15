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
        return response()->json(['ownerId' => $owner, 'members' => WorkspaceAccess::members($owner), 'spaces' => WorkspaceAccess::spaces($r->user())]);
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
        $data = $r->validate(['email' => 'required|email|max:254']);
        $user = User::where('email', strtolower(trim($data['email'])))->where('is_blocked', false)->first();
        abort_unless($user && $user->id !== $owner, 404, 'No se encontró otra cuenta activa con ese correo.');
        return response()->json(['user' => WorkspaceAccess::person($user)]);
    }

    public function store(Request $r)
    {
        $owner = WorkspaceAccess::own($r);
        $d = $r->validate(['userId' => 'required|integer|min:1', 'role' => 'prohibited']);
        DB::transaction(function () use ($r, $owner, $d) {
            User::whereKey($owner)->lockForUpdate()->firstOrFail();
            $user = User::whereKey($d['userId'])->where('is_blocked', false)->lockForUpdate()->firstOrFail();
            abort_if($user->id === $owner, 422, 'Ya eres el propietario de este espacio.');
            if (!DB::table('workspace_collaborators')->where('owner_id', $owner)->where('user_id', $user->id)->exists()) {
                DB::table('workspace_collaborators')->insert(['owner_id' => $owner, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
        Audit::write('workspace.collaborator.added', ['owner_id' => $owner, 'target_user_id' => $d['userId']]);
        return $this->index($r);
    }

    public function destroy(Request $r, int $user)
    {
        $owner = WorkspaceAccess::own($r);
        DB::transaction(function () use ($owner, $user) {
            User::whereKey($owner)->lockForUpdate()->firstOrFail();
            DB::table('workspace_collaborators')->where('owner_id', $owner)->where('user_id', $user)->delete();
        });
        Audit::write('workspace.collaborator.removed', ['owner_id' => $owner, 'target_user_id' => $user]);
        return $this->index($r);
    }
}
