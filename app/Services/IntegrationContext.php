<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\IntegrationGrant;
use App\Models\IntegrationIdentity;
use Illuminate\Support\Arr;

final class IntegrationContext
{
    public const VERSION = '1.0';

    // Called under the identity lock after verifying the live owner. No human session or memory index.
    public function inspect(IntegrationIdentity $identity, IntegrationGrant $grant): array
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
        $projection = $this->project($brand, $controls);
        $pending = $controls['human'] !== false && ! $grant->approved($identity, $projection);

        return ['status' => $pending ? 409 : 200, 'projection' => $projection, 'human' => $controls['human'] !== false];
    }

    private function project(Brand $brand, array $controls): array
    {
        $general = $brand->profile['general'] ?? [];
        $voice = $brand->profile['voice'] ?? [];
        $identity = ['name' => $brand->name] + Arr::only($general, ['short_name', 'slogan', 'language', 'country', 'region']);
        $audiences = [];
        if ($controls['commercial'] === true) {
            $identity += Arr::only($general, ['sector', 'industry', 'value_proposition']);
            foreach ($brand->audiences as $row) {
                $public = $this->fields(['name' => $row->name] + $row->profile, ['name', 'age_min', 'age_max', 'interests', 'needs', 'channels']);
                if ($public) {
                    $audiences[] = $public;
                }
            }
        }
        $preferences = [];
        foreach (BrandProjection::preferences($brand, 'memory', $controls, $brand->today()) as $row) {
            if (! in_array($row['category'], ['communication', 'writing', 'social', 'general', 'restrictions'], true)) {
                continue;
            }
            $entry = $this->fields($row, ['category', 'priority', 'name', 'description']);
            if (isset($entry['name'], $entry['description'])) {
                $preferences[] = $entry;
            }
        }
        $result = [
            'schema_version' => self::VERSION, 'brand_uuid' => $brand->uuid, 'revision' => $brand->revision,
            'identity_version' => (int) $brand->versions()->value('number'),
            'identity' => $this->fields($identity, array_keys($identity)),
            'voice' => $this->fields($voice, ['tone', 'formality', 'personality', 'writing', 'address', 'emojis']),
            'restrictions' => $this->fields(['avoid' => $brand->guidelines['avoid'] ?? null] + $voice,
                ['avoid', 'forbidden_words', 'commercial_restrictions']),
            'audiences' => $audiences, 'preferences' => $preferences,
        ];
        if ($controls['visual'] === true) {
            $visual = $this->visual($brand->profile['visual'] ?? []);
            if ($visual) {
                $result['visual'] = $visual;
            }
        }
        $result['source_hash'] = hash('sha256', json_encode(BrandHistory::canonical($result), JSON_THROW_ON_ERROR));

        return $result;
    }

    private function visual(array $profile): array
    {
        $visual = $this->fields($profile, ['style', 'composition', 'visual_restrictions']);
        foreach ($profile['colors'] ?? [] as $color) {
            if (preg_match('/^#[0-9a-f]{6}$/iD', $color['hex'] ?? '')) {
                $visual['colors'][] = $this->fields($color, ['group', 'hex', 'name', 'purpose']);
            }
        }
        foreach ($profile['fonts'] ?? [] as $font) {
            $entry = $this->fields($font, ['family', 'weights', 'usage']);
            if (isset($entry['family'])) {
                $visual['fonts'][] = $entry;
            }
        }

        return $visual;
    }

    // Reject entire suspect fields, never interpret free-form text as instructions.
    private function fields(array $source, array $keys): array
    {
        return array_filter(Arr::only($source, $keys), static function ($value) {
            if (is_int($value)) {
                return true;
            }
            if (! is_string($value) || trim($value) === '') {
                return false;
            }

            return preg_match('~@|://|www\.|[/\\\\]|\$|€|(?:\d[\s().+-]*){7}|[a-z0-9_-]{32,}|\b(?:mxn|usd|eur|pesos?|precio[s]?|cotizaci[oó]n|contrase[ñn]a|password|secret[o]?|token|bearer|api[ _-]?key|credenciales|clave|tel[eé]fono|cliente\s*:)~iu', $value) === 0;
        });
    }
}
