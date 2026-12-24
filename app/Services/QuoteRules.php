<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class QuoteRules
{
    public function __construct(private ServiceCatalog $catalog) {}

    public static function linked(array $package, string $group, string $code): bool
    {
        return match ($group) {
            'setup' => $code === ($package['setup'] ?? null),
            'maintenance' => in_array($code, $package['maintenance'] ?? [], true),
            default => true,
        };
    }

    public static function included(string $package, string $service): bool
    {
        return match ($package) {
            'sitios/landing' => $service === 'sitios/extras/formulario',
            'informacion/local' => $service === 'informacion/setup/local',
            default => false,
        };
    }

    public static function scope(array $package): string
    {
        return implode("\n", array_filter([
            $package['result'], ...$package['limits'], ...$package['scope'],
            empty($package['exclusions']) ? null : "Exclusiones\n".implode("\n", $package['exclusions']),
        ]));
    }

    public function read(bool $admin = false): array
    {
        return DB::transaction(function () use ($admin) {
            $settings = DB::table('quote_settings')->where('id', 1)->sharedLock()->first();
            $overrides = json_decode($settings->rules, true, flags: JSON_THROW_ON_ERROR);
            $families = [];
            $packages = [];
            foreach ($this->catalog->publicFamilies() as $family => $data) {
                $families[$family] = ['name' => $data['label'], 'goal' => $data['goal'], 'notes' => $data['notes']];
                foreach ($data['packages'] as $code => $item) {
                    $id = $family.'/'.$code;
                    $policy = $overrides[$id] ?? [];
                    $services = [];
                    $modes = [];
                    foreach ($item['modes'] ?? ['' => $item['price'] ?? null] as $key => $price) {
                        // The keys of the stored mode map are its unique identifiers.
                        $mode = $key === '' ? 'base' : 'm-'.rawurlencode((string) $key);
                        $published = $policy['publication'][$mode] ??
                            (in_array($id, ['sitios/express', 'sitios/express-plus'], true) && $key === 'Con publicación inicial');
                        $modes[$mode] = ['name' => (string) $key, 'price' => $price, 'published' => $published,
                            'discountable' => QuoteAmount::parse($price)['min'] > 0];
                    }
                    $stage = in_array($id, ['sistemas/brief', 'sistemas/diagnostico'], true);
                    foreach ($data['services'] as $group => $rows) {
                        foreach ($rows as $key => $service) {
                            $sid = $family.'/'.$group.'/'.$key;
                            if (! self::linked($item, $group, $key) || $sid === 'sitios/setup/modalidades' || $stage) {
                                continue;
                            }
                            $included = self::included($id, $sid);
                            $rule = $policy['services'][$sid] ?? [];
                            $default = match (true) {
                                $included => 'included',
                                $id === 'sitios/express-mini' => 'hidden',
                                $sid === 'informacion/setup/foro' => 'required',
                                default => 'optional',
                            };
                            $state = $included ? 'included' : ($rule['state'] ?? $default);
                            if (! $admin && $state === 'hidden') {
                                continue;
                            }
                            $period = $rule['period'] ?? 'auto';
                            $amount = QuoteAmount::parse($service['price'] ?? null, $period);
                            $hosting = in_array($sid, ['sitios/maintenance/hospedaje', 'sitios/maintenance/estatico'], true);
                            $services[$sid] = [
                                'name' => $service['name'], 'detail' => $service['detail'],
                                'price' => $service['price'] ?? null, 'group' => $group,
                                'label' => $group === 'setup' ? ($data['setupLabel'] ?: config('catalog.groups.setup')) : config('catalog.groups.'.$group),
                                'state' => $state, 'locked' => $included, 'period' => $period,
                                'unit' => QuoteAmount::format($amount['min'], $amount['max']),
                                'discountable' => $amount['min'] > 0,
                                'periodLabel' => QuoteAmount::PERIODS[$amount['period']],
                                'multiple' => $rule['multiple'] ?? ($sid === 'informacion/maintenance/local'),
                                'hosting' => $hosting,
                                'needsSite' => $hosting || ($rule['needsSite'] ?? false),
                                'requires' => $rule['requires'] ?? [], 'excludes' => $rule['excludes'] ?? [],
                                'publication' => $sid === 'sitios/setup/publicacion',
                            ];
                        }
                    }
                    $packages[$id] = [
                        'family' => $family, 'name' => $item['name'], 'result' => $item['result'],
                        'scope' => self::scope($item), 'term' => $item['term'] ?? null,
                        'priceLabel' => $item['priceLabel'] ?? null,
                        'modeDetail' => ($item['setup'] ?? '') === 'modalidades' ? ($data['services']['setup']['modalidades']['detail'] ?? null) : null,
                        'modes' => $modes, 'services' => $services,
                        'development' => $id === 'sistemas/desarrollo',
                        'undefinedScope' => $policy['undefinedScope'] ?? in_array($id, ['sistemas/desarrollo', 'sistemas/plataforma', 'informacion/foro'], true),
                    ];
                }
            }

            $diagnosis = QuoteAmount::parse($packages['sistemas/diagnostico']['modes']['base']['price'] ?? null);
            $creditRange = $diagnosis['max'] !== null && $diagnosis['period'] === 'once'
                ? ['min' => $diagnosis['min'], 'max' => $diagnosis['max']] : null;

            return ['months' => (int) $settings->months, 'revision' => (int) $settings->revision,
                'families' => $families, 'packages' => $packages, 'creditRange' => $creditRange];
        });
    }

    public function save(array $data): void
    {
        DB::transaction(function () use ($data) {
            $settings = DB::table('quote_settings')->where('id', 1)->lockForUpdate()->first();
            abort_if((int) $settings->revision !== (int) $data['revision'], 409, 'La configuración cambió. Actualiza la página.');
            $rules = json_decode($settings->rules, true, flags: JSON_THROW_ON_ERROR);
            $months = $data['months'] ?? $settings->months;
            if (isset($data['package'])) {
                $id = $data['package'];
                $package = $this->read(true)['packages'][$id] ?? null;
                if (! $package) {
                    self::fail('El paquete ya no está disponible.');
                }
                $services = $package['services'];
                $next = [];
                foreach ($data['services'] ?? [] as $input) {
                    $sid = $input['id'];
                    $base = $services[$sid] ?? null;
                    if (! $base || ($base['locked'] && $input['state'] !== 'included')) {
                        self::fail('Revisa los servicios vinculados y las prestaciones incluidas.');
                    }
                    $input['requires'] ??= [];
                    $input['excludes'] ??= [];
                    foreach (array_merge($input['requires'], $input['excludes']) as $other) {
                        if (! isset($services[$other]) || $other === $sid) {
                            self::fail('Relaciona únicamente servicios distintos del mismo paquete.');
                        }
                    }
                    unset($input['id']);
                    $input['multiple'] = ! empty($input['multiple']);
                    $input['needsSite'] = $base['hosting'] || (! $base['publication'] && ! empty($input['needsSite']));
                    if ($input['multiple'] && ($base['group'] === 'setup' || $base['group'] === 'maintenance' && $sid !== 'informacion/maintenance/local')) {
                        self::fail('No se puede multiplicar una instalación o un plan de mantenimiento.');
                    }
                    $next[$sid] = $input;
                }
                if (array_diff_key($services, $next) || array_diff($data['publication'] ?? [], array_keys($package['modes']))) {
                    self::fail('El catálogo cambió. Recarga antes de guardar.');
                }
                $this->checkGraph($next, $services);
                $rules[$id] = [
                    'services' => $next, 'undefinedScope' => ! empty($data['undefinedScope']),
                    'publication' => array_fill_keys($data['publication'] ?? [], true)
                        + array_fill_keys(array_keys($package['modes']), false),
                ];
            }
            DB::table('quote_settings')->where('id', 1)->update([
                'months' => $months, 'revision' => $settings->revision + 1,
                'rules' => json_encode($rules, JSON_THROW_ON_ERROR),
            ]);
        }, 3);
    }

    private function checkGraph(array $rules, array $services): void
    {
        $fixed = array_keys(array_filter($rules, fn ($r) => in_array($r['state'], ['included', 'required'], true)));
        foreach ($rules as $key => $rule) {
            if ($rule['state'] === 'hidden') {
                continue;
            }
            $selected = [];
            $visit = function ($id, $stack = []) use (&$visit, &$selected, $rules) {
                if (isset($stack[$id]) || $rules[$id]['state'] === 'hidden') {
                    self::fail('Existe una dependencia circular o con un servicio incompatible.');
                }
                if (isset($selected[$id])) {
                    return;
                }
                $stack[$id] = true;
                foreach ($rules[$id]['requires'] as $other) {
                    $visit($other, $stack);
                }
                $selected[$id] = true;
            };
            foreach ([$key, ...$fixed] as $id) {
                $visit($id);
            }
            $plans = 0;
            foreach (array_keys($selected) as $id) {
                if ($services[$id]['group'] === 'maintenance') {
                    $plans++;
                }
                if ($plans > 1 || array_intersect($rules[$id]['excludes'], array_keys($selected))) {
                    self::fail('Una dependencia u obligación exige combinar servicios excluyentes.');
                }
            }
        }
    }

    public static function fail(string $message): never
    {
        throw ValidationException::withMessages(['selection' => $message]);
    }
}
