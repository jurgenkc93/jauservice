<?php

namespace App\Services\Creative;

use App\Models\Brand;
use App\Services\BrandHistory;
use App\Services\QuoteAmount;
use App\Services\QuoteRules;
use App\Services\ServiceCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CommercialValidator
{
    public const CURRENCIES = ['MXN', 'USD', 'EUR', 'CAD', 'GBP', 'COP', 'ARS', 'CLP', 'PEN', 'BRL'];

    public static function links(Brand $brand)
    {
        return DB::table('brand_catalogs as b')->leftJoin('service_catalogs as c', 'c.id', 'b.catalog_id')
            ->leftJoin('business_products as p', 'p.id', 'b.business_product_id')
            ->where('b.brand_id', $brand->id)->where(fn ($q) => $q->whereNotNull('c.id')
            ->orWhere(fn ($p) => $p->where('p.project_id', $brand->project_id)->where('p.user_id', $brand->project->user_id)))
            ->select('b.*', 'c.code', 'c.label', 'p.content', 'p.price_cents')->orderBy('b.id')->get()
            ->each(function ($row) {
                if ($row->business_product_id) {
                    $row->label = json_decode($row->content, true)['name'];
                }
            });
    }

    public static function catalog(Brand $brand): array
    {
        $controls = $brand->controls();
        $today = $brand->today();
        $forbidden = $controls['local'] && $controls['text']
            ? array_values(array_filter(array_map('trim', preg_split('/[,;\r\n]+/u', $brand->profile['voice']['forbidden_words'] ?? ''))))
            : [];
        $empty = ['products' => [], 'promotions' => [], 'today' => $today, 'forbidden' => $forbidden];
        if (! $controls['local'] || ! $controls['commercial']) {
            return $empty;
        }
        $links = self::links($brand);
        if ($links->isEmpty()) {
            return $empty;
        }
        try {
            $public = $links->whereNotNull('catalog_id')->isEmpty() ? [] : app(ServiceCatalog::class)->publicFamilies();
        } catch (\RuntimeException) {
            return $empty;
        }
        $products = [];
        foreach ($links as $link) {
            if ($link->business_product_id) {
                $products['business/'.$link->business_product_id] = ['link' => $link->id, 'currency' => $link->currency,
                    'family' => 'Productos del negocio', 'name' => $link->label, 'price' => QuoteAmount::money($link->price_cents),
                    'term' => null, 'facts' => [], 'exclusions' => [], 'extras' => []];

                continue;
            }
            $family = $public[$link->code] ?? null;
            if (! $family) {
                continue;
            }
            $base = ['link' => $link->id, 'currency' => $link->currency, 'family' => $link->label];
            foreach ($family['packages'] as $key => $package) {
                $services = [];
                foreach ($family['services'] ?? [] as $group => $items) {
                    foreach ($items as $code => $service) {
                        if (QuoteRules::linked($package, $group, $code)) {
                            $services[] = $service['name'].' · '.($service['price'] ?? 'Bajo cotización');
                        }
                    }
                }
                foreach (($package['modes'] ?? []) ?: ['' => $package['price'] ?? null] as $mode => $price) {
                    $id = $link->code.'/package/'.$key.'/'.rawurlencode((string) $mode);
                    $products[$id] = $base + [
                        'name' => $package['name'].($mode !== '' ? ' · '.$mode : ''),
                        'price' => $price, 'term' => $package['term'] ?? null,
                        'facts' => array_merge([$package['result']], $package['scope'], $package['limits']),
                        'exclusions' => $package['exclusions'] ?? [], 'extras' => $services,
                    ];
                }
            }
            foreach ($family['services'] ?? [] as $group => $items) {
                foreach ($items as $key => $service) {
                    $products[$link->code.'/service/'.$group.'/'.$key] = $base + [
                        'name' => $service['name'], 'price' => $service['price'] ?? null,
                        'term' => null, 'facts' => [$service['detail']], 'exclusions' => [], 'extras' => [],
                    ];
                }
            }
        }
        foreach ($products as &$p) {
            $amount = QuoteAmount::parse($p['price']);
            $p['display'] = $amount['kind'] === 'pending' || ($p['currency'] !== 'MXN' && preg_match('/MXN/i', $p['price']))
                ? null : trim(preg_replace('/\bMXN\b/i', '', $p['price'])).' '.$p['currency'];
            $p['hash'] = hash('sha256', json_encode(BrandHistory::canonical($p), JSON_THROW_ON_ERROR));
        }
        unset($p);
        $promotions = DB::table('catalog_promotions')->whereIn('brand_catalog_id', $links->pluck('id'))
            ->whereNull('revoked_at')->get()->keyBy('id')->all();

        return compact('products', 'promotions', 'today', 'forbidden');
    }

    public static function review(array $card, array $catalog, array $brief): array
    {
        $errors = [];
        $id = $card['product'] ?? '';
        $product = $catalog['products'][$id] ?? null;
        $promo = $catalog['promotions'][$card['promotion'] ?? ''] ?? null;
        $date = $card['date'] ?? $brief['ends'] ?? $catalog['today'];
        $price = null;
        $terms = null;
        if ($id && ! $product) {
            $errors[] = 'El producto ya no está disponible para esta marca.';
        }
        if ($product && ($card['source_hash'] ?? '') !== $product['hash']) {
            $errors[] = 'El catálogo cambió. Revisa y guarda la nueva ficha comercial.';
        }
        if (! empty($card['show_price'])) {
            $price = $product['display'] ?? null;
            if (! $price) {
                $errors[] = 'Selecciona una modalidad con precio y moneda verificables.';
            }
        }
        if (! empty($card['promotion'])) {
            if (! $product || ! $promo || ! $promo->approved_by || ! $promo->approved_at ||
                $promo->product !== $id || $promo->brand_catalog_id !== $product['link'] ||
                $promo->source_hash !== $product['hash'] || $promo->starts_on > min($catalog['today'], $date) ||
                $promo->ends_on < max($catalog['today'], $date)) {
                $errors[] = 'Promoción inexistente, sin aprobar o fuera de vigencia.';
            } else {
                $terms = $promo->terms.' · Vigencia '.$promo->starts_on.' al '.$promo->ends_on;
            }
        }

        // Sólo se aceptan cantidades como parte del dato completo, con modalidad y moneda.
        $facts = $product ? array_filter([...$product['facts'], $product['term']]) : [];
        $approved = array_filter([$product['name'] ?? null, $product['display'] ?? null, $terms, ...$facts]);
        usort($approved, fn ($a, $b) => strlen($b) <=> strlen($a));
        $copy = implode("\n", [$card['titular'], $card['apoyo'], $card['texto'], $card['palabra'],
            $card['respuesta_sugerida'], $card['cta'] ?? $brief['cta']]);
        $residual = $copy;
        foreach ($approved as $fact) {
            $residual = preg_replace('~(?<![\pL\d$.,])'.preg_quote($fact, '~').'(?![\pL\d]|[.,]\d)~iu', ' ', $residual);
        }
        if (preg_match('/\d|[$€%]|\b(?:mxn|usd|eur|ofertas?|promoci[oó]n(?:es)?|promos?|descuentos?|rebajas?|gratis|gratuit[oa]s?|sin costo|regalos?|mensual(?:idad)?(?:es)?|pago único|anual(?:es)?|por mes|por año|dos por uno|mitad de precio|garantiz\w*|garantía|incluy[eoa]n?|incluid[oa]s?|ilimitad\w*|entrega en|en horas|en \w+ días|paquete|plan|express)\b/iu', $residual)) {
            $errors[] = 'Hay cifras o afirmaciones sin respaldo. Usa los datos exactos y la capa de promoción autorizada.';
        }
        foreach ($catalog['products'] as $key => $other) {
            if ($key !== $id && mb_strlen($other['name']) >= 5 && Str::contains(mb_strtolower($residual), mb_strtolower($other['name']))) {
                $errors[] = 'Revisa la referencia al producto '.$other['name'].'.';
            }
        }
        if (preg_match('/galer[ií]a/iu', $residual) && ! preg_match('/galer[ií]a/iu', implode(' ', $facts))) {
            $errors[] = 'La galería no consta en el alcance autorizado.';
        }
        $scope = $product ? [$product['name'] => array_filter([
            'Precio' => $product['display'] ?? 'Por confirmar', 'Plazo' => $product['term'],
            'Alcance' => $product['facts'], 'Exclusiones' => $product['exclusions'],
            'Servicios adicionales' => $product['extras'], 'Promoción' => $terms, 'Referencia' => $product['hash'],
        ])] : [];

        return compact('errors','scope','price','terms');
    }
}
