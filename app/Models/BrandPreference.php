<?php

namespace App\Models;

use App\Models\Concerns\HasMarketingUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BrandPreference extends Model
{
    use HasMarketingUuid;

    public const CATEGORIES = [
        'visual' => 'Identidad visual', 'composition' => 'Composición', 'typography' => 'Tipografía', 'color' => 'Color',
        'photography' => 'Fotografía', 'illustration' => 'Ilustración', 'communication' => 'Comunicación',
        'writing' => 'Redacción', 'strategy' => 'Estrategia comercial', 'social' => 'Redes sociales',
        'restrictions' => 'Restricciones', 'general' => 'General',
    ];

    public const PRIORITIES = ['low' => 'Baja', 'medium' => 'Media', 'high' => 'Alta', 'mandatory' => 'Obligatoria'];

    public const ORIGINS = ['manual' => 'Manual', 'feedback' => 'Retroalimentación', 'automated' => 'Análisis automatizado', 'import' => 'Importación'];

    public const STATES = ['proposed' => 'Propuesta', 'approved' => 'Aprobada', 'rejected' => 'Rechazada', 'archived' => 'Archivada'];

    protected $fillable = ['category', 'name', 'description', 'priority', 'origin', 'starts_on', 'ends_on', 'notes'];

    protected $casts = ['approved_at' => 'datetime'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function validity(string $today): string
    {
        if ($this->ends_on && $this->ends_on < $today) {
            return 'Vencida';
        }

        return $this->starts_on && $this->starts_on > $today ? 'Futura' : 'Vigente';
    }

    public function effective(string $today): bool
    {
        return $this->status === 'approved' && $this->approved_by && $this->approved_at && $this->validity($today) === 'Vigente';
    }

    public function conflictsWith(self $other): bool
    {
        $normalize = fn ($text) => Str::squish(Str::lower(Str::ascii($text)));

        return $this->id !== $other->id && $this->category === $other->category
            && in_array($this->status, ['proposed', 'approved'], true) && in_array($other->status, ['proposed', 'approved'], true)
            && ($this->starts_on ?? '') <= ($other->ends_on ?? '9999-12-31')
            && ($other->starts_on ?? '') <= ($this->ends_on ?? '9999-12-31')
            && ($normalize($this->name) === $normalize($other->name) || ($this->priority === 'mandatory' && $other->priority === 'mandatory'))
            && $normalize($this->description) !== $normalize($other->description);
    }
}
