<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\BrandPreference;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class BrandAiContext
{
    public const VERSION = '1.1';

    public const PURPOSES = [
        'visual' => 'Identidad visual', 'copy' => 'Redacción publicitaria', 'strategy' => 'Estrategia comercial',
        'images' => 'Generación de imágenes', 'memory' => 'Memoria semántica',
    ];

    private const CATEGORIES = [
        'visual' => ['visual', 'composition', 'typography', 'color'],
        'images' => ['visual', 'composition', 'typography', 'color', 'photography', 'illustration'],
        'copy' => ['communication', 'writing', 'social'],
        'strategy' => ['strategy', 'communication', 'social'],
        'memory' => ['visual', 'composition', 'typography', 'color', 'photography', 'illustration', 'communication', 'writing', 'social', 'strategy'],
    ];

    public function __construct(private BrandContext $business) {}

    public static function required(string $purpose, string $destination): array
    {
        abort_unless(in_array($destination, ['local', 'external'], true) && isset(self::PURPOSES[$purpose]), 422);

        return [$destination, ...match ($purpose) {
            'visual','images' => ['images'],
            'copy' => ['text'],
            'strategy' => ['text', 'commercial'],
            'memory' => ['semantic'],
        }];
    }

    public function forUser(User $actor, Brand $brand, string $purpose, string $destination, bool $strictLocal = false): array
    {
        $required = self::required($purpose, $destination);

        return DB::transaction(function () use ($actor, $brand, $purpose, $destination, $required, $strictLocal) {
            $current = Brand::whereKey($brand->getKey())->sharedLock()->firstOrFail();
            $user = User::findOrFail($actor->getKey());
            Gate::forUser($user)->authorize('contexts', $current);
            $controls = $current->controls();
            foreach ($required as $flag) {
                abort_unless($controls[$flag] === true, 403, 'La política de la marca bloquea este contexto.');
            }
            $data = $this->business->forUser($user, $current);
            $today = $current->today();
            $result = [
                'schema_version' => self::VERSION, 'brand_uuid' => $current->uuid, 'name' => $current->name,
                'identity_version' => $data['identity_version'], 'revision' => $current->revision,
                'purpose' => $purpose, 'destination' => $destination, 'human_approval_required' => $controls['human'],
                'guidelines' => Arr::only($data['guidelines'], ['usage', 'avoid', 'ai_instructions']),
            ];
            $categories = [...self::CATEGORIES[$purpose], 'restrictions', 'general'];
            if (! $controls['commercial']) {
                $categories = array_diff($categories, ['strategy']);
            }
            $result['preferences'] = $current->preferences()->where('status', 'approved')->whereIn('category', $categories)
                ->get()->filter(fn ($p) => $p->effective($today))
                ->sortByDesc(fn ($p) => array_search($p->priority, array_keys(BrandPreference::PRIORITIES), true))
                ->map(fn ($p) => $p->only(['uuid', 'category', 'name', 'description', 'priority', 'starts_on', 'ends_on']))->values()->all();

            if (in_array($purpose, ['visual', 'images', 'memory'], true)) {
                $result['visual'] = $data['visual'];
                $result['assets'] = $current->assets()->where('in_identity', true)->get()
                    ->filter(fn ($a) => $a->permits($destination, $controls, $today)
                        && ($purpose === 'memory' || $a->mime !== 'application/pdf')
                        && $a->sha256 && $a->available(true, $strictLocal))
                    ->map(fn ($a) => $a->only(['uuid', 'type', 'format', 'classification', 'width', 'height', 'sha256', 'description', 'license', 'restrictions', 'rights_until']))
                    ->values()->all();
            }
            if (in_array($purpose, ['copy', 'strategy', 'memory'], true)) {
                $result['general'] = Arr::only($data['general'], ['short_name', 'slogan', 'language', 'region', 'country']);
                $result['voice'] = $purpose === 'strategy'
                    ? Arr::only($data['voice'], ['tone', 'messages', 'commercial_restrictions']) : $data['voice'];
                if (! $controls['commercial']) {
                    unset($result['voice']['messages']);
                } else {
                    $result['general'] += Arr::only($data['general'], ['sector', 'industry', 'summary', 'value_proposition', 'differentiators', 'mission', 'vision', 'values']);
                    $result['audiences'] = array_map(fn ($row) => Arr::except($row, 'id'), $data['audiences']);
                }
            }
            $result['source_hash'] = hash('sha256', json_encode(BrandHistory::canonical($result), JSON_THROW_ON_ERROR));

            return $result;
        });
    }
}
