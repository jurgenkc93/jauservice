<?php

namespace App\Services;

use App\Models\ExampleSite;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExampleSiteInput
{
    private const IMAGE = 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=5000,max_height=5000';
    private const SLUG = 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D';

    public static function validate(Request $request, ExampleSite $site): array
    {
        $package = $request->validate(['package' => ['required', 'string', Rule::in(array_keys(ExampleSite::PACKAGES))]], [
            'package.*' => 'Selecciona uno de los cinco paquetes disponibles.',
        ])['package'];
        $limit = ExampleSite::LIMITS[$package];
        $unit = ExampleSite::UNITS[$package] ?? 'secciones';
        $name = ExampleSite::PACKAGES[$package];
        $maxText = $package === 'catalogo' ? 280 : 2500;
        $channels = $package === 'informativo' ? ['whatsapp', 'email'] : array_keys(ExampleSite::CHANNELS);
        $extra = match ($package) {
            'informativo' => [
                'sections.*' => 'array:title,content,path,blocks',
                'sections.*.content' => 'required_without:sections.*.blocks|prohibits:sections.*.blocks|string|max:2500',
                'sections.*.blocks' => ['sometimes', 'required', 'array', 'list', 'min:1', 'max:'.ExampleSite::PAGE_SECTION_LIMIT],
                'sections.*.blocks.*' => 'array:title,content',
                'sections.*.blocks.*.title' => 'nullable|string|max:100',
                'sections.*.blocks.*.content' => 'required|string|max:2500',
                'sections.*.path' => ['required', 'string', 'max:80', self::SLUG, 'distinct:strict', 'not_in:portada,fotos'],
            ],
            'catalogo' => [
                'sections.*' => 'array:title,content,price,photo,upload',
                'sections.*.price' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
                'sections.*.photo' => ['nullable', 'string', Rule::in($site->photos())],
                'sections.*.upload' => self::IMAGE,
            ],
            'landing' => [
                'options' => 'required|array:layout,font,button,fields,form_index',
                'options.layout' => ['required', Rule::in(array_keys(ExampleSite::LAYOUTS))],
                'options.font' => ['required', Rule::in(array_keys(ExampleSite::FONTS))],
                'options.button' => ['required', Rule::in(array_keys(ExampleSite::BUTTONS))],
                'options.fields' => 'required|array|list|min:1|max:4',
                'options.fields.*' => ['string', 'distinct', Rule::in(array_keys(ExampleSite::FIELDS))],
                'options.form_index' => ['required', 'integer', 'min:0', 'max:'.(count($request->array('sections')) - 1)],
            ],
            default => [],
        };
        $data = $request->validate($extra + [
            'name' => 'required|string|max:100',
            'slug' => ['required', 'string', 'max:80', self::SLUG, Rule::unique('example_sites')->ignore($site->id)],
            'industry' => 'required|string|max:100',
            'description' => 'required|string|max:280',
            'status' => ['required', 'string', Rule::in(array_keys(ExampleSite::STATUSES))],
            'illustration' => ['required', 'string', Rule::in(array_keys(ExampleSite::ILLUSTRATIONS))],
            'primary_color' => ['required', 'string', 'regex:/^#[0-9a-f]{6}$/iD'],
            'accent_color' => ['required', 'string', 'regex:/^#[0-9a-f]{6}$/iD'],
            'sections' => ['required', 'array', 'list', 'min:1', 'max:'.$limit],
            'sections.*' => 'array:title,content',
            'sections.*.title' => 'required|string|max:100',
            'sections.*.content' => 'required|string|max:'.$maxText,
            'contacts' => ['sometimes', 'array:'.implode(',', $channels)],
            'contacts.*' => 'nullable|string|max:60',
            'options' => 'prohibited',
            'cover' => self::IMAGE,
            'remove_cover' => 'sometimes|boolean',
        ], [
            'slug.regex' => 'Usa letras minúsculas, números y guiones en el identificador.',
            'slug.unique' => 'Este identificador ya está reservado. Revisa también la papelera.',
            'sections.required' => "Añade contenido en $unit.",
            'sections.max' => "$name admite un máximo de $limit $unit. Reduce la lista antes de cambiar de paquete.",
            'sections.*.array' => "Hay datos incompatibles con $name. Revisa las rutas, precios y fotos.",
            'sections.*.title.required' => 'Cada elemento necesita un título o nombre.',
            'sections.*.content.required' => 'Completa el contenido de cada elemento.',
            'sections.*.content.max' => "Cada descripción admite hasta $maxText caracteres.",
            'sections.*.content.required_without' => 'Añade al menos una sección a cada página.',
            'sections.*.content.prohibits' => 'Usa las secciones de la página sin añadir otro contenido por separado.',
            'sections.*.blocks.max' => 'La página :position admite hasta '.ExampleSite::PAGE_SECTION_LIMIT.' secciones.',
            'sections.*.blocks.required' => 'Añade al menos una sección a la página :position.',
            'sections.*.blocks.*.content.required' => 'Completa el contenido de la sección :second-position de la página :position.',
            'sections.*.blocks.*.content.max' => 'Cada sección admite hasta 2500 caracteres.',
            'sections.*.blocks.*.title.max' => 'El título de cada sección admite hasta 100 caracteres.',
            'sections.*.path.distinct' => 'Cada página necesita una ruta única.',
            'sections.*.path.*' => 'Usa rutas en minúsculas con números y guiones. Portada y fotos están reservadas.',
            'sections.*.price.*' => 'Usa un precio positivo o cero con hasta dos decimales, o déjalo vacío.',
            'sections.*.photo.*' => 'La foto no pertenece a esta demo.',
            'sections.*.upload.*' => 'Cada foto debe ser JPG, PNG o WebP, de hasta 4 MB y 5000 píxeles por lado.',
            'options.prohibited' => "$name no admite un formulario integrado.",
            'options.fields.*' => 'El formulario admite entre uno y cuatro campos distintos.',
            'options.form_index.*' => 'Elige una sección para el formulario.',
            'contacts.array' => 'Revisa los canales de contacto. Sitio informativo solo admite WhatsApp o correo.',
            'contacts.*.max' => 'El texto del enlace admite hasta 60 caracteres.',
            'cover.*' => 'Usa una imagen JPG, PNG o WebP de hasta 4 MB y 5000 píxeles por lado.',
        ]);
        $data['contacts'] = array_filter($data['contacts'] ?? [], fn ($label) => $label !== null);
        if (!$data['contacts'] && !in_array($package, ['landing', 'catalogo'], true)) {
            throw ValidationException::withMessages(['contacts' => 'Escribe el texto de al menos un enlace simulado.']);
        }
        $conversion = ExampleSite::CONVERSIONS[$site->package] ?? null;
        if ($site->exists && $site->package !== $package && $conversion && $request->input('convert_from') !== $site->package) {
            throw ValidationException::withMessages(['package' => "El paquete destino no admite $conversion. Confirma su retiro antes de cambiar."]);
        }
        if ($package === 'landing') {
            $data['options']['form_index'] = (int) $data['options']['form_index'];
        } else {
            $data['options'] = null;
        }
        unset($data['cover'], $data['remove_cover']);

        return ['package' => $package] + $data;
    }
}
