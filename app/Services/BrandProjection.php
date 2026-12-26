<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\BrandPreference;

final class BrandProjection
{
    private const CATEGORIES = [
        'visual' => ['visual', 'composition', 'typography', 'color'],
        'images' => ['visual', 'composition', 'typography', 'color', 'photography', 'illustration'],
        'copy' => ['communication', 'writing', 'social'],
        'strategy' => ['strategy', 'communication', 'social'],
        'memory' => ['visual', 'composition', 'typography', 'color', 'photography', 'illustration', 'communication', 'writing', 'social', 'strategy'],
    ];

    public static function preferences(Brand $current, string $purpose, array $controls, string $today): array
    {
        $categories = [...self::CATEGORIES[$purpose], 'restrictions', 'general'];
        if ($controls['visual'] !== true) {
            $categories = array_diff($categories, self::CATEGORIES['visual']);
        }
        if (! $controls['commercial']) {
            $categories = array_diff($categories, ['strategy']);
        }

        return $current->preferences()->where('status', 'approved')->whereIn('category', $categories)
            ->get()->filter(fn ($p) => $p->effective($today))
            ->sortByDesc(fn ($p) => array_search($p->priority, array_keys(BrandPreference::PRIORITIES), true))
            ->map(fn ($p) => $p->only(['uuid', 'category', 'name', 'description', 'priority', 'starts_on', 'ends_on']))->values()->all();
    }
}
