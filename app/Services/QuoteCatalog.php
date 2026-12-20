<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

final class QuoteCatalog
{
    public function __construct(private ServiceCatalog $catalog) {}

    public function options(): array
    {
        $options = [];
        foreach ($this->catalog->read()['families'] as $family => $data) {
            foreach ($data['packages'] as $key => $package) {
                $base = $family.'/'.$key;
                $extras = [];
                foreach ($data['services'] as $group => $services) {
                    foreach ($services as $code => $service) {
                        if ($group === 'setup' && ($code !== ($package['setup'] ?? null) || empty($service['price']))) {
                            continue;
                        }
                        if ($group === 'maintenance' && !in_array($code, $package['maintenance'] ?? [], true)) {
                            continue;
                        }
                        if ($base === 'sitios/landing' && $code === 'formulario') {
                            continue;
                        }
                        $prefix = match ($group) {
                            'setup' => $data['setupLabel'].' · ',
                            'maintenance' => in_array($service['name'], ['Hospedaje gestionado', 'Mantenimiento'], true)
                                ? '' : 'Mantenimiento · ',
                            default => '',
                        };
                        $extras[$base.'/'.$group.'/'.$code] = [
                            'name' => $prefix.$service['name'], 'price' => $service['price'] ?? 'Bajo cotización',
                            'group' => $group, 'detail' => $service['detail'],
                        ];
                    }
                }
                foreach ($package['modes'] ?? ['' => $package['price']] as $mode => $price) {
                    $id = $base.($mode === '' ? '' : '/modo/'.rawurlencode($mode));
                    $options[$id] = [
                        'family' => $data['label'], 'name' => $package['name'].($mode === '' ? '' : ' · '.$mode),
                        'price' => $price, 'services' => $extras,
                        'scope' => implode("\n", array_filter([
                            $package['result'], ...$package['limits'], ...$package['scope'],
                            empty($package['exclusions']) ? null : "Exclusiones\n".implode("\n", $package['exclusions']),
                        ])),
                    ];
                }
            }
        }

        return $options;
    }

    public function lines(array $input, array $previous): array
    {
        $options = $this->options();
        $old = array_column($previous, null, 'source');
        $lines = [];
        $package = null;
        $seen = [];
        $hasMaintenance = false;
        foreach ($input as $index => $item) {
            $source = $item['source'] ?? '';
            $name = $item['name'];
            if ($source !== '') {
                $isPackage = $index === 0 && (isset($options[$source]) || ($old[$source]['package'] ?? false));
                if ($isPackage) {
                    $package = $source;
                    if ($item['period'] !== 'once') {
                        throw ValidationException::withMessages(['items' => 'El paquete se cobra una sola vez.']);
                    }
                } elseif (str_contains($source, '/maintenance/')) {
                    if ($hasMaintenance) {
                        throw ValidationException::withMessages(['items' => 'Selecciona un solo plan de mantenimiento.']);
                    }
                    $hasMaintenance = true;
                }
                $current = $isPackage ? $options[$source] ?? null : ($options[$package]['services'][$source] ?? null);
                $historical = ($isPackage || ($package && $package === ($previous[0]['source'] ?? null)))
                    ? ($old[$source] ?? null) : null;
                if (isset($seen[$source]) || (!$current && !$historical)) {
                    throw ValidationException::withMessages(['items' => 'Revisa el paquete y sus servicios. Puede haber cambios en el catálogo.']);
                }
                $seen[$source] = true;
                $name = $historical['name'] ?? $current['name'];
            }

            [$whole, $fraction] = array_pad(explode('.', (string) $item['amount']), 2, '');
            $lines[] = [
                'name' => $name, 'source' => $source, 'package' => $source === $package,
                'period' => $item['period'], 'cents' => (int) $whole * 100 + (int) str_pad($fraction, 2, '0'),
            ];
        }

        return $lines;
    }
}
