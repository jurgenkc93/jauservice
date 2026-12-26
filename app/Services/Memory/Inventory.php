<?php

namespace App\Services\Memory;

use App\Models\Brand;
use App\Models\User;
use App\Services\BrandAiContext;
use App\Services\BrandHistory;
use Illuminate\Support\Arr;

final class Inventory
{
    public function __construct(private BrandAiContext $context) {}

    public function current(Brand $brand, ?User $user): array
    {
        $controls = $brand->controls();
        $allowed = $user?->can('syncMemory', $brand) && $controls['local'] === true && $controls['semantic'] === true;
        $sources = [];
        $dates = [];
        $context = [];
        if ($allowed) {
            $context = $this->context->forUser($user, $brand, 'memory', 'local', strictLocal: true);
            $sources['identity'] = ['name' => $context['name']] + Arr::only($context['general'], [
                'short_name', 'slogan', 'language', 'country', 'region',
            ]);
            foreach (['visual', 'voice', 'guidelines'] as $section) {
                $values = array_filter(Arr::except($context[$section] ?? [], ['messages', 'ai_instructions']), 'filled');
                if ($values) {
                    $sources[$section] = $values;
                }
            }
            foreach ($context['preferences'] as $row) {
                $sources['preference:'.$row['uuid']] = $row;
                $dates[] = $row['ends_on'];
            }
            foreach ($context['assets'] as $row) {
                $sources['asset:'.$row['uuid']] = $row;
                $dates[] = $row['rights_until'];
            }
        }
        $dates = array_filter($dates);
        $hashes = array_map(fn ($row) => hash('sha256', json_encode(BrandHistory::canonical($row), JSON_THROW_ON_ERROR)), $sources);
        ksort($hashes);

        return [
            'allowed' => $allowed, 'human' => $controls['human'] !== false,
            'revision' => $brand->revision, 'identity_version' => $context['identity_version'] ?? null,
            'schema_version' => '1/'.$this->context::VERSION, 'source_hash' => $context['source_hash'] ?? null,
            'expires' => $dates ? min($dates) : null, 'sources' => $hashes,
        ];
    }
}
