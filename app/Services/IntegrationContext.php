<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\BrandPreference;
use App\Models\IntegrationGrant;
use App\Models\IntegrationIdentity;
use Illuminate\Support\Facades\Gate;

final class IntegrationContext
{
    public const VERSION = '1.0';

    private const PREFERENCES = ['communication', 'writing', 'social', 'general', 'restrictions'];

    public function __construct(private IntegrationText $text) {}

    // Called under the identity lock after verifying the live owner. No human session or memory index.
    public function inspect(IntegrationIdentity $identity, IntegrationGrant $grant, bool $diagnose = false): array
    {
        if (! $identity->valid() || ! $grant->permits($identity)) {
            return ['status' => 404];
        }
        $brand = Brand::where('uuid', $grant->brand_uuid)->sharedLock()->first();
        if (! $brand || $brand->project()->sharedLock()->value('user_id') !== $identity->owner_id) {
            return ['status' => 404];
        }
        $controls = $brand->controls();
        $required = BrandAiContext::required($grant->purpose, $identity->destination);
        $missing = array_filter($required, fn ($flag) => $controls[$flag] !== true);
        if ($brand->status !== 'active' || $missing) {
            return ['status' => 403, 'brand' => $brand, 'missing' => $missing];
        }
        $diagnostics = $diagnose && Gate::allows('integrate', $brand) ? new IntegrationDiagnostics($brand) : null;
        $projection = $this->project($brand, $controls, $diagnostics);
        $pending = $controls['human'] !== false && ! $grant->approved($identity, $projection);
        $review = ['status' => $pending ? 409 : 200, 'projection' => $projection, 'human' => $controls['human'] !== false];
        if ($diagnostics) {
            $review['diagnostics'] = $diagnostics->report();
        }

        return $review;
    }

    private function project(Brand $brand, array $controls, ?IntegrationDiagnostics $diagnostics = null): array
    {
        $general = $brand->profile['general'] ?? [];
        $voice = $brand->profile['voice'] ?? [];
        $identity = $this->fields('identity', ['name' => $brand->name] + $general,
            ['name', 'short_name', 'slogan', 'language', 'country', 'region'], $diagnostics);
        $commercial = ['sector', 'industry', 'value_proposition'];
        $audiences = [];
        if ($controls['commercial'] === true) {
            $identity += $this->fields('identity', $general, $commercial, $diagnostics);
            foreach ($brand->audiences as $row) {
                $public = $this->fields('audiences', ['name' => $row->name] + $row->profile,
                    ['name', 'age_min', 'age_max', 'interests', 'needs', 'channels'], $diagnostics, record: true);
                if ($public) {
                    $audiences[] = $public;
                }
            }
        } else {
            $diagnostics?->skip('audiences', 'commercial');
            foreach ($commercial as $field) {
                $diagnostics?->count('identity', 'omitted');
                $diagnostics?->issue('identity', $this->label($field), 'commercial');
            }
        }

        $preferences = [];
        $excluded = $diagnostics ? $diagnostics->preference(...) : null;
        foreach (BrandProjection::preferences($brand, 'memory', $controls, $brand->today(), $excluded) as $row) {
            if (! in_array($row['category'], self::PREFERENCES, true)) {
                $diagnostics?->preference($row['category'], 'category');

                continue;
            }
            $entry = $this->fields('preferences', $row, ['category', 'priority', 'name', 'description'],
                $diagnostics, record: true, required: ['name', 'description']);
            if ($entry) {
                $preferences[] = $entry;
            }
        }
        $result = [
            'schema_version' => self::VERSION, 'brand_uuid' => $brand->uuid, 'revision' => $brand->revision,
            'identity_version' => (int) $brand->versions()->value('number'),
            'identity' => $identity,
            'voice' => $this->fields('voice', $voice, ['tone', 'formality', 'personality', 'writing', 'address', 'emojis'], $diagnostics),
            'restrictions' => $this->fields('restrictions', ['avoid' => $brand->guidelines['avoid'] ?? null] + $voice,
                ['avoid', 'forbidden_words', 'commercial_restrictions'], $diagnostics),
            'audiences' => $audiences, 'preferences' => $preferences,
        ];
        if ($controls['visual'] === true) {
            $visual = $this->visual($brand->profile['visual'] ?? [], $diagnostics);
            if ($visual) {
                $result['visual'] = $visual;
            }
        } else {
            foreach (['visual', 'colors', 'fonts'] as $block) {
                $diagnostics?->skip($block, 'visual');
            }
        }
        $result['source_hash'] = hash('sha256', json_encode(BrandHistory::canonical($result), JSON_THROW_ON_ERROR));

        return $result;
    }

    private function visual(array $profile, ?IntegrationDiagnostics $diagnostics): array
    {
        $visual = $this->fields('visual', $profile, ['style', 'composition', 'visual_restrictions'], $diagnostics);
        foreach (['colors' => ['hex', ['group', 'hex', 'name', 'purpose']], 'fonts' => ['family', ['family', 'weights', 'usage']]] as $block => [$key, $keys]) {
            foreach ($profile[$block] ?? [] as $row) {
                $entry = $this->fields($block, $row, $keys, $diagnostics, record: true, required: [$key]);
                if ($entry) {
                    $visual[$block][] = $entry;
                }
            }
        }

        return $visual;
    }

    private function fields(string $block, array $source, array $keys, ?IntegrationDiagnostics $diagnostics,
        bool $record = false, array $required = []): array
    {
        $result = [];
        $partial = false;
        foreach ($keys as $key) {
            [$value, $reason] = $this->text->filter($source[$key] ?? null, $key);
            if ($value !== null) {
                $result[$key] = $value;
            }
            if (! $record) {
                $diagnostics?->count($block, $value === null ? 'omitted' : ($reason ? 'partial' : 'included'));
            }
            if ($reason && (! $record || $reason !== 'empty' || in_array($key, $required, true))) {
                $partial = true;
                $diagnostics?->issue($block, $this->label($key, $block, $source['category'] ?? null), $reason);
            }
        }
        if ($record) {
            if (array_diff($required, array_keys($result))) {
                $result = [];
            }
            $diagnostics?->count($block, ! $result ? 'omitted' : ($partial ? 'partial' : 'included'));
        }

        return $result;
    }

    private function label(string $field, string $block = 'identity', ?string $category = null): string
    {
        if ($block === 'preferences') {
            return (BrandPreference::CATEGORIES[$category] ?? 'Otra categoría').' · '.($field === 'description' ? 'Descripción' : 'Nombre');
        }

        return BrandProfile::ROWS[$block === 'audiences' ? 'segments' : $block][$field]
            ?? BrandProfile::FIELDS['voice'][$field] ?? BrandProfile::FIELDS['guidelines'][$field]
            ?? BrandProfile::FIELDS['general'][$field] ?? BrandProfile::FIELDS['visual'][$field] ?? $field;
    }
}
