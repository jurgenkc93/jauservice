<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TaskWorkflow;
use App\Support\SafeHtml;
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
        // Read the columns, tasks and parent links from the same version of the board.
        return DB::transaction(fn () => $this->board($owner, $actor));
    }

    private function board(int $owner, int $actor): array
    {
        $query = DB::table('workspace_tasks')->where('owner_id', $owner);
        if ($actor !== $owner) $query->whereIn('business_id', WorkspaceAccess::businessIds($actor, $owner));
        $tasks = $query->orderBy('id')->get();
        $ids = $tasks->pluck('id');
        $names = User::withTrashed()->whereIn('id', $tasks->pluck('author_id'))->pluck('name', 'id');
        $comments = DB::table('workspace_task_comments as c')->join('users as u', 'u.id', '=', 'c.author_id')
            ->whereIn('c.task_id', $ids)->orderBy('c.id')->select('c.*', 'u.name')->get()->groupBy('task_id');
        $clientIds = $tasks->pluck('client_id', 'id');
        $extraParents = DB::table('workspace_task_extra_parents')
            ->whereIn('task_id', $ids)->orderBy('id')->get()->groupBy('task_id');
        return TaskWorkflow::forOwner($owner) + ['tasks' => $tasks->map(fn ($t) => [
            'id' => $t->client_id, 'title' => $t->title, 'description' => $t->description ?? '',
            'descriptionHtml' => $t->description_html,
            'business' => $t->business_id ? (string) $t->business_id : '', 'parent' => $t->parent_id ? $clientIds[$t->parent_id] : null,
            'parents' => $t->parent_id ? [
                $clientIds[$t->parent_id],
                ...($extraParents[$t->id] ?? collect())->map(fn ($link) => $clientIds[$link->parent_id])->all(),
            ] : [],
            'status' => $t->status, 'priority' => $t->priority,
            'tags' => [$t->tag, ...json_decode($t->extra_tags ?? '[]', true, flags: JSON_THROW_ON_ERROR)],
            'start' => $t->starts_on, 'end' => $t->ends_on, 'progress' => (int) $t->progress,
            'revision' => (int) $t->revision, 'createdBy' => (string) $t->author_id, 'author' => $names[$t->author_id] ?? 'Usuario',
            'canEdit' => $actor === $owner || $actor === (int) $t->author_id,
            'comments' => ($comments[$t->id] ?? collect())->map(fn ($c) => [
                'id' => $c->client_id, 'text' => $c->body, 'author' => $c->name, 'authorId' => (string) $c->author_id, 'at' => \Illuminate\Support\Carbon::parse($c->created_at, config('app.timezone'))->toIso8601String(),
            ])->all(),
        ])->all()];
    }

    public function status(Request $r, ?int $status = null)
    {
        $owner = WorkspaceAccess::own($r);
        $delete = $r->isMethod('delete');
        $rules = $delete ? ['replacement' => 'nullable|integer|min:1'] : [
            'name' => ['required', 'string', 'max:30', 'not_regex:/[\x00-\x1f]/'],
            'kind' => 'required|in:pending,active,done',
            'position' => 'sometimes|integer|min:1',
        ];
        $data = $r->validate($rules + ['revision' => 'required|integer|min:0'], [
            'name.required' => 'Escribe el nombre del estado.',
            'name.max' => 'El nombre del estado admite hasta 30 caracteres.',
            'name.not_regex' => 'El nombre del estado debe ocupar una sola línea.',
        ]);
        TaskWorkflow::change($owner, $status, $data, $delete);
        Audit::write('workspace.task.status.changed', ['action' => $r->method(), 'revision' => $data['revision'] + 1]);

        return response()->json($this->snapshot($owner, $owner), $status === null ? 201 : 200);
    }

    public function previewDescription(Request $r)
    {
        WorkspaceAccess::owner($r);
        return response()->json(['html' => $this->description($r)['description_html'] ?? '']);
    }

    private function description(Request $r): array
    {
        // Plain descriptions from older clients remain literal, even when they contain tags.
        if (!$r->has('descriptionHtml')) {
            $data = $r->validate(['description' => 'nullable|string|max:1000']);
            return ['description' => $data['description'] ?? '', 'description_html' => null];
        }
        $data = $r->validate(['descriptionHtml' => 'nullable|string|max:20000'], [
            'descriptionHtml.max' => 'La descripción admite hasta 20 000 caracteres de código HTML.',
        ]);
        $html = SafeHtml::clean($data['descriptionHtml'] ?? '');
        abort_if(mb_strlen($html) > 20000 || strlen($html) > 65535, 422, 'Reduce el tamaño del código HTML de la descripción.');

        // Keep searchable text independent of link URLs, attributes and formatting.
        $blocks = preg_replace('~<(?:br|hr|/(?:p|div|h[1-6]|li|blockquote|pre))>~', "\n", $html);
        $text = trim(html_entity_decode(strip_tags($blocks), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        abort_if(mb_strlen($text) > 1000, 422, 'La descripción admite hasta 1 000 caracteres de texto.');

        return ['description' => $text, 'description_html' => $html !== '' ? $html : null];
    }

    private function fields(Request $r): array
    {
        // Accept the previous single-tag request format as a one-item selection.
        if (is_string($r->input('tags'))) {
            $r->merge(['tags' => [$r->input('tags')]]);
        }
        $d = $r->validate([
            'title' => 'required|string|max:120',
            'business' => 'nullable|integer|min:1', 'parent' => 'nullable|string|max:80',
            'parents' => 'sometimes|array|list', 'parents.*' => 'required|string|max:80|distinct:strict',
            'status' => 'required|string|max:30', 'priority' => 'required|in:Alta,Media,Baja',
            'tags' => 'required|array|list|min:1|max:20', 'tags.*' => 'required|string|max:40',
            'start' => 'required|date_format:Y-m-d',
            'end' => 'required|date_format:Y-m-d|after_or_equal:start', 'progress' => 'required|integer|min:0|max:100',
        ]);
        $keys = array_map(TaskWorkflow::searchKey(...), $d['tags']);
        abort_if(in_array('', $keys, true) || count(array_unique($keys)) !== count($keys), 422, 'Usa etiquetas distintas y con texto.');
        return $this->description($r) + ['title' => $d['title'], 'business_id' => $d['business'] ?? null,
            'status' => $d['status'], 'priority' => $d['priority'], 'tag' => $d['tags'][0],
            'extra_tags' => count($d['tags']) > 1 ? json_encode(array_slice($d['tags'], 1), JSON_THROW_ON_ERROR) : null,
            'starts_on' => $d['start'], 'ends_on' => $d['end'], 'progress' => $d['progress']];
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
                if (!$r->has('descriptionHtml') && $old->description === $d['description']) {
                    $d['description_html'] = $old->description_html;
                }
            } else abort_if($old, 409, 'Esta tarea ya se guardó. Actualiza el tablero.');
            $statuses = collect(TaskWorkflow::forOwner($owner)['statuses']);
            $status = $statuses->firstWhere('name', '===', $d['status']);
            abort_unless($status, 422, 'El estado no está disponible. Actualiza el tablero y selecciona otro.');
            if ($status['kind'] === 'done') {
                $d['progress'] = 100;
            } elseif ($old && (int) $d['progress'] === 100 && $statuses->firstWhere('name', '===', $old->status)['kind'] === 'done') {
                $d['progress'] = 0;
            }
            abort_unless(WorkspaceAccess::canReadBusiness($r->user()->id,$owner,$d['business_id'] ? (int)$d['business_id'] : null),403,'Selecciona un negocio o trabajo al que tengas acceso.');
            if ($d['business_id']) abort_unless(DB::table('business_projects')->where('user_id', $owner)->where('client_id', $d['business_id'])->exists(), 422, 'Selecciona un negocio de este espacio.');
            $parents = $r->input('parents', $r->filled('parent') ? [$r->input('parent')] : []);
            if ($old && ($parents || $old->business_id != $d['business_id'])) {
                $hasChildren = DB::table('workspace_tasks')->where('parent_id', $old->id)->exists()
                    || DB::table('workspace_task_extra_parents')->where('parent_id', $old->id)->exists();
                abort_if($hasChildren, 422, 'Una tarea con hijas no puede cambiar de proyecto ni convertirse en subtarea.');
            }
            $ids = DB::table('workspace_tasks')->where('owner_id', $owner)
                ->where('business_id', $d['business_id'])->whereNull('parent_id')->where('client_id', '!=', $clientId)
                ->whereIn('client_id', $parents)->pluck('id', 'client_id');
            abort_if(array_diff($parents, $ids->keys()->all()), 422, 'Selecciona solo tareas principales del mismo proyecto.');
            $parentIds = array_map(fn ($id) => (int) $ids[$id], $parents);
            $first = array_shift($parentIds);
            $write = $d + ['parent_id' => $first, 'updated_at' => now()];
            if ($old) {
                $taskId = $old->id;
                DB::table('workspace_tasks')->where('id', $taskId)->update($write + ['revision' => $old->revision + 1]);
                // An older client sending the unchanged first parent cannot remove the rest.
                if (!$r->has('parents') && $first == $old->parent_id) return;
                DB::table('workspace_task_extra_parents')->where('task_id', $taskId)->delete();
            } else {
                $taskId = DB::table('workspace_tasks')->insertGetId($write + [
                    'owner_id' => $owner, 'author_id' => $r->user()->id, 'client_id' => $clientId, 'revision' => 1, 'created_at' => now(),
                ]);
            }
            if ($parentIds) {
                DB::table('workspace_task_extra_parents')->insert(array_map(
                    fn ($id) => ['task_id' => $taskId, 'parent_id' => $id], $parentIds
                ));
            }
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
