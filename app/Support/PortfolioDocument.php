<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class PortfolioDocument
{
    public const ZONES = ['main' => 'Columna principal', 'skills' => 'Izquierda · superior', 'education' => 'Izquierda · inferior'];

    public const STYLES = ['timeline' => 'Cronología', 'cards' => 'Proyectos', 'list' => 'Lista', 'tags' => 'Etiquetas'];

    public static function initial(): array
    {
        $sections = [];
        foreach ([
            ['Experiencia laboral', 'main', 'timeline'],
            ['Proyectos', 'main', 'cards'],
            ['Habilidades profesionales', 'skills', 'list'],
            ['Habilidades técnicas', 'skills', 'tags'],
            ['Idiomas', 'education', 'list'],
            ['Estudios', 'education', 'list'],
        ] as [$title, $zone, $style]) {
            $sections[] = compact('title', 'zone', 'style') + ['items' => []];
        }

        return ['profile' => [], 'sections' => $sections];
    }

    public static function images(?array $document): array
    {
        if (! $document) {
            return [];
        }
        $images = [$document['profile']['image'] ?? null];
        foreach ($document['sections'] as $section) {
            array_push($images, ...array_column($section['items'], 'image'));
        }

        return array_unique(array_filter($images));
    }

    public static function validate(string $json, array $existingImages, ?string $newImage): array
    {
        $data = json_decode($json, true, 16);
        $validated = Validator::make(['doc' => $data], [
            'doc' => 'required|array:profile,sections',
            'doc.profile' => 'present|array',
            'doc.sections' => 'present|array|list|max:40',
            'doc.sections.*' => 'array:title,zone,style,items',
            'doc.sections.*.title' => 'required|string|max:100',
            'doc.sections.*.zone' => 'required|string|in:'.implode(',', array_keys(self::ZONES)),
            'doc.sections.*.style' => 'required|string|in:'.implode(',', array_keys(self::STYLES)),
            'doc.sections.*.items' => 'present|array|list|max:100',
        ], [
            'doc.sections.max' => 'Puedes incluir hasta 40 secciones.',
            'doc.sections.*.items.max' => 'Puedes incluir hasta 100 elementos por sección.',
            'doc.sections.*.title.required' => 'Escribe el nombre de la sección.',
        ])->validate()['doc'];

        $validated['profile'] = self::block($validated['profile'], $existingImages, $newImage, true);
        foreach ($validated['sections'] as &$section) {
            $section['title'] = trim($section['title']);
            foreach ($section['items'] as $index => $item) {
                $section['items'][$index] = self::block($item, $existingImages, $newImage);
            }
        }
        if ($newImage !== null && ! in_array($newImage, self::images($validated), true)) {
            throw ValidationException::withMessages(['image' => 'Selecciona dónde mostrar la imagen.']);
        }

        return $validated;
    }

    private static function block(mixed $input, array $existingImages, ?string $newImage, bool $profile = false): array
    {
        $limits = ['title' => 160, 'subtitle' => 180, 'meta' => 100, 'html' => 20000,
            'url' => 2048, 'label' => 100, 'image' => 80, 'alt' => 180];
        if (! is_array($input) || array_diff_key($input, $limits)) {
            throw ValidationException::withMessages(['document' => 'Formato de elemento incorrecto.']);
        }
        $block = [];
        foreach ($limits as $field => $limit) {
            $value = $input[$field] ?? '';
            if (! is_string($value) || mb_strlen($value) > $limit) {
                throw ValidationException::withMessages(['document' => "Revisa el campo $field. Máximo $limit caracteres."]);
            }
            $block[$field] = trim($value);
        }
        $block['html'] = PortfolioHtml::clean($block['html']);
        if (mb_strlen($block['html']) > $limits['html']) {
            throw ValidationException::withMessages(['html' => 'Acorta la descripción a 20 000 caracteres HTML.']);
        }
        if ($block['url'] !== '' && ! PortfolioHtml::safeLink($block['url'])) {
            throw ValidationException::withMessages(['url' => 'Usa un enlace con https://, http://, mailto: o tel:.']);
        }
        if ($block['image'] === 'upload' && $newImage) {
            $block['image'] = $newImage;
        } elseif ($block['image'] !== '' && ! in_array($block['image'], $existingImages, true)) {
            throw ValidationException::withMessages(['image' => 'La imagen no pertenece a este borrador.']);
        }
        if (! $profile && ! array_filter(array_intersect_key($block, array_flip(['title', 'subtitle', 'html', 'image', 'url'])), fn ($s) => $s !== '')) {
            throw ValidationException::withMessages(['document' => 'Añade texto, un enlace o una imagen al elemento.']);
        }

        return $block;
    }
}
