<?php

namespace App\Services;

final class QuoteCalculator
{
    public function calculate(array $catalog, array $input): array
    {
        $id = $input['package'];
        $package = $catalog['packages'][$id] ?? null;
        $family = $catalog['families'][$input['family']] ?? null;
        $mode = $package['modes'][$input['mode']] ?? null;
        if (! $package || ! $family || ! $mode || $input['family'] !== $package['family']) {
            QuoteRules::fail('Revisa la categoría, el paquete y su modalidad. El catálogo pudo cambiar.');
        }
        $services = $package['services'];
        $active = [];
        $included = [];
        $published = $mode['published'] || ! empty($input['external']);
        $needsSite = false;
        foreach ($services as $key => $service) {
            if ($service['state'] === 'included' || ($service['publication'] && $mode['published'])) {
                $included[$key] = $service['name'].' · '.$service['detail'];
                $active[$key] = 1;
                $published = $published || $service['publication'];
            } elseif ($service['state'] === 'required') {
                $active[$key] = 1;
            }
            $needsSite = $needsSite || $service['needsSite'];
        }
        if (! empty($input['external']) && (! $needsSite || $mode['published'])) {
            QuoteRules::fail('La confirmación de publicación externa no corresponde a esta modalidad.');
        }
        foreach ($input['services'] as $row) {
            $key = $row['id'];
            $service = $services[$key] ?? null;
            $quantity = (int) $row['quantity'];
            if (! $service || isset($active[$key]) || $service['state'] !== 'optional') {
                QuoteRules::fail('El servicio no es compatible, ya está incluido o se seleccionó dos veces.');
            }
            if ($quantity < 1 || $quantity > 999 || (! $service['multiple'] && $quantity !== 1)) {
                QuoteRules::fail('Cantidad no permitida para '.$service['name'].'.');
            }
            $active[$key] = $quantity;
        }
        foreach ($active as $key => $quantity) {
            if ($services[$key]['publication']) {
                if (! empty($input['external'])) {
                    QuoteRules::fail('La publicación externa y la publicación contratada no se pueden combinar.');
                }
                $published = true;
            }
        }
        $plans = 0;
        foreach ($active as $key => $quantity) {
            $service = $services[$key];
            if ($service['needsSite'] && ! $published) {
                QuoteRules::fail('Para '.$service['name'].' se requiere un sitio publicado o por publicar.');
            }
            if ($service['group'] === 'maintenance' && ++$plans > 1) {
                QuoteRules::fail('Elige un solo plan de mantenimiento u hospedaje.');
            }
            foreach ($service['requires'] as $other) {
                if (! isset($active[$other])) {
                    QuoteRules::fail($service['name'].' requiere '.($services[$other]['name'] ?? 'un servicio no disponible').'.');
                }
            }
            if (array_intersect($service['excludes'], array_keys($active))) {
                QuoteRules::fail('La selección incluye servicios incompatibles con '.$service['name'].'.');
            }
        }

        $title = $package['name'].($mode['name'] !== '' ? ' · '.$mode['name'] : '');
        $base = QuoteAmount::parse($mode['price']);
        $lines = [$this->line($id, $title, $mode['price'], $base, 1, $package['priceLabel'])];
        $terms = array_filter([$package['scope'], $package['term'] ? 'Plazo estimado · '.$package['term'] : null,
            $package['modeDetail'], ...array_values($family['notes'])]);
        if ($mode['published']) {
            $terms[] = 'La modalidad cubre la publicación inicial.';
        }
        if (! empty($input['external'])) {
            $terms[] = 'El cliente confirma que el sitio está publicado o se publicará por su cuenta.';
        }
        foreach ($included as $item) {
            $terms[] = 'Incluido sin cargo adicional · '.$item;
        }
        foreach (array_keys($active) as $key) {
            foreach ($services[$key]['requires'] as $dependency) {
                $terms[] = $services[$key]['name'].' requiere '.$services[$dependency]['name'].'.';
            }
        }
        if ($input['family'] === 'sitios') {
            $terms[] = 'La conexión enlaza un dominio existente. La gestión del dominio es independiente. La adquisición o renovación se paga al registrador. Estos últimos costos no se incluyen en la conexión ni en el hospedaje.';
        }
        $estimate = $package['undefinedScope'] || $base['kind'] !== 'fixed';
        if ($package['undefinedScope']) {
            $terms[] = 'Alcance por definir antes de contratar.';
        }
        if (isset($input['diagnostic'])) {
            $credit = QuoteAmount::cents((string) $input['diagnostic']);
            $rate = $catalog['creditRange'];
            if (! $package['development'] || ! $rate || ! $credit || $base['min'] === null
                || $credit < $rate['min'] || $credit > $rate['max'] || $credit > $base['min'] || $base['period'] !== 'once') {
                QuoteRules::fail('El importe del diagnóstico debe estar dentro del rango vigente y aplicarse solo al desarrollo.');
            }
            $terms[] = 'El importe declarado del diagnóstico ya pagado se acredita una vez contra el desarrollo. Sujeto a comprobación.';
            $lines[] = $this->line('credit', 'Diagnóstico pagado · abono', null,
                ['kind' => 'fixed', 'min' => -$credit, 'max' => -$credit, 'period' => 'once'], 1, null);
            $estimate = true;
        }
        foreach ($services as $key => $service) {
            if (! isset($active[$key]) || isset($included[$key])) {
                continue;
            }
            $price = QuoteAmount::parse($service['price'], $service['period']);
            $estimate = $estimate || $price['kind'] !== 'fixed';
            $label = $service['group'] === 'extras' ? '' : $service['label'].' · ';
            $lines[] = $this->line($key, $label.$service['name'], $service['price'], $price, $active[$key], $service['detail']);
        }
        $totals = [];
        foreach (QuoteAmount::PERIODS as $period => $label) {
            $items = array_filter($lines, fn ($line) => $line['period'] === $period);
            if (! $items) {
                continue;
            }
            $known = array_filter($items, fn ($line) => $line['min'] !== null);
            $pending = count($known) < count($items);
            $min = $known ? array_sum(array_column($known, 'min')) : null;
            $max = ! $known || in_array(null, array_column($known, 'max'), true) ? null : array_sum(array_column($known, 'max'));
            $text = QuoteAmount::format($min, $max, $pending);
            $totals[$period] = compact('label', 'min', 'max', 'pending', 'text');
        }
        $terms[] = $estimate ? 'Estimación automática en MXN. Los importes pendientes requieren confirmación y quedan fuera de las sumas. No implica contratación.'
            : 'Cotización formal en MXN. La aceptación corresponde al alcance y a los importes indicados.';
        $terms = array_values($terms);
        $result = [
            'family' => $family['name'], 'title' => $title, 'estimate' => $estimate,
            'kind' => $estimate ? 'Estimación automática' : 'Cotización formal',
            'lines' => $lines, 'totals' => $totals, 'terms' => $terms,
            'months' => $catalog['months'], 'contact' => config('catalog.whatsapp'),
        ];
        $result['fingerprint'] = hash('sha256', json_encode([$input, $result, $catalog['revision']], JSON_THROW_ON_ERROR));

        return $result;
    }

    private function line(string $id, string $name, ?string $price, array $amount, int $quantity, ?string $detail): array
    {
        $min = $amount['min'] === null ? null : $amount['min'] * $quantity;
        $max = $amount['max'] === null ? null : $amount['max'] * $quantity;

        return compact('id', 'name', 'price', 'quantity', 'min', 'max', 'detail') + [
            'period' => $amount['period'], 'label' => QuoteAmount::PERIODS[$amount['period']],
            'unit' => QuoteAmount::format($amount['min'], $amount['max']),
            'text' => QuoteAmount::format($min, $max), 'kind' => $amount['kind'],
        ];
    }
}
