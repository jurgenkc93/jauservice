<?php

namespace App\Services\Memory;

use Illuminate\Support\Facades\DB;

final class SimulatedIndex implements MemoryIndex
{
    public function entries(int $scope): array
    {
        return DB::table('brand_memory_sources')->where('scope_id', $scope)
            ->orderBy('source_key')->get()->mapWithKeys(fn ($row) => [$row->source_key => [
                'fingerprint' => $row->fingerprint, 'confirmed' => (bool) $row->confirmed, 'retired_at' => $row->retired_at,
            ]])->all();
    }

    public function apply(int $scope, array $write, array $retire, bool $rebuild): void
    {
        $query = DB::table('brand_memory_sources')->where('scope_id', $scope);
        foreach (array_chunk($retire, 200) as $keys) {
            (clone $query)->whereIn('source_key', $keys)->update([
                'fingerprint' => null, 'confirmed' => false, 'retired_at' => now(),
            ]);
        }
        if ($rebuild) {
            (clone $query)->whereNull('retired_at')->delete();
        }
        $rows = [];
        foreach ($write as $key => $entry) {
            $rows[] = ['scope_id' => $scope, 'source_key' => $key, ...$entry, 'retired_at' => null];
        }
        foreach (array_chunk($rows, 150) as $batch) {
            DB::table('brand_memory_sources')->upsert($batch, ['scope_id', 'source_key'], ['fingerprint', 'confirmed', 'retired_at']);
        }
    }
}
