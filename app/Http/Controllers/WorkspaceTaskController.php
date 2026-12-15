<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\WorkspaceAccess;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkspaceTaskController extends Controller
{
    public function index(Request $r)
    {
        $owner = WorkspaceAccess::owner($r);
        return response()->json($this->snapshot($owner, $r->user()->id));
    }

    public function snapshot(int $owner, int $actor): array
    {
        $query = DB::table('workspace_tasks')->where('owner_id', $owner);
        if ($actor !== $owner) $query->whereIn('business_id', WorkspaceAccess::businessIds($actor, $owner));
        $tasks = $query->orderBy('id')->get();
        $ids = $tasks->pluck('id');
        $names = User::withTrashed()->whereIn('id', $tasks->pluck('author_id'))->pluck('name', 'id');
        $comments = DB::table('workspace_task_comments as c')->join('users as u', 'u.id', '=', 'c.author_id')
            ->whereIn('c.task_id', $ids)->orderBy('c.id')->select('c.*', 'u.name')->get()->groupBy('task_id');
        $clientIds = $tasks->pluck('client_id', 'id');
        return ['tasks' => $tasks->map(fn ($t) => [
            'id' => $t->client_id, 'title' => $t->title, 'description' => $t->description ?? '',
            'business' => $t->business_id ? (string) $t->business_id : '', 'parent' => $t->parent_id ? $clientIds[$t->parent_id] : null,
            'status' => $t->status, 'priority' => $t->priority, 'tags' => $t->tag,
            'start' => $t->starts_on, 'end' => $t->ends_on, 'progress' => (int) $t->progress,
            'revision' => (int) $t->revision, 'createdBy' => (string) $t->author_id, 'author' => $names[$t->author_id] ?? 'Usuario',
            'canEdit' => $actor === $owner || $actor === (int) $t->author_id,
            'comments' => ($comments[$t->id] ?? collect())->map(fn ($c) => [
                'id' => $c->client_id, 'text' => $c->body, 'author' => $c->name, 'authorId' => (string) $c->author_id, 'at' => \Illuminate\Support\Carbon::parse($c->created_at, config('app.timezone'))->toIso8601String(),
            ])->all(),
        ])->all()];
    }

    private function fields(Request $r): array
    {
        $d = $r->validate([
            'title' => 'required|string|max:120', 'description' => 'nullable|string|max:1000',
            'business' => 'nullable|integer|min:1', 'parent' => 'nullable|string|max:80',
            'status' => 'required|in:Por hacer,En curso,En revisión,Terminada', 'priority' => 'required|in:Alta,Media,Baja',
            'tags' => 'required|string|max:40', 'start' => 'required|date_format:Y-m-d',
            'end' => 'required|date_format:Y-m-d|after_or_equal:start', 'progress' => 'required|integer|min:0|max:100',
        ]);
        return ['title' => $d['title'], 'description' => $d['description'] ?? '', 'business_id' => $d['business'] ?? null,
            'status' => $d['status'], 'priority' => $d['priority'], 'tag' => $d['tags'],
            'starts_on' => $d['start'], 'ends_on' => $d['end'], 'progress' => $d['status'] === 'Terminada' ? 100 : $d['progress']];
    }

    public function save(Request $r, ?string $task = null)
    {
        $owner = WorkspaceAccess::owner($r);
        $d = $this->fields($r);
        $v = $r->validate($task ? ['revision' => 'required|integer|min:1'] : ['id' => 'required|uuid']);
        $clientId = $task ?? $v['id'];
        DB::transaction(function () use ($r, $owner, $d, $v, $task, $clientId) {
            User::whereKey($owner)->lockForUpdate()->firstOrFail();
            abort_unless(WorkspaceAccess::canRead($r->user()->id, $owner), 403);
            $old = DB::table('workspace_tasks')->where('owner_id', $owner)->where('client_id', $clientId)->first();
            if ($task) {
                abort_unless($old, 404);
                abort_unless(WorkspaceAccess::canReadBusiness($r->user()->id,$owner,$old->business_id ? (int)$old->business_id : null),404);
                abort_unless($owner === $r->user()->id || (int) $old->author_id === $r->user()->id, 403, 'Solo el autor o el propietario puede editar esta tarea.');
                abort_unless((int) $old->revision === (int) $v['revision'], 409, 'La tarea cambió. Actualiza el tablero antes de reintentar.');
            } else abort_if($old, 409, 'Esta tarea ya se guardó. Actualiza el tablero.');
            abort_unless(WorkspaceAccess::canReadBusiness($r->user()->id,$owner,$d['business_id'] ? (int)$d['business_id'] : null),403,'Selecciona un negocio o trabajo al que tengas acceso.');
            if ($d['business_id']) abort_unless(DB::table('business_projects')->where('user_id', $owner)->where('client_id', $d['business_id'])->exists(), 422, 'Selecciona un negocio de este espacio.');
            $parent = $r->input('parent') ? DB::table('workspace_tasks')->where('owner_id', $owner)->where('client_id', $r->input('parent'))->first() : null;
            if ($r->input('parent')) {
                abort_unless($parent && !$parent->parent_id && $parent->client_id !== $clientId, 422, 'Solo se permite un nivel de subtareas.');
                abort_unless($parent->business_id == $d['business_id'], 422, 'Madre e hija deben pertenecer al mismo negocio.');
                abort_if($old && DB::table('workspace_tasks')->where('parent_id', $old->id)->exists(), 422, 'Una tarea con hijas no puede convertirse en subtarea.');
            }
            if ($old && $old->business_id != $d['business_id']) {
                abort_if(DB::table('workspace_tasks')->where('parent_id', $old->id)->exists(), 422, 'Conserva el negocio de una tarea que ya tiene subtareas.');
            }
            $write = $d + ['parent_id' => $parent?->id, 'updated_at' => now()];
            if ($old) DB::table('workspace_tasks')->where('id', $old->id)->update($write + ['revision' => $old->revision + 1]);
            else DB::table('workspace_tasks')->insert($write + ['owner_id' => $owner, 'author_id' => $r->user()->id, 'client_id' => $clientId, 'revision' => 1, 'created_at' => now()]);
        });
        Audit::write('workspace.task.saved', ['owner_id' => $owner, 'task_id' => $clientId]);
        return response()->json($this->snapshot($owner, $r->user()->id), $task ? 200 : 201);
    }

    public function comment(Request $r, string $task)
    {
        $owner = WorkspaceAccess::owner($r);
        $d = $r->validate(['id' => 'required|uuid', 'text' => 'required|string|max:2000']);
        DB::transaction(function () use ($r, $owner, $task, $d) {
            User::whereKey($owner)->lockForUpdate()->firstOrFail();
            abort_unless(WorkspaceAccess::canRead($r->user()->id, $owner), 403);
            $row = DB::table('workspace_tasks')->where('owner_id', $owner)->where('client_id', $task)->first();
            abort_unless($row, 404, 'Crea primero la tarea para comentar.');
            abort_unless(WorkspaceAccess::canReadBusiness($r->user()->id,$owner,$row->business_id ? (int)$row->business_id : null),404);
            $existing = DB::table('workspace_task_comments')->where('task_id', $row->id)->where('client_id', $d['id'])->first();
            if ($existing) abort_unless((int) $existing->author_id === $r->user()->id && $existing->body === $d['text'], 409);
            else DB::table('workspace_task_comments')->insert(['task_id' => $row->id, 'author_id' => $r->user()->id, 'client_id' => $d['id'], 'body' => $d['text'], 'created_at' => now(), 'updated_at' => now()]);
        });
        Audit::write('workspace.task.commented', ['owner_id' => $owner, 'task_id' => $task]);
        return response()->json($this->snapshot($owner, $r->user()->id), 201);
    }
}
