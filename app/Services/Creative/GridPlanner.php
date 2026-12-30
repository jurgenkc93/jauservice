<?php

namespace App\Services\Creative;

use App\Models\Brand;
use App\Services\BrandAiContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final class GridPlanner
{
    public const DIRECTIONS = ['A' => 'Comercial', 'B' => 'Aspiracional', 'C' => 'Demostrativa', 'D' => 'Mixta', 'E' => 'Educativa', 'F' => 'Promocional'];

    public const STRATEGY = ['audience' => 'Público', 'offer' => 'Propuesta de valor', 'strategy' => 'Estrategia',
        'indicator' => 'Indicador', 'cta' => 'Llamado a la acción', 'distribution' => 'Distribución editorial'];

    public static function reference(): array
    {
        return json_decode(file_get_contents(resource_path('creative/mosaico-editorial-v1.json')), true, 16, JSON_THROW_ON_ERROR);
    }

    public static function context(Brand $brand): array
    {
        $flags = $brand->controls();
        $context = [];
        foreach (['strategy', 'copy', 'images', 'visual'] as $purpose) {
            foreach (BrandAiContext::required($purpose, 'local') as $flag) {
                if (! $flags[$flag]) {
                    continue 2;
                }
            }
            $context[$purpose] = app(BrandAiContext::class)->forUser(auth()->user(), $brand, $purpose, 'local');
        }

        return $context;
    }

    public static function strategy(array $input, array $context, array $products): array
    {
        $source = $context['strategy'] ?? [];
        $audiences = $source['audiences'] ?? [];
        $channels = Str::lower(implode(' ', array_column($audiences, 'channels')));
        $advice = collect($source['preferences'] ?? [])->firstWhere('category', 'strategy');
        $distribution = collect($source['preferences'] ?? [])->firstWhere('category', 'social');
        $goal = Str::lower($input['objective']);
        $sales = Str::contains($goal, ['venta', 'vender', 'pedido', 'compr']);
        $social = Str::contains($goal, ['alcance', 'visibilidad', 'conoc']);
        $voice = $context['copy']['voice'] ?? [];
        $formal = Str::contains(Str::lower($voice['address'] ?? ''), 'usted');
        $strategy = [
            'audience' => implode(', ', array_filter(array_column($audiences, 'name'))) ?: 'Personas interesadas en conocer la marca',
            'offer' => $source['general']['value_proposition'] ?? 'Presentar la marca y resolver dudas',
            'strategy' => $advice['description'] ?? ($sales ? 'Mostrar la oferta, aclarar condiciones e invitar a comprar' : 'Despertar interés, demostrar el uso e iniciar conversaciones'),
            'indicator' => $sales ? 'Pedidos confirmados' : ($social ? 'Alcance por publicación' : 'Conversaciones iniciadas'),
            'cta' => $formal ? 'Contáctenos' : ($sales ? 'Consulta cómo comprar' : 'Escríbenos'),
            'distribution' => $distribution['description'] ?? self::reference()['distribucion'],
            'channel' => str_contains($channels, 'facebook') === str_contains($channels, 'instagram') ? 'Ambos' : (str_contains($channels, 'facebook') ? 'Facebook' : 'Instagram'),
            'direction' => self::direction($input['instructions'] ?? '', 'D'),
            'products' => filled($input['subjects'] ?? null) ? [] : array_keys($products),
        ];
        foreach (self::STRATEGY as $key => $label) {
            $strategy[$key] = Str::limit($strategy[$key], $key === 'cta' ? 40 : 500, '');
        }

        return array_replace($strategy, array_filter($input, fn ($v) => $v !== null));
    }

    public static function direction(string $text, string $fallback): string
    {
        $text = Str::lower(Str::ascii($text));
        foreach (['educativ' => 'E', 'promocional' => 'F', 'aspiracional' => 'B', 'demostrativ' => 'C', 'comercial' => 'A', 'mixta' => 'D'] as $word => $value) {
            if (str_contains($text, $word)) {
                return $value;
            }
        }

        return $fallback;
    }

    public static function layout(string $direction, int $i, bool $commercial): array
    {
        $style = $direction === 'D' ? ($commercial ? 'A' : ($i % 2 ? 'B' : 'C')) : (['E' => 'C', 'F' => 'A'][$direction] ?? $direction);

        return ['direction' => $direction, 'style' => $style, 'tone' => ($i + ord($style)) % 3,
            'device' => $style === 'C' ? (intdiv($i, 2) % 2 ? 'teléfono' : 'computadora') : 'ninguno',
            'emphasis' => $style === 'A', 'align' => $style === 'B' ? 'center' : 'left'];
    }

    public static function variantLayout(array $piece, string $concept, int $index): array
    {
        $base = $piece['layout'];
        if ($concept === 'A') {
            return $base;
        }
        if ($concept === 'D') {
            $base['tone'] = ($base['tone'] + 1) % 3;
            $base['detail'] = true;

            return $base;
        }
        $alternatives = array_values(array_diff(['C', 'B', 'A'], [$base['style']]));

        return self::layout($alternatives[$concept === 'B' ? 0 : 1], $index, $piece['show_price']);
    }

    public static function prompt(array $card): string
    {
        $l = $card['layout'];
        $style = ['A' => 'Producto en primer plano', 'B' => 'Escena cotidiana con luz natural', 'C' => 'Demostración de uso en contexto'][$l['style']];
        $style .= ['E' => '. Explicar una acción con una secuencia de gestos', 'F' => '. Presentación de escaparate con foco en la oferta sin cifras ni descuentos'][$l['direction']] ?? '';
        $device = $l['device'] === 'ninguno' ? '' : ' Mostrar '.$l['device'].' sin texto.';

        return 'Fotografía realista vertical 4:5 sin letras, logotipos ni marcas de agua. '.$style.'. '.(! empty($l['detail']) ? 'Encuadre cerrado sobre un detalle. ' : '').
            $card['scene'].'. Ambiente '.['claro', 'oscuro', 'de color complementario'][$l['tone']].'.'.$device.
            ' Dejar espacio libre '.($l['style'] === 'B' ? 'abajo' : 'arriba').' para la composición.';
    }

    public static function brief(Brand $brand, array $strategy, array $grid, array $catalog, array $context): array
    {
        $count = $grid['count'];
        $instructions = trim(($strategy['instructions'] ?? '').' '.($grid['notes'] ?? ''));
        $history = new CreativeHistory($brand, $context);
        $explore = ! empty($grid['explore']);
        $direction = $grid['direction'] ?? 'auto';
        if ($direction === 'auto') {
            $direction = self::direction($instructions, $strategy['direction'] ?? 'D');
            if ($explore) {
                $directions = array_keys(self::DIRECTIONS);
                $direction = $directions[(array_search($history->last ?? $direction, $directions, true) + 1) % count($directions)];
            }
        }
        $products = array_intersect_key($catalog['products'], array_flip($strategy['products'] ?? []));
        $subjects = collect(preg_split('/\R/u', $strategy['subjects'] ?? ''))->map(fn ($s) => trim($s))
            ->filter(fn ($s) => $s !== '')->unique()->values()->all();
        $subjectIndex = 0;
        $supportIndex = 0;
        $start = CarbonImmutable::parse($grid['starts']);
        $days = (int) $start->diffInDays(CarbonImmutable::parse($grid['ends']));
        $reference = self::reference();
        $scenes = $reference['escenas'];
        $hooks = ['¿Qué buscas hoy?', 'Conoce los detalles', 'Mira cómo funciona', '¿Por dónde empezar?', 'Una mirada más cercana', '¿Tienes dudas?',
            'Cuéntanos qué necesitas', '¿Qué te gustaría saber?', 'Del detalle a la práctica',
            'Elige tu próximo paso', 'Descubre las opciones', 'Hablemos de tu idea'];
        $visual = collect($context['images']['preferences'] ?? $context['visual']['preferences'] ?? []);
        $profile = $context['visual']['visual'] ?? [];
        $guidance = collect([$profile['style'] ?? null, $profile['composition'] ?? null])
            ->merge($visual->whereIn('category', ['composition', 'color', 'photography', 'visual'])->reverse()->pluck('description'))
            ->filter()->implode(' ');
        $writing = collect($context['copy']['preferences'] ?? [])->whereIn('category', ['writing', 'communication'])->reverse()->pluck('description')->implode(' ');
        $references = collect($context['visual']['assets'] ?? [])->where('classification', 'reference')->pluck('uuid')->all();
        $dates = $pieces = [];
        $commercialIndex = 0;
        $commercialIds = array_keys(array_filter($products, fn ($p) => $p['display'] !== null));
        $ratio = Str::lower($strategy['distribution'] ?? '');
        for ($i = 0; $i < $count; $i++) {
            $row = intdiv($i, 3);
            $commercial = $i % 3 === $row % min(3, $count - 3 * $row);
            if (Str::contains($ratio, ['dos comerciales', 'dos piezas comerciales', '2 comerciales'])) {
                $commercial = $i % 3 !== $row % 3;
            } elseif (Str::contains($ratio, ['todas comerciales', 'todas con precio'])) {
                $commercial = true;
            }
            if (Str::contains($ratio.' '.Str::lower($instructions), ['sin precio', 'sin comerciales'])) {
                $commercial = false;
            }
            $ids = $commercial && $commercialIds ? $commercialIds : array_keys($products);
            $id = $ids ? $ids[($commercial ? $commercialIndex++ : $row) % count($ids)] : null;
            $product = $products[$id] ?? null;
            // Un nombre editorial nunca aporta un precio ni autoriza afirmaciones comerciales.
            $subject = null;
            if ($subjects && (! $products || (! $commercial && $supportIndex++ % 2 === 0))) {
                $subject = Str::limit($subjects[$subjectIndex++ % count($subjects)], 110, '');
                $product = $id = null;
            }
            $name = $product['name'] ?? $subject ?? $brand->name;
            $goal = $commercial ? 'Comercial' : ($i % 2 ? 'Beneficio' : 'Demostración');
            $offset = $history->stats['grids'] + ($explore ? 1 : 0);
            $layout = self::layout($direction, $i + $offset, $commercial);
            [$moment,$action] = $history->plan($i, $id, $layout, $explore);
            $scene = $scenes[($i + $offset) % count($scenes)].' · '.$name;
            $date = $start->addDays((int) round($i * $days / max(1, $count - 1)))->toDateString();
            $dates[] = $date;
            $word = $history->pick(['INFO', 'DETALLES', 'GUÍA', 'INICIO', 'CONSULTA', 'DUDAS'], $i);
            $headline = $history->pick($hooks, $i);
            $hook = $commercial ? Str::limit($name, 54, '') : $headline;
            $facts = array_filter($product['facts'] ?? [], fn ($v) => filled($v) && mb_strlen($v) <= 90);
            $support = $history->pick($facts ?: ['Conoce las opciones y consulta los detalles.', 'Cuéntanos qué es importante para ti.',
                'Pregunta por una forma de usarlo en tu día a día.', 'Comparte tu idea con nosotros.',
                'Conversa con nosotros antes de elegir.', 'Escríbenos tu pregunta.'], $i);
            $piece = [
                'objetivo' => $goal, 'visual' => $scene, 'date' => $date, 'layout' => $layout,
                'product' => $id, 'product_name'=>$product['name']??null, 'subject' => $subject, 'source_hash' => $product['hash'] ?? null,
                'show_price' => $commercial && $subject === null,
                'titular' => $hook, 'apoyo' => $support, 'palabra' => $word,
                'texto' => $headline.' Conoce '.$name.'. '.$strategy['cta'].' con la palabra '.$word.' para hablar de '.
                    ['tus necesidades', 'las opciones disponibles', 'cómo funciona', 'el primer paso', 'los detalles', 'tus dudas'][intdiv($i, 6) % 6].'.',
                'respuesta_sugerida' => '¿Qué te gustaría conocer sobre '.Str::limit($name, 110).'?',
            ];
            if ($i >= 36) {
                $piece['texto'] .= ' '.['Conversemos.', 'Te leemos.', 'Cuéntanos más.'][intdiv($i, 36) % 3];
            }
            $draft = $piece + ['scene' => $scene, 'goal' => $goal];
            foreach ([$guidance, $writing, $instructions] as $hint) {
                if (filled($hint)) {
                    $draft = CreativeRevision::interpret($draft, $hint, $i);
                }
            }
            $piece['layout'] = $draft['layout'];
            $piece['show_price'] = $draft['show_price'];
            $piece['moment'] = $moment;
            $piece['visual'] = Str::limit($draft['scene'], 230, '').'. '.$action;
            $piece['objetivo'] = $draft['goal'];
            $piece['titular'] = Str::limit($draft['titular'], 54, '');
            if (isset($draft['cta'])) {
                $piece['cta'] = Str::limit($draft['cta'], 40, '');
            }
            $history->record($piece);
            if ($commercial && $product && $direction === 'F') {
                $eligible = collect($catalog['promotions'])->filter(fn ($promo) => $promo->approved_at && $promo->approved_by && $promo->product === $id
                    && $promo->brand_catalog_id === $product['link'] && $promo->source_hash === $product['hash']
                    && $promo->starts_on <= min($date, $catalog['today']) && $promo->ends_on >= max($date, $catalog['today']));
                if ($eligible->count() === 1) {
                    $piece['promotion'] = $eligible->first()->id;
                }
            }
            $pieces[] = $piece;
        }

        return array_replace($strategy, $grid, compact('pieces', 'dates', 'direction'), [
            'grid_name' => $grid['grid_name'] ?? 'Parrilla del '.$grid['starts'],
            'indicator' => $strategy['indicator'] ?? 'Conversaciones iniciadas', 'roles' => 'v2',
            'compare' => $grid['compare'] ?? 'concepts', 'provider' => $grid['provider'] ?? 'openai',
            'text_provider' => $grid['text_provider'] ?? 'gemini', 'diversity' => $history->stats,
            'layers' => ['photo', 'mockup', 'logo', 'titular', 'apoyo', 'price', 'conditions', 'cta'],
            'channel' => $grid['channel'] ?? $strategy['channel'] ?? 'Ambos',
            'context_revision' => $brand->revision, 'art_suggestions' => isset($context['visual']), 'reference' => $reference['id'], 'reference_assets' => $references,
            'preference_ids' => $visual->merge($context['copy']['preferences'] ?? [])->pluck('uuid')->unique()->values()->all(),
        ]);
    }
}
