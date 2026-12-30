<?php

namespace App\Services\Creative;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use App\Services\BrandHistory;
use App\Services\BrandProjection;
use Illuminate\Support\Str;

final class ArtDirection
{
    public const AUTHORITY = ['policy', 'identity', 'catalog', 'strategy', 'master', 'post', 'slide', 'variant', 'instruction'];

    public const ROLES = ['Estratega' => 'strategy', 'Director creativo' => 'master', 'Community Manager' => 'copy',
        'Generador visual' => 'render', 'Motor de composición' => 'layers', 'Analista' => 'review', 'Supervisor creativo' => 'check', 'Usuario' => 'approve'];

    private static function preferences(Brand $brand): array
    {
        $controls = $brand->controls();
        if (! $controls['visual'] || ! $controls['local']) {
            return [];
        }

        return collect(BrandProjection::preferences($brand, 'images', $controls, $brand->today()))
            ->whereIn('category', ['composition', 'photography', 'restrictions', 'visual'])
            ->pluck('description', 'uuid')->all();
    }

    public static function master(Brand $brand, array $brief, array $context = []): array
    {
        $controls = $brand->controls();
        $visual = $controls['local'] && $controls['visual'] ? ($brand->profile['visual'] ?? []) : [];
        $rulesById = self::preferences($brand);
        $preferences = implode(' ', $rulesById);
        $references = collect($context['visual']['assets'] ?? [])->where('classification', 'reference')->pluck('sha256', 'uuid')->all();
        $restrictions = trim(($visual['visual_restrictions'] ?? '').' '.($visual['composition'] ?? '').' '.$preferences);
        $rules = Str::lower(Str::ascii($restrictions));
        $fonts = array_values(array_filter(array_column($visual['fonts'] ?? [], 'family'), fn ($font) => preg_match('/^[\pL0-9 -]{1,64}$/uD', $font)));
        $onlyTemplate = Str::contains($rules, ['solo plantilla', 'unicamente plantilla', 'sin fotografias']);
        $modes = $onlyTemplate ? ['template'] : (str_contains($rules, 'solo hibrida') ? ['hybrid'] : array_keys(Composition::MODES));
        $palette = Studio::palette($brand);
        $concept = $brief['strategy'] ?? $brief['offer'] ?? $brief['objective'];

        return ['schema' => 1, 'version' => 1, 'approved' => null, 'authority' => self::AUTHORITY,
            'identity' => $brand->revision, 'brand' => $brand->name, 'campaign' => $brief['name'], 'strategy' => $brief['revision'] ?? 1,
            'concept' => $concept, 'objective' => $brief['objective'], 'art' => GridPlanner::DIRECTIONS[$brief['direction'] ?? 'D'],
            'photo' => $visual['style'] ?? 'Fotografía comercial realista, profundidad moderada y materiales naturales',
            'palette' => array_values(array_unique([...$palette, '#ffffff', '#000000'])),
            'lighting' => 'Alternar luz lateral natural, cálida y de estudio', 'fonts' => $fonts ?: ['DM', 'Fraunces'],
            'people' => Str::contains($rules, ['sin personas', 'prohibido mostrar personas']) ? 'Sin personas' : 'Personas naturales en su contexto de trabajo',
            'products' => 'Respetar el producto elegido y sus proporciones', 'mockups' => 'Dispositivos reales integrados, una sola representación',
            'composition' => 'Foco libre de texto. Márgenes coherentes. Logotipo original sin deformación',
            'distribution' => $brief['distribution'] ?? 'Respetar el plan comercial de la campaña',
            'rhythm' => 'Alternar foco, densidad, luz y función narrativa entre vecinos',
            'references' => ['hashes' => $references, 'mosaic' => $brief['reference'] ?? GridPlanner::reference()['id'], 'assets' => array_keys($references),
                'preferences' => array_keys($rulesById)],
            'required' => ['Identidad autorizada', 'Condiciones verificadas', 'Revisión humana'],
            'forbidden' => 'Sin precios inventados, marcas de agua ni logotipos sintéticos. '.$restrictions,
            'variation' => ['luz', 'perspectiva', 'encuadre', 'distribución local'],
            'continuity' => 'Mantener concepto, objetivo, oferta e identidad en todas las láminas',
            'acceptance' => 'Legibilidad, contraste, original visible y verificación humana de producto y textos',
            'visual_hash' => hash('sha256', json_encode(BrandHistory::canonical([$visual, $rulesById]), JSON_THROW_ON_ERROR)),
            'image_allowed' => ! Str::contains($rules, ['sin fotografias', 'prohibido generar imagenes']),
            'mode' => $onlyTemplate || (str_contains($rules, 'preferir plantilla') && in_array('template', $modes, true)) ? 'template' : 'hybrid',
            'allowed_modes' => $modes, 'offset' => ($brief['diversity']['grids'] ?? 0) * 5];
    }

