<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\BrandVersion;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class BrandHistory
{
    // Canonicalize object keys (MySQL can reorder JSON), retaining meaningful list order.
    public static function canonical(array $values): array
    {
        if (! array_is_list($values)) {
            ksort($values);
        }
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $values[$key] = self::canonical($value);
            }
        }

        return $values;
    }

    private static function identity(Brand $brand): array
    {
        $profile = [];
        foreach (['general', 'visual', 'voice', 'guidelines'] as $group) {
            $source = $group === 'guidelines' ? $brand->guidelines : ($brand->profile[$group] ?? []);
            $fields = Arr::except(BrandProfile::FIELDS[$group], ['name', 'status']);
            $profile[$group] = array_filter(Arr::only($source, array_keys($fields)), 'filled');
            foreach (BrandProfile::LISTS[$group] ?? [] as $key => $_) {
                $profile[$group][$key] = array_map(fn ($row) => array_filter(Arr::only($row, array_keys(BrandProfile::ROWS[$key])), 'filled'), $source[$key] ?? []);
            }
        }
        $audiences = $brand->audiences()->reorder('uuid')->get()->map(fn ($a) => [
            'uuid' => $a->uuid, 'name' => $a->name,
            'profile' => array_filter(Arr::only($a->profile, array_keys(BrandProfile::ROWS['segments'])), 'filled'),
        ])->all();
        $assets = $brand->assets()->where('in_identity', true)->get()->map(fn ($a) => $a->only(['uuid', 'type', 'format', 'description', 'sha256']))->all();

        return self::canonical(['name' => $brand->name, ...$profile, 'audiences' => $audiences, 'assets' => $assets]);
    }

    public static function record(Brand $brand, ?int $actor, string $description, ?int $restored = null): ?BrandVersion
    {
        $snapshot = self::identity($brand);
        $fingerprint = hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));
        $last = $brand->versions()->first(['number', 'fingerprint']);
        if ($last?->fingerprint === $fingerprint) {
            if ($restored !== null) {
                throw ValidationException::withMessages(['version' => 'La identidad recuperable coincide con la actual. No hay cambios que restaurar.']);
            }

            return null;
        }

        return $brand->versions()->create([
            'number' => ($last?->number ?? 0) + 1, 'snapshot' => $snapshot, 'fingerprint' => $fingerprint,
            'schema_version' => BrandContext::VERSION, 'description' => $description, 'author_id' => $actor, 'restored_from' => $restored,
        ]);
    }

    // A change invalidates the entire authorized projection, including removed sources.
    public static function invalidate(Brand $brand, string $reason, ?int $actor = null, ?array $detail = null): void
    {
        DB::table('brand_changes')->insert(['brand_id' => $brand->id, 'revision' => $brand->revision, 'reason' => $reason, 'created_at' => now(),
            'actor_id' => $actor, 'detail' => $detail ? json_encode($detail, JSON_THROW_ON_ERROR) : null]);
    }

    public static function references(Brand $brand, BrandVersion $version, bool $verify = false): array
    {
        abort_unless($version->brand_id == $brand->id, 404);
        $assets = $brand->assets()->withTrashed()->get()->keyBy('uuid');
        $status = [];
        foreach ($version->snapshot['assets'] as $ref) {
            $asset = $assets->get($ref['uuid']);
            $status[$ref['uuid']] = match (true) {
                ! $asset => 'Referencia no disponible',
                (bool) $asset->obstacle($brand->today()) => $asset->obstacle($brand->today()),
                $ref['sha256'] && $ref['sha256'] !== $asset->sha256 => 'Original distinto',
                ! $asset->available($verify) => 'Original ausente o integridad no verificable',
                default => null,
            };
        }

        return $status;
    }

    public static function restore(Brand $brand, BrandVersion $version): array
    {
        $refs = self::references($brand, $version, true);
        $snapshot = $version->snapshot;
        $brand->name = $snapshot['name'];
        $brand->profile = Arr::only($snapshot, ['general', 'visual', 'voice']);
        $brand->guidelines = $snapshot['guidelines'];
        $previous = $brand->audiences()->get()->keyBy('uuid');
        foreach ($snapshot['audiences'] as $row) {
            $audience = $previous->pull($row['uuid']) ?? $brand->audiences()->make();
            $audience->uuid = $row['uuid'];
            $audience->fill(Arr::only($row, ['name', 'profile']))->save();
        }
        $brand->audiences()->whereIn('uuid', $previous->keys())->delete();

        // Only identity membership changes. Current metadata, usage rights and trash are authoritative.
        $brand->assets()->where('in_identity', true)->update(['in_identity' => false]);
        $brand->assets()->whereIn('uuid', array_keys($refs, null, true))->update(['in_identity' => true]);

        return array_filter($refs);
    }

    public static function fields(BrandVersion $entry): array
    {
        $snapshot = $entry->snapshot;
        foreach (['assets', 'audiences'] as $key) {
            $snapshot[$key] = array_column($snapshot[$key], null, 'uuid');
        }

        return array_filter(Arr::dot($snapshot), fn ($value) => is_scalar($value));
    }

    public static function label(string $path): string
    {
        $parts = explode('.', $path);
        $group = $parts[0];
        if ($group === 'name') {
            return 'Nombre comercial';
        }
        $field = end($parts);
        $section = BrandProfile::TABS[$group];
        if ($group === 'assets' || $group === 'audiences') {
            $section .= ' · '.substr($parts[1], 0, 8);
            $fields = $group === 'audiences' ? BrandProfile::ROWS['segments'] :
                ['description' => 'Descripción', 'format' => 'Formato', 'sha256' => 'Huella SHA-256', 'type' => 'Tipo'];
        } elseif (isset(BrandProfile::LISTS[$group][$parts[1]])) {
            $section .= ' · '.BrandProfile::LISTS[$group][$parts[1]].' '.((int) $parts[2] + 1);
            $fields = BrandProfile::ROWS[$parts[1]];
        } else {
            $fields = BrandProfile::FIELDS[$group];
        }

        return $section.' · '.($fields[$field] ?? 'UUID');
    }

    public static function compare(BrandVersion $from, BrandVersion $to): array
    {
        abort_unless($from->brand_id == $to->brand_id, 404);
        $before = self::fields($from);
        $after = self::fields($to);
        $diff = [];
        foreach (array_keys($before + $after) as $key) {
            $a = $before[$key] ?? null;
            $b = $after[$key] ?? null;
            if ($a !== $b) {
                $diff[$key] = [$a, $b];
            }
        }

        return $diff;
    }
}
