<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExampleSite extends Model
{
    use SoftDeletes;

    public const PACKAGES = [
        'express' => 'Express', 'express-plus' => 'Express Plus', 'landing' => 'Landing personalizada',
        'informativo' => 'Sitio informativo', 'catalogo' => 'Catálogo estático',
    ];
    public const LIMITS = ['express' => 3, 'express-plus' => 4, 'landing' => 7, 'informativo' => 3, 'catalogo' => 15];
    public const PAGE_SECTION_LIMIT = 3;
    public const UNITS = ['informativo' => 'páginas', 'catalogo' => 'fichas'];
    public const LAYOUTS = ['editorial' => 'Editorial panorámica', 'cards' => 'Bloques y tarjetas'];
    public const FONTS = ['serif' => 'Fraunces', 'sans' => 'DM Sans'];
    public const BUTTONS = ['square' => 'Rectangular', 'round' => 'Redondeado', 'outline' => 'Contorno'];
    public const FIELDS = [
        'name' => 'Nombre', 'email' => 'Correo', 'topic' => 'Asunto', 'city' => 'Ciudad', 'message' => 'Mensaje',
    ];
    public const CONVERSIONS = [
        'landing' => 'la composición y el formulario', 'informativo' => 'las rutas y la separación de secciones por página',
        'catalogo' => 'las fotos y los precios de las fichas',
    ];
    public const STATUSES = ['draft' => 'Borrador', 'visible' => 'Visible', 'archived' => 'Archivado'];
    public const CHANNELS = ['whatsapp' => 'WhatsApp', 'email' => 'Correo', 'phone' => 'Teléfono'];
    public const ILLUSTRATIONS = [
        'abstract' => 'Geometría', 'electric' => 'Electricidad', 'ledger' => 'Contabilidad',
        'portrait' => 'Fotografía', 'language' => 'Idiomas',
    ];

    protected $fillable = [
        'name', 'slug', 'industry', 'package', 'status', 'description', 'illustration',
        'primary_color', 'accent_color', 'sections', 'contacts', 'options',
    ];

    protected $casts = ['sections' => 'array', 'contacts' => 'array', 'options' => 'array', 'revision' => 'integer'];

    public function photos(): array
    {
        return array_filter(array_column($this->sections ?? [], 'photo'));
    }

    public function informationPages(): array
    {
        return array_map(static function (array $page) {
            // Older pages stored a single body. Keep its paragraphs together.
            $page['blocks'] ??= [['title' => null, 'content' => $page['content']]];
            unset($page['content']);

            return $page;
        }, $this->sections);
    }

    public function foreground(string $hex): string
    {
        [$r, $g, $b] = array_map(function ($pair) {
            $v = hexdec($pair) / 255;
            return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b > 0.179 ? '#000' : '#fff';
    }
}