    public static function initialize(Brand $brand, array $brief, array $context = []): array
    {
        $brief['master'] = self::master($brand, $brief, $context);
        $cards = Studio::cards($brief);
        $order = array_values(array_unique(array_map(fn ($s) => substr($s, 0, -1), array_keys($cards))));
        $remaining = [];
        $last = null;
        foreach ($cards as $slot => $card) {
            $index = array_search(substr($slot, 0, -1), $order, true);
            $design = Composition::make($brief['master'], $card, $index);
            if (str_ends_with($slot, 'A')) {
                if (! $remaining) {
                    $remaining = array_keys(Composition::STYLES);
                }
                $choices = [$design['preset'], ...$remaining];
                if (! empty($card['show_price'])) {
                    array_unshift($choices, 'price_focus');
                } elseif (($card['layout']['device'] ?? 'ninguno') !== 'ninguno') {
                    array_unshift($choices, 'device_showcase');
                } elseif ($card['goal'] === 'Beneficio') {
                    array_unshift($choices, 'lifestyle');
                } elseif (! empty($card['product'])) {
                    array_unshift($choices, 'product_showcase');
                }
                foreach ($choices as $candidate) {
                    if ($candidate === $last || ! in_array($candidate, $remaining, true) ||
                        ($candidate === 'price_focus' && empty($card['show_price']))) {
                        continue;
                    }
                    $design['preset'] = $candidate;
                    break;
                }
                $remaining = array_values(array_diff($remaining, [$design['preset']]));
                if ($remaining === ['price_focus'] && empty($card['show_price'])) {
                    $remaining = [];
                }
                $last = $design['preset'];
            } elseif (($brief['compare'] ?? '') === 'providers') {
                $design = $cards[substr($slot, 0, -1).'A']['composition'];
            } else {
                $design['preset'] = array_keys(Composition::STYLES)[($index + ord(substr($slot, -1)) - 64) % 12];
            }
            $card['composition'] = $design;
            $cards[$slot] = self::direct($brief, $cards, $order, $slot, $card);
        }

        return compact('brief', 'cards');
    }

    public static function direct(array $brief, array $cards, array $order, string $slot, array $card): array
    {
        $master = $brief['master'];
        $index = array_search(substr($slot, 0, -1), $order, true);
        $feed = Studio::feed($order, $cards);
        $neighbors = [];
        foreach ([$index - 1, $index + 1] as $n) {
            if (isset($order[$n])) {
                $neighbors[] = $order[$n].' · '.$cards[$feed[$order[$n]]]['goal'];
            }
        }
        $card['composition'] ??= Composition::make($master, $card, $index);
        $card['intent'] = ['schema' => 1, 'version' => ($card['intent']['version'] ?? 0) + 1, 'master' => $master['version'],
            'position' => $index + 1, 'concept' => $master['concept'], 'goal' => $card['goal'], 'message' => $card['apoyo'],
            'product' => $card['product'] ?? $card['subject'] ?? null, 'adjacent' => $neighbors,
            'slide' => ['index' => 1, 'inherits' => 'post'], 'preserve' => $master['continuity'], 'vary' => $master['variation'],
            'contribution' => $card['scene'], 'restrictions' => $master['forbidden']];
        $card['prompt'] = self::prompt($brief, $card);

        return $card;
    }

