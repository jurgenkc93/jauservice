<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandAiPolicy extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['revision', 'settings', 'author_id'];

    protected $casts = ['settings' => 'array'];

    public const FLAGS = [
        'local' => 'Procesamiento local', 'external' => 'Procesamiento externo',
        'visual' => 'Consulta de identidad visual',
        'text' => 'Generación de texto', 'images' => 'Generación de imágenes',
        'audio' => 'Generación de audio', 'video' => 'Generación de video',
        'feedback' => 'Análisis de retroalimentación', 'semantic' => 'Indexación semántica',
        'datasets' => 'Preparación de conjuntos de datos', 'training' => 'Entrenamiento con contenido',
        'transfer' => 'Transferencia de recursos a proveedores externos',
        'human' => 'Requerir aprobación humana', 'publish' => 'Publicación automática',
        'commercial' => 'Acceso a información comercial de la ficha',
    ];

    public static function defaults(): array
    {
        return ['human' => true] + array_fill_keys(array_keys(self::FLAGS), false);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
