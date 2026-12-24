<?php

namespace App\Services;

use App\Models\Brand;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class BrandProfile
{
    public const TABS = [
        'general' => 'General', 'visual' => 'Identidad visual', 'voice' => 'Personalidad y comunicación',
        'audiences' => 'Público objetivo', 'assets' => 'Recursos gráficos', 'guidelines' => 'Lineamientos',
        'members' => 'Colaboradores',
    ];

    // Labels and field types shared by the editor, validation and context projection.
    public const FIELDS = [
        'general' => [
            'name' => 'Nombre comercial', 'short_name' => 'Nombre corto', 'slogan' => 'Eslogan',
            'summary' => 'Descripción breve', 'description' => 'Descripción completa', 'history' => 'Historia',
            'sector' => 'Sector', 'industry' => 'Giro comercial', 'mission' => 'Misión', 'vision' => 'Visión',
            'values' => 'Valores', 'value_proposition' => 'Propuesta de valor', 'differentiators' => 'Diferenciadores',
            'language' => 'Idioma principal', 'country' => 'País', 'region' => 'Región', 'timezone' => 'Zona horaria',
            'website' => 'Sitio web', 'status' => 'Estado de la marca',
        ],
        'visual' => [
            'style' => 'Estilo visual', 'composition' => 'Reglas de composición',
            'visual_restrictions' => 'Restricciones visuales', 'references' => 'Referencias creativas',
        ],
        'voice' => [
            'personality' => 'Personalidad', 'tone' => 'Tono de comunicación', 'formality' => 'Nivel de formalidad',
            'writing' => 'Estilo de redacción', 'frequent_words' => 'Palabras frecuentes', 'forbidden_words' => 'Palabras prohibidas',
            'expressions' => 'Expresiones preferidas', 'emojis' => 'Uso de emojis', 'address' => 'Tratamiento hacia el cliente',
            'messages' => 'Mensajes clave', 'commercial_restrictions' => 'Restricciones comerciales',
        ],
        'audiences' => [],
        'guidelines' => [
            'usage' => 'Reglas generales de uso', 'examples' => 'Ejemplos y prácticas recomendadas',
            'avoid' => 'Qué evitar', 'ai_instructions' => 'Instrucciones generales para inteligencia artificial',
        ],
    ];

    public const LISTS = [
        'general' => ['social' => 'Redes sociales'],
        'visual' => ['colors' => 'Paleta de colores', 'fonts' => 'Tipografías'],
        'audiences' => ['segments' => 'Segmentos de audiencia'],
    ];

    public const ROWS = [
        'social' => ['network' => 'Red social', 'url' => 'Enlace público'],
        'colors' => ['group' => 'Grupo', 'hex' => 'Código HEX', 'name' => 'Nombre', 'purpose' => 'Propósito'],
        'fonts' => ['family' => 'Familia tipográfica', 'weights' => 'Pesos tipográficos', 'usage' => 'Usos recomendados'],
        'segments' => [
            'name' => 'Nombre del segmento', 'description' => 'Descripción', 'location' => 'Ubicación',
            'age_min' => 'Edad mínima', 'age_max' => 'Edad máxima', 'interests' => 'Intereses',
            'needs' => 'Necesidades', 'problems' => 'Problemas', 'motivations' => 'Motivaciones de compra',
            'objections' => 'Objeciones frecuentes', 'channels' => 'Canales preferidos',
        ],
    ];

    public const GROUPS = ['primary' => 'Principal', 'secondary' => 'Secundario', 'complementary' => 'Complementario'];

    public const SHORT = ['name', 'short_name', 'slogan', 'sector', 'industry', 'language', 'country', 'region',
        'network', 'family', 'weights', 'purpose', 'location', 'formality', 'address'];

    public static function validate(string $section, array $input): array
    {
        abort_unless(isset(self::FIELDS[$section]), 404);
        $fields = self::FIELDS[$section];
        $lists = self::LISTS[$section] ?? [];
        $rules = ['data' => 'present|array:'.implode(',', array_keys($fields + $lists))];
        $labels = [];
        foreach ($fields as $key => $label) {
            $rules["data.$key"] = self::rules($key);
            $labels["data.$key"] = $label;
        }
        foreach ($lists as $list => $label) {
            $keys = array_keys(self::ROWS[$list]);
            if ($list === 'segments') {
                $keys[] = 'id';
                $rules['data.segments.*.id'] = 'nullable|integer|min:1|distinct';
            }
            $rules["data.$list"] = 'present|array|list|max:50';
            $rules["data.$list.*"] = 'required|array:'.implode(',', $keys);
            foreach (self::ROWS[$list] as $key => $title) {
                $rules["data.$list.*.$key"] = self::rules($key, $list);
                $labels["data.$list.*.$key"] = $title;
            }
        }
        $data = Validator::make(['data' => $input], $rules, [
            'required' => 'Completa el campo :attribute.', 'url' => 'Escribe una dirección pública http o https.',
            'timezone' => 'Selecciona una zona horaria válida.', 'regex' => 'Usa el formato HEX #RRGGBB.',
            'max' => 'Revisa la longitud o el número de elementos de :attribute.',
            'array' => 'Hay datos no permitidos en esta sección.', 'in' => 'Selecciona una opción válida en :attribute.',
            'between' => 'La edad debe estar entre 0 y 120 años.',
        ], $labels)->validate()['data'];

        foreach ($data['segments'] ?? [] as $i => $segment) {
            foreach (['age_min', 'age_max'] as $key) {
                if (isset($segment[$key])) {
                    $data['segments'][$i][$key] = (int) $segment[$key];
                }
            }
            if (isset($segment['age_min'], $segment['age_max']) && $segment['age_max'] < $segment['age_min']) {
                throw ValidationException::withMessages(['data' => 'La edad máxima debe ser igual o mayor que la mínima.']);
            }
        }
        foreach ($data['colors'] ?? [] as $i => $color) {
            $data['colors'][$i]['hex'] = strtoupper($color['hex']);
        }

        return $data;
    }

    private static function rules(string $key, string $list = ''): array
    {
        return match ($key) {
            'name' => [$list === 'colors' ? 'nullable' : 'required', 'string', 'max:140'],
            'status' => ['required', 'in:draft,active'],
            'timezone' => ['nullable', 'string', 'timezone:all'],
            'group' => ['required', 'in:'.implode(',', array_keys(self::GROUPS))],
            'hex' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'age_min', 'age_max' => ['nullable', 'integer', 'between:0,120'],
            'url', 'website' => [$key === 'url' ? 'required' : 'nullable', 'string', 'url:http,https', 'max:2048',
                function ($field, $value, $fail) {
                    if (parse_url($value, PHP_URL_USER) !== null || parse_url($value, PHP_URL_PASS) !== null) {
                        $fail('El enlace no puede incluir credenciales.');
                    }
                }],
            'family' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:500'],
            default => ['nullable', 'string', in_array($key, self::SHORT, true) ? 'max:200' : 'max:5000'],
        };
    }

    public static function apply(Brand $brand, string $section, array $data): void
    {
        if ($section === 'audiences') {
            $old = $brand->audiences()->get()->keyBy('id');
            foreach ($data['segments'] as $segment) {
                $item = isset($segment['id']) ? $old->pull($segment['id']) : $brand->audiences()->make();
                if (! $item) {
                    throw ValidationException::withMessages(['data' => 'El segmento no pertenece a esta marca.']);
                }
                $item->fill(['name' => $segment['name'], 'profile' => Arr::except($segment, ['id', 'name'])])->save();
            }
            $brand->audiences()->whereIn('id', $old->keys())->delete();
        } elseif ($section === 'guidelines') {
            $brand->guidelines = $data;
        } else {
            if ($section === 'general') {
                $brand->name = $data['name'];
                $brand->status = $data['status'];
                $data = Arr::except($data, ['name', 'status']);
            }
            $brand->profile = array_replace($brand->profile, [$section => $data]);
        }
    }

    public static function completion(Brand $brand): int
    {
        $profile = $brand->profile;
        $checks = [
            $brand->name, $profile['general']['summary'] ?? null, $profile['general']['value_proposition'] ?? null,
            $profile['visual']['colors'] ?? [], $profile['visual']['fonts'] ?? [], $profile['voice']['tone'] ?? null,
            $profile['voice']['messages'] ?? null, $brand->audiences_count, $brand->logo,
            array_filter($brand->guidelines, fn ($value) => filled($value)),
        ];

        return (int) (100 * count(array_filter($checks, fn ($v) => filled($v) && $v !== 0)) / count($checks));
    }
}