    public static function prompt(array $brief, array $card): string
    {
        $master = $brief['master'];
        $intent = $card['intent'];
        $design = $card['composition'];
        $preset = $design['preset'];
        $focus = match ($preset) {
            'editorial_right' => 'protagonista a la izquierda, espacio limpio a la derecha',
            'editorial_left','price_focus' => 'protagonista a la derecha, espacio limpio a la izquierda',
            'hero_top','lifestyle' => 'protagonista en la mitad superior, espacio limpio inferior',
            default => 'punto focal en el tercio inferior derecho, aire limpio arriba a la izquierda',
        };
        $i = $intent['position'] - 1;
        $tone = $card['layout']['tone'] ?? ($i % 3);
        $light = ['luz suave de ventana', 'luz cálida lateral con sombras profundas', 'acentos de color ambiental complementario'][$tone];
        $angle = ['perspectiva de tres cuartos', 'plano cercano a la altura de los ojos', 'vista cenital oblicua', 'plano abierto con profundidad'][$i % 4];
        $mood = ['confianza', 'cercanía', 'curiosidad', 'satisfacción'][$i % 4];
        $device = $card['layout']['device'] ?? 'ninguno';
        $scene = $master['people'] === 'Sin personas' ? 'Bodegón del producto en el negocio, sin personas' : $card['scene'];
        if ($master['approved'] && ! str_starts_with($master['lighting'], 'Alternar')) {
            $light = $master['lighting'];
        }
        $base = $master['people'] === 'Sin personas' ? 'Sin personas' : $master['art'];
        $format = ['portrait' => '4:5', 'square' => '1:1', 'story' => '9:16'][$design['format']];
        $details = [
            "Anuncio vertical con zona segura $format. ".$master['photo'].'.',
            'Marca '.$master['brand'].'. Campaña '.$master['campaign'].'. Concepto '.$master['concept'].'.',
            'Objetivo '.$master['objective'].'. Tema '.($card['product_name'] ?? $card['subject'] ?? $master['brand']).'. Público '.($brief['audience'] ?? 'de la marca').'. Oferta '.($brief['offer'] ?? 'de la campaña').'.',
            'Dirección '.$master['art'].'. '.$master['lighting'].'. '.$master['people'].'. '.$master['products'].'.',
            'Pieza '.$intent['position'].' · '.$intent['goal'].'. Aporta '.$intent['message'].'. Vecinas '.(implode(' y ', $intent['adjacent']) ?: 'pieza única').'.',
            "Escena $scene. Emoción de $mood, $angle, $light. $base. ".Composition::STYLES[$preset].", $focus.",
            'Paleta '.implode(' ', array_map(fn ($hex) => implode(',', sscanf($hex, '#%02x%02x%02x')), array_slice($master['palette'], 0, 3))).' en RGB.',
            $device !== 'ninguno' ? "Integrar un solo dispositivo real ($device) en perspectiva natural. Pantalla visible con interfaz visual coherente con el negocio." : 'Usar objetos físicos propios de la escena.',
            'Referencia editorial de doce piezas. '.$master['mockups'].'. '.(count($master['references']['assets']) ? 'Seguir el tratamiento visual aprobado de la marca.' : ''),
            'Variación '.($card['concept'] ?? 'A').' · '.(! empty($card['layout']['detail']) ? 'énfasis en un detalle' : 'contexto completo').'.',
            'Sin duplicar productos o dispositivos. Sin interfaces ilegibles. '.$master['forbidden'],
            $design['mode'] === 'generative' ? 'Crear el anuncio completo con jerarquía tipográfica. Reproducir literalmente el titular «'.$card['titular'].'» y apoyo «'.$card['apoyo'].'». Reservar logo, CTA, precios y condiciones para montaje local.' : 'Sin letras, textos publicitarios, precios ni logotipos. Reservar espacio para la composición posterior.',
        ];

        return implode(' ', $details);
    }

    public static function checkInstruction(array $master, string $note): void
    {
        $text = Str::lower(Str::ascii($note));
        Dispatch::check(! preg_match('/(ignora|omite|anula|saltate|sustituye|cambia|elimina|quita).{0,32}(reglas|restricciones|politica|brief|marca|logotipo|campana|objetivo|producto|condiciones|concepto rector)|(?:precio|descuento|promocion).{0,20}[\d$%]/', $text)
            && ! ($master['people'] === 'Sin personas' && Str::contains($text, ['persona', 'mujer', 'hombre', 'protagonista'])),
            'Esta instrucción contradice la dirección o la oferta. Revisa el brief maestro o actualiza el catálogo autorizado.');
    }

    public static function prepare(Brand $brand, CreativeCampaign $grid, array $slots): void
    {
        $brief = $grid->brief;
        if (! isset($brief['master'])) {
            Dispatch::check(! BatchQueue::jobs($grid)->whereIn('state', BatchQueue::LIVE)->exists(), 'Espera a que termine la selección anterior antes de actualizar la dirección.');
            $brief['master'] = self::master($brand, $brief);
            $grid->brief = $brief;
        }
        $cards = $grid->cards;
        $order = $grid->order();
        foreach ($slots as $slot) {
            $card = $cards[$slot];
            if (isset($card['intent'])) {
                Dispatch::check($card['intent']['master'] === $brief['master']['version'], 'Adopta la nueva dirección antes de generar esta pieza.');
            }
            $fresh = self::direct($brief, $cards, $order, $slot, $card);
            if (empty($card['intent']) || $fresh['intent']['adjacent'] !== $card['intent']['adjacent'] || $fresh['intent']['position'] !== $card['intent']['position']) {
                $cards[$slot] = $fresh;
            }
        }
        $grid->cards = $cards;
    }

