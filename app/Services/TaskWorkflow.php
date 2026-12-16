<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class TaskWorkflow
{
    private const DEFAULTS = [
        ['id' => 1, 'name' => 'Por hacer', 'kind' => 'pending'],
        ['id' => 2, 'name' => 'En curso', 'kind' => 'active'],
        ['id' => 3, 'name' => 'En revisión', 'kind' => 'active'],
        ['id' => 4, 'name' => 'Terminada', 'kind' => 'done'],
    ];

    public static function forOwner(int $owner): array
    {
        $row = DB::table('workspace_task_workflows')->where('owner_id', $owner)->first();

        return [
            'statuses' => $row ? json_decode($row->statuses, true, flags: JSON_THROW_ON_ERROR) : self::DEFAULTS,
            'workflowRevision' => (int) ($row->revision ?? 0),
        ];
    }

    public static function searchKey(string $label): string
    {
        $text = \Normalizer::normalize(mb_strtolower(trim($label)), \Normalizer::FORM_D);

        return preg_replace('/\p{Mn}+/u', '', $text);
    }

    public static function change(int $owner, ?int $id, array $data, bool $delete): void
    {
        DB::transaction(function () use ($owner, $id, $data, $delete) {
            // Task saves take the same lock before validating the current status.
            User::whereKey($owner)->lockForUpdate()->firstOrFail();
            $workflow = self::forOwner($owner);
            $revision = $workflow['workflowRevision'];
            abort_unless($revision === (int) $data['revision'], 409, 'Los estados cambiaron. Actualiza el tablero y vuelve a intentarlo.');
            $statuses = $workflow['statuses'];
            $index = array_search($id, array_column($statuses, 'id'), true);
            abort_if($id !== null && $index === false, 404, 'No se encontró el estado.');
            $old = $id === null ? null : array_splice($statuses, $index, 1)[0];

            if ($delete) {
                $next = collect($statuses)->firstWhere('id', (int) ($data['replacement'] ?? 0));
                abort_if(isset($data['replacement']) && !$next, 422, 'Selecciona otro estado de este espacio.');
            } else {
                $key = self::searchKey($data['name']);
                abort_if($key === '', 422, 'Escribe el nombre del estado.');
                foreach ($statuses as $status) {
                    abort_if(self::searchKey($status['name']) === $key, 422, 'Ya existe un estado con ese nombre.');
                }
                // Each revision can create at most one new ID. Deleted IDs are never reused.
                $next = ['id' => $id ?? count(self::DEFAULTS) + $revision + 1, 'name' => $data['name'], 'kind' => $data['kind']];
                $position = isset($data['position']) ? (int) $data['position'] - 1 : ($old ? $index : count($statuses));
                abort_if($position > count($statuses), 422, 'Selecciona una posición válida.');
                array_splice($statuses, $position, 0, [$next]);
            }

            $done = count(array_filter($statuses, fn ($s) => $s['kind'] === 'done'));
            abort_unless($done && $done < count($statuses), 422, 'Conserva al menos un estado abierto y uno finalizado.');
            // MySQL may reorder object keys in JSON. Moving a column alone must not change tasks.
            if ($old && (!$next || $old['name'] !== $next['name'] || $old['kind'] !== $next['kind'])) {
                $tasks = DB::table('workspace_tasks')->where('owner_id', $owner)->where('status', $old['name']);
                if (!$next) {
                    abort_if($tasks->exists(), 422, 'Elige a qué estado se moverán las tareas antes de eliminarlo.');
                } else {
                    $changes = ['status' => $next['name'], 'revision' => DB::raw('revision + 1'), 'updated_at' => now()];
                    if ($next['kind'] === 'done') {
                        $changes['progress'] = 100;
                    } elseif ($old['kind'] === 'done') {
                        $changes['progress'] = 0;
                    }
                    $tasks->update($changes);
                }
            }
            DB::table('workspace_task_workflows')->updateOrInsert(
                ['owner_id' => $owner],
                ['statuses' => json_encode($statuses, JSON_THROW_ON_ERROR), 'revision' => $revision + 1]
            );
        });
    }
}
