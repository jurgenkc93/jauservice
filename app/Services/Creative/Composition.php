<?php

namespace App\Services\Creative;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class Composition
{
    public const STYLES = [
        'full_bleed' => 'Fotografía completa', 'editorial_left' => 'Editorial izquierda', 'editorial_right' => 'Editorial derecha',
        'hero_bottom' => 'Titular superior', 'hero_top' => 'Información inferior', 'price_focus' => 'Precio destacado',
        'product_showcase' => 'Producto', 'lifestyle' => 'Vida cotidiana', 'device_showcase' => 'Dispositivo real',
        'minimal' => 'Minimalista', 'dark_premium' => 'Oscura elegante', 'light_commercial' => 'Comercial luminosa',
    ];

    public const MODES = ['template' => 'Plantilla', 'hybrid' => 'Híbrida', 'generative' => 'Creativa completa'];

    public const LAYERS = ['base' => 'Base', 'photo' => 'Fotografía', 'crop' => 'Encuadre', 'shade' => 'Contraste', 'accent' => 'Decoración',
        'mockup' => 'Ilustración de boceto', 'logo' => 'Logotipo', 'title' => 'Titular', 'subtitle' => 'Subtítulo',
        'price' => 'Precio', 'cta' => 'Llamado', 'terms' => 'Condiciones'];

    public static function make(array $master, array $card, int $position): array
    {
        $rotation = ['hero_bottom', 'editorial_left', 'lifestyle', 'hero_top', 'price_focus', 'device_showcase',
            'light_commercial', 'minimal', 'dark_premium', 'product_showcase', 'editorial_right', 'full_bleed'];
        $i = ($position + ($master['offset'] ?? 0)) % count($rotation);
        $style = $rotation[$i];
        if ($style === 'price_focus' && empty($card['show_price'])) {
            $style = 'full_bleed';
        }

        return ['schema' => 1, 'version' => 1, 'mode' => $master['mode'], 'preset' => $style, 'format' => 'portrait',
            'font' => $master['fonts'][0], 'margin' => 6, 'layers' => []];
    }

    // Único contrato de entrada para controles, interpretación local y futuros agentes.
    public static function patch(array $design, array $patch, array $master, array $card): array
    {
        $fields = 'visible,x,y,width,height,scale,align,opacity,color,angle,order,auto,locked';
        $validated = Validator::make(['patch' => $patch], [
            'patch' => 'array:mode,preset,format,font,margin,layers',
            'patch.mode' => 'in:'.implode(',', array_keys(self::MODES)),
            'patch.preset' => 'in:'.implode(',', array_keys(self::STYLES)),
            'patch.format' => 'in:portrait,square,story', 'patch.font' => 'string|max:64', 'patch.margin' => 'integer|between:3,12',
            'patch.layers' => 'array:'.implode(',', array_keys(self::LAYERS)), 'patch.layers.*' => 'array:'.$fields,
            'patch.layers.*.x' => 'nullable|numeric|between:0,100', 'patch.layers.*.y' => 'nullable|numeric|between:0,100',
            'patch.layers.*.width' => 'nullable|numeric|between:5,100', 'patch.layers.*.height' => 'nullable|numeric|between:2,100',
            'patch.layers.*.scale' => 'nullable|numeric|between:0.45,2.5', 'patch.layers.*.opacity' => 'nullable|numeric|between:0,1',
            'patch.layers.*.angle' => 'nullable|numeric|between:-30,30', 'patch.layers.*.align' => 'in:left,right,center',
            'patch.layers.*.order' => 'nullable|integer|between:0,40', 'patch.layers.*.color' => 'nullable|string|max:7',
            'patch.layers.*.visible' => 'boolean', 'patch.layers.*.locked' => 'boolean', 'patch.layers.*.auto' => 'boolean',
        ])->validate()['patch'];
        foreach ($validated['layers'] ?? [] as $id => $layer) {
            $old = $design['layers'][$id] ?? [];
            if (! empty($old['locked'])) {
                Dispatch::check(array_diff_key($layer, ['locked' => true]) === [] || $layer == $old, 'Desbloquea la capa en una operación independiente.');
            }
            foreach ($layer as $key => $value) {
                if (in_array($key, ['auto', 'visible', 'locked'], true)) {
                    $validated['layers'][$id][$key] = (bool) $value;
                } elseif (is_numeric($value)) {
                    $validated['layers'][$id][$key] = (float) $value;
                }
            }
            Dispatch::check(! isset($layer['color']) || in_array($layer['color'], $master['palette'], true), 'Color fuera de la paleta autorizada.');
            if (in_array($id, ['logo', 'terms', 'price', 'photo', 'title', 'cta'], true)) {
                Dispatch::check(($layer['visible'] ?? true) && ($layer['opacity'] ?? 1) >= 0.9, 'No se puede ocultar un elemento obligatorio.');
            }
            if ($id === 'crop') {
                Dispatch::check(($layer['scale'] ?? 1) >= 1, 'El encuadre no puede dejar bordes vacíos.');
            }
        }
        $next = array_replace_recursive($design, $validated);
        Dispatch::check(in_array($next['font'], $master['fonts'], true), 'Tipografía incompatible con el brief maestro.');
        Dispatch::check(in_array($next['mode'], $master['allowed_modes'], true), 'Modalidad incompatible con las reglas de marca. Revisa el brief maestro.');
        Dispatch::check(empty($next['layers']['mockup']['visible']) || (empty($card['image']) && empty($card['asset'])), 'La fotografía se conserva sin mockups ilustrados.');
        $protected = ['base' => 0, 'photo' => 1, 'shade' => 3, 'accent' => 4];
        foreach ($next['layers'] as $id => $options) {
            $next['layers'][$id] = array_filter($options, static fn ($value) => $value !== null);
            if (isset($options['order'])) {
                Dispatch::check(isset($protected[$id]) ? $options['order'] == $protected[$id] : $options['order'] >= 5,
                    'La fotografía y la protección de contraste deben quedar detrás del contenido.');
            }
        }
        $next['version']++;

        return $next;
    }

    public static function interpret(string $note, array $card, ?array $previous): ?array
    {
        $text = Str::lower(Str::ascii($note));
        $patch = match (true) {
            str_contains($text, 'composicion similar') && $previous !== null => ['preset' => $previous['preset']],
            str_contains($text, 'precio') && str_contains($text, 'inferior') => ['layers' => ['price' => ['y' => 72]]],
            str_contains($text, 'reduce') && str_contains($text, 'logo') => ['layers' => ['logo' => ['scale' => 0.7]]],
            str_contains($text, 'degradado') => ['preset' => 'full_bleed', 'layers' => ['shade' => ['visible' => true, 'opacity' => 0.92]]],
            str_contains($text, 'minimalista') => ['preset' => 'minimal'],
            str_contains($text, 'mas grande la foto') => ['preset' => 'full_bleed', 'layers' => ['crop' => ['scale' => 1.15]]],
            str_contains($text, 'imagen original'), str_contains($text, 'elimina la computadora') => ['preset' => 'full_bleed', 'layers' => ['mockup' => ['visible' => false], 'accent' => ['visible' => false]]],
            default => null
        };

        return $patch ? ['mode' => 'hybrid'] + $patch : null;
    }
}