    public static function validate(Brand $brand, CreativeCampaign $grid, array $card, string $kind): void
    {
        $master = $grid->brief['master'] ?? null;
        if (! $master) {
            return;
        }
        $intent = $card['intent'] ?? [];
        Dispatch::check(($intent['master'] ?? 0) === $master['version'] && $intent['concept'] === $master['concept']
            && $intent['goal'] === $card['goal'] && $intent['product'] === ($card['product'] ?? $card['subject'] ?? null),
            'La pieza requiere revisión. Sincroniza su dirección con el brief maestro.');
        $design = $card['composition'];
        Dispatch::check(in_array($design['font'], $master['fonts'], true) && in_array($design['mode'], $master['allowed_modes'], true), 'Revisa la tipografía o modalidad autorizada.');
        if ($kind === 'image' || $kind === 'approval') {
            if ($kind === 'image') {
                Dispatch::check($master['image_allowed'], 'La marca restringe la generación fotográfica. Revisa sus políticas.');
            }
            Dispatch::check(! array_diff(array_column($design['layers'], 'color'), $master['palette']), 'Revisa los colores de la pieza con la paleta vigente.');
            $controls = $brand->controls();
            $current = $controls['visual'] && $controls['local'] ? ($brand->profile['visual'] ?? []) : [];
            Dispatch::check($master['visual_hash'] === hash('sha256', json_encode(BrandHistory::canonical([$current, self::preferences($brand)]), JSON_THROW_ON_ERROR)),
                'La identidad visual cambió. Solicita «Actualizar» en el brief maestro y revisa la dirección.');
            foreach ($master['references']['hashes'] ?? [] as $uuid => $hash) {
                $asset = $brand->assets()->whereUuid($uuid)->first();
                Dispatch::check($asset && $asset->sha256 === $hash && $asset->permits('local', $controls, $brand->today()) && $asset->available(true),
                    'Una referencia visual ha cambiado o vencido. Actualiza la dirección de la parrilla.');
            }
        }
        if ($kind === 'image') {
            Dispatch::check($card['prompt'] === self::prompt($grid->brief, $card), 'Revisa el prompt de la pieza antes de enviar.');
        }
        if (! empty($card['product']) || ! empty($card['promotion']) || $design['mode'] === 'generative') {
            $facts = CommercialValidator::review($card, CommercialValidator::catalog($brand), $grid->brief);
            Dispatch::check(! $facts['errors'], 'Verifica producto, vigencia y condiciones en el catálogo antes de generar.');
        }
    }

    public static function supervise(array $master, array $cards, array $feed): array
    {
        $previous = null;
        $prompts = $scenes = $result = [];
        foreach (array_values($feed) as $i => $slot) {
            $card = $cards[$slot];
            $intent = $card['intent'] ?? [];
            $design = $card['composition'];
            $alerts = [];
            if (($intent['master'] ?? 0) !== $master['version'] || ($intent['concept'] ?? null) !== $master['concept']) {
                $alerts[] = 'Dirección anterior. Revisa antes de generar.';
            }
            if (($intent['position'] ?? $i + 1) !== $i + 1) {
                $alerts[] = 'La posición cambió. Se actualizarán las vecinas al preparar la generación.';
            }
            if ($previous && $previous['composition']['preset'] === $design['preset']) {
                $alerts[] = 'Misma composición que la pieza anterior.';
            }
            if ($previous && ($previous['layout']['tone'] ?? -1) === ($card['layout']['tone'] ?? -2) && $previous['goal'] === $card['goal']) {
                $alerts[] = 'Dos piezas con la misma intención y ambiente.';
            }
            if (isset($prompts[$card['prompt']]) || isset($scenes[$card['scene']])) {
                $alerts[] = 'Repetición de escena o prompt.';
            }
            if (! in_array($design['font'], $master['fonts'], true) || array_diff(array_column($design['layers'], 'color'), $master['palette'])) {
                $alerts[] = 'Revisa la identidad tipográfica y cromática.';
            }
            if (isset($card['original']['trace']['master']) && $card['original']['trace']['master'] !== $master['version']) {
                $alerts[] = 'Fotografía de una dirección anterior. Verifica su compatibilidad.';
            }
            if ($alerts) {
                $result[$slot] = $alerts;
            }
            $prompts[$card['prompt']] = $scenes[$card['scene']] = true;
            $previous = $card;
        }

        return $result;
    }

    public static function trace(Brand $brand, CreativeCampaign $grid, array $card, array $line, string $kind): array
    {
        $master = $grid->brief['master'] ?? [];

        return ['schema' => 1, 'identity' => $brand->revision, 'campaign' => $grid->marketingCampaign?->uuid,
            'strategy' => $master['strategy'] ?? 1, 'master' => $master['version'] ?? 0, 'intent' => $card['intent'] ?? null,
            'prompt' => Dispatch::prompt($grid->brief,$card,$kind), 'prompt_hash' => $line['prompt_hash'],
            'references' => $master['references'] ?? [], 'model' => $line['model'], 'provider' => $line['provider'],
            'composition' => $card['composition'] ?? null, 'estimated' => $line['cents'], 'kind' => $kind, 'version' => $card['version'] + 1];
    }
}
