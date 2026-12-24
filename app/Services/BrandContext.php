<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\BrandAsset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class BrandContext
{
    public const VERSION = '1.0';

    public function forUser(User $actor, Brand $brand): array
    {
        return DB::transaction(function () use ($actor, $brand) {
            // Resolve the current membership, revision and originals rather than using preloaded relations.
            $record = Brand::whereKey($brand->getKey())->sharedLock()->firstOrFail();
            Gate::forUser(User::findOrFail($actor->getKey()))->authorize('view', $record);
            $profile = $record->profile;
            $result = [
                'schema_version' => self::VERSION, 'brand_id' => $record->id, 'revision' => $record->revision,
                'brand_uuid' => $record->uuid, 'identity_version' => (int) $record->versions()->value('number'),
                'name' => $record->name, 'status' => $record->status,
            ];
            foreach (['general', 'visual', 'voice', 'guidelines'] as $section) {
                $input = $section === 'guidelines' ? $record->guidelines : ($profile[$section] ?? []);
                $keys = array_diff(array_keys(BrandProfile::FIELDS[$section]), ['name', 'status']);
                $result[$section] = $this->project($input, $keys);
                foreach (BrandProfile::LISTS[$section] ?? [] as $list => $label) {
                    $result[$section][$list] = array_values(array_map(
                        fn ($row) => $this->project($row, array_keys(BrandProfile::ROWS[$list])), $input[$list] ?? []
                    ));
                }
            }
            $result['audiences'] = $record->audiences->map(fn ($row) => ['id' => $row->id, 'uuid' => $row->uuid] +
                $this->project(['name' => $row->name] + $row->profile, array_keys(BrandProfile::ROWS['segments'])))->all();
            $result['assets'] = $record->assets->where('in_identity', true)->values()->map(fn (BrandAsset $asset) => $asset->only(['id', 'uuid', 'type', 'format', 'description', 'origin', 'restrictions']))->all();

            return $result;
        });
    }

    private function project(array $data, array $keys): array
    {
        $values = [];
        foreach ($keys as $key) {
            $value = $data[$key] ?? null;
            if (in_array($key, ['url', 'website'], true) && is_string($value)) {
                // Context never needs user info, tracking parameters or access signatures.
                $value = parse_url($value, PHP_URL_USER) !== null ? null : preg_split('/[?#]/', $value)[0];
            }
            $values[$key] = is_scalar($value) ? $value : null;
        }

        return $values;
    }
}
