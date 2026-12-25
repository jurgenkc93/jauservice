<?php

namespace App\Services\Memory;

use App\Models\Brand;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class BrandMemory
{
    public function __construct(private Inventory $inventory, private MemoryIndex $index) {}

    public static function scopes(): Builder
    {
        return DB::table('brand_memory_scopes')->where('purpose', 'memory')->where('destination', 'local');
    }

    private function key(string $uuid, int $actor): array
    {
        return ['brand_uuid' => $uuid, 'actor_id' => $actor, 'purpose' => 'memory', 'destination' => 'local'];
    }

    private function confirmation(array $key, array $current): string
    {
        return hash('sha256', json_encode([$key, $current], JSON_THROW_ON_ERROR));
    }

    private function sameCheckpoint(?object $scope, array $current): bool
    {
        return $scope && (int) $scope->revision === $current['revision']
            && $scope->schema_version === $current['schema_version']
            && $scope->source_hash === $current['source_hash'];
    }

    // The only read path for simulated results. Never trust a previous grant or an unverified file.
    public function preview(Brand $brand, User $user): array
    {
        return DB::transaction(function () use ($brand, $user) {
            $brand = Brand::where('uuid', $brand->uuid)->sharedLock()->firstOrFail();
            $brand->project()->sharedLock()->firstOrFail()->owner()->sharedLock()->firstOrFail();
            $user = User::sharedLock()->findOrFail($user->id);
            Gate::forUser($user)->authorize('memory', $brand);
            if (! Schema::hasTable('brand_memory_scopes')) {
                return ['installationPending' => true, 'allowed' => false, 'usable' => []];
            }
            $key = $this->key($brand->uuid, $user->id);
            $scope = self::scopes()->where($key)->first();
            $summary = [
                'allowed' => false, 'scope' => $scope, 'failed' => (bool) $scope?->failed_at,
                'usable' => [], 'controls' => Arr::only($brand->controls(), ['local', 'semantic', 'human']),
                'permission' => $user->can('syncMemory', $brand),
            ];
            try {
                $current = $this->inventory->current($brand, $user);
                if (! $current['allowed']) {
                    return $summary;
                }
                $entries = $scope ? $this->index->entries($scope->id) : [];
                $plan = new MemoryPlan($current, $entries, true, false);
                $last = $scope ? DB::table('brand_memory_runs')->where('scope_id', $scope->id)->latest('id')->first() : null;

                return [
                    'allowed' => true, 'token' => $this->confirmation($key, $current),
                    'sameCheckpoint' => $this->sameCheckpoint($scope, $current),
                    'eligible' => count($current['sources']), 'pending' => $plan->pending, 'retired' => $plan->retired,
                    'expires' => $current['expires'], 'counts' => $plan->counts, 'rows' => $plan->rows, 'last' => $last,
                    'usable' => $summary['failed'] || $scope?->schema_version !== $current['schema_version'] ? [] : $plan->usable,
                ] + $summary;
            } catch (Throwable) {
                // Preview never persists an error or changes a checkpoint.
                return ['failed' => true] + $summary;
            }
        });
    }

    /** A web confirmation may enrol an actor. Background work only visits existing scopes. */
    public function run(string $uuid, int $actor, string $operation, ?string $confirmation = null, bool $dry = false): array
    {
        $manual = $confirmation !== null;
        $empty = ['added' => 0, 'modified' => 0, 'removed' => 0];
        if (! in_array($operation, ['sync', 'reconcile', 'rebuild'], true)) {
            throw new \InvalidArgumentException('Operación desconocida.');
        }

        try {
            return DB::transaction(function () use ($uuid, $actor, $operation, $confirmation, $manual, $dry, $empty) {
                // All marketing writers acquire this lock first. Keep it through verification and checkpoint.
                $brand = Brand::where('uuid', $uuid)->lockForUpdate()->firstOrFail();
                $owner = $brand->project()->sharedLock()->value('user_id');
                $users = User::withTrashed()->whereIn('id', [$actor, $owner])->orderBy('id')->sharedLock()->get()->keyBy('id');
                $user = $users->get($actor);
                $key = $this->key($brand->uuid, $actor);
                $scope = self::scopes()->where($key)->lockForUpdate()->first();
                if (! $manual && (! $scope || $scope->status === 'inactive')) {
                    return ['status' => 'inactive'] + $empty;
                }
                if ($manual && ! $user?->can('syncMemory', $brand)) {
                    return ['status' => 'denied'] + $empty;
                }

                try {
                    $current = $this->inventory->current($brand, $user);
                    if ($manual && ! $current['allowed']) {
                        return ['status' => 'denied'] + $empty;
                    }
                    if ($manual && ! hash_equals($this->confirmation($key, $current), $confirmation)) {
                        return ['status' => 'stale'] + $empty;
                    }
                    $rebuild = $operation === 'rebuild';
                    $entries = $scope ? $this->index->entries($scope->id) : [];
                    $plan = new MemoryPlan($current, $entries, $manual, $rebuild);
                    $waiting = ! $manual && $current['human'] && count($plan->usable) < count($current['sources']);
                    $status = ! $current['allowed'] ? 'inactive' : ($waiting ? 'pending' : 'ready');
                    if ($dry) {
                        return ['status' => $status] + $plan->counts;
                    }
                    $id = $scope?->id ?? DB::table('brand_memory_scopes')->insertGetId($key);
                    DB::transaction(function () use ($id, $scope, $brand, $actor, $plan, $current, $rebuild, $status, $operation) {
                        if ($rebuild || $plan->write || $plan->retire) {
                            $this->index->apply($id, $plan->write, $plan->retire, $rebuild);
                        }
                        // A savepoint rolls back even a partially applied adapter write on failure.
                        $fresh = Brand::lockForUpdate()->findOrFail($brand->id);
                        $actorNow = User::withTrashed()->sharedLock()->find($actor);
                        if ($fresh->uuid !== $brand->uuid || $current !== $this->inventory->current($fresh, $actorNow)) {
                            throw new \RuntimeException('Verificación pendiente.');
                        }
                        $data = $this->sameCheckpoint($scope, $current) ? [] :
                            Arr::only($current, ['revision', 'identity_version', 'schema_version', 'source_hash']);
                        if ($operation !== 'sync' || ! $scope?->reconciled_at) {
                            $data['reconciled_at'] = now();
                        }
                        DB::table('brand_memory_scopes')->where('id', $id)->update($data + [
                            'status' => $status, 'failed_at' => null,
                        ]);
                    });
                    $result = ['status' => $status] + $plan->counts;
                } catch (Throwable) {
                    $result = ['status' => 'failed'] + $empty;
                    if ($dry) {
                        return $result;
                    }
                    $id ??= $scope?->id ?? DB::table('brand_memory_scopes')->insertGetId($key);
                    DB::table('brand_memory_scopes')->where('id', $id)->update(['failed_at' => now()]);
                }
                DB::table('brand_memory_runs')->insert($result + [
                    'scope_id' => $id, 'operation' => $operation, 'manual' => $manual,
                    'revision' => $brand->revision, 'created_at' => now(),
                ]);

                return $result;
            }, 3);
        } catch (Throwable) {
            // Connection/commit failures can prevent audit persistence too.
            logger()->error('memory.transaction.failed', ['brand_uuid' => $uuid, 'actor_id' => $actor, 'operation' => $operation]);

            return ['status' => 'failed'] + $empty;
        }
    }
}
