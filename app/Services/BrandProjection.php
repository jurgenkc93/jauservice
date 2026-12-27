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

    public static function preferences(Brand $current, string $purpose, array $controls, string $today, ?callable $excluded = null): array
    {
        $categories = [...self::CATEGORIES[$purpose], 'restrictions', 'general'];
        if ($controls['visual'] !== true) {
            $categories = array_diff($categories, self::CATEGORIES['visual']);
        }
        if (! $controls['commercial']) {
            $categories = array_diff($categories, ['strategy']);
        }

        $query = $current->preferences();
        if (! $excluded) {
            $query->where('status', 'approved')->whereIn('category', $categories);
        }

        return $query->get(['uuid', 'category', 'name', 'description', 'priority', 'starts_on', 'ends_on', 'status', 'approved_by', 'approved_at'])
            ->filter(function (BrandPreference $p) use ($today, $categories, $excluded) {
                if (in_array($p->category, $categories, true) && $p->effective($today)) {
                    return true;
                }
                if ($excluded) {
                    $excluded($p->category, match (true) {
                        $p->status === 'rejected' => 'rejected',
                        $p->status === 'archived' => 'archived',
                        $p->status !== 'approved' || ! $p->approved_by || ! $p->approved_at => 'approval',
                        $p->validity($today) === 'Vencida' => 'expired',
                        $p->validity($today) === 'Futura' => 'future',
                        default => 'category',
                    });
                }

                return false;
            })
            ->sortByDesc(fn ($p) => array_search($p->priority, array_keys(BrandPreference::PRIORITIES), true))
            ->map(fn ($p) => $p->only(['uuid', 'category', 'name', 'description', 'priority', 'starts_on', 'ends_on']))->values()->all();
    }
}
