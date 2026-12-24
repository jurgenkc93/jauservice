<?php

namespace App\Services;

final class QuoteAmount
{
    public const PERIODS = [
        'once' => 'Inversión inicial', 'monthly' => 'Mensual', 'annual' => 'Anual',
        'weekly' => 'Semanal', 'bimonthly' => 'Bimestral', 'quarterly' => 'Trimestral',
        'semiannual' => 'Semestral', 'event' => 'Por intervención', 'phase' => 'Por fase',
    ];

    public static function cents(string $value): int
    {
        [$whole, $part] = array_pad(explode('.', str_replace(',', '', $value)), 2, '');

        return (int) $whole * 100 + (int) str_pad($part, 2, '0');
    }

    // The catalog contains display strings. Only recognize complete, unambiguous prices.
    public static function parse(?string $price, string $override = 'auto'): array
    {
        $value = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $price ?? '')));
        $period = 'once';
        foreach ([
            'monthly' => 'mes|mensual', 'annual' => 'año|anual|anualidad',
            'weekly' => 'semana|semanal', 'bimonthly' => 'bimestre|bimestral',
            'quarterly' => 'trimestre|trimestral', 'semiannual' => 'semestre|semestral',
            'event' => 'intervención', 'phase' => 'fase',
        ] as $key => $pattern) {
            if (preg_match('~(?:\s*(?:/|por |al )\s*|\s+)(?:'.$pattern.')$~u', $value, $match)) {
                $period = $key;
                $value = trim(substr($value, 0, -strlen($match[0])));
                break;
            }
        }
        if ($override !== 'auto') {
            $period = $override;
        }
        $min = $max = null;
        $kind = 'pending';
        $amount = '((?:\d{1,3}(?:,\d{3}){1,2}|\d{1,9})(?:\.\d{1,2})?)';
        if (in_array($value, ['gratis', 'sin costo'], true)) {
            $min = $max = 0;
            $kind = 'fixed';
        } elseif (preg_match('~^(desde\s+)?\$?\s*'.$amount.'(?:\s*(?:–|—|-|a)\s*\$?\s*'.$amount.')?(?:\s*mxn)?$~uD', $value, $parts)) {
            $min = self::cents($parts[2]);
            $max = isset($parts[3]) ? self::cents($parts[3]) : ($parts[1] ? null : $min);
            $kind = $max === null ? 'from' : ($max === $min ? 'fixed' : 'range');
            if (($max !== null && $max < $min) || ($parts[1] && isset($parts[3]))) {
                $min = $max = null;
                $kind = 'pending';
            }
        }

        return compact('kind', 'min', 'max', 'period');
    }

    public static function money(int $cents): string
    {
        return ($cents < 0 ? '−' : '').'$'.number_format(abs($cents) / 100, 2);
    }

    public static function format(?int $min, ?int $max, bool $pending = false): string
    {
        if ($min === null || ($pending && $min === 0 && $max === 0)) {
            return 'Pendiente de cotización';
        }
        $text = match (true) {
            $max === null => 'Desde '.self::money($min),
            $min !== $max => self::money($min).' – '.self::money($max),
            $min === 0 => 'Sin costo',
            default => self::money($min),
        };

        return $text.($pending ? ' + pendiente' : '');
    }
}
