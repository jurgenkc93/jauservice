<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class BrandAsset extends Model
{
    use Concerns\HasMarketingUuid, SoftDeletes;

    public const CLASSES = ['official' => 'Original oficial', 'reference' => 'Referencia creativa', 'authorized' => 'Material autorizado', 'generated' => 'Material generado', 'restricted' => 'Material restringido'];

    public const TYPES = [
        'logo' => 'Logotipo principal', 'alternate' => 'Logotipo alternativo',
        'monochrome' => 'Logotipo monocromático', 'symbol' => 'Isotipo',
        'photo' => 'Fotografía', 'illustration' => 'Ilustración',
        'manual' => 'Manual de identidad', 'reference' => 'Referencia',
    ];

    protected $fillable = ['type', 'description', 'origin', 'restrictions', 'classification', 'author', 'license', 'rights_until', 'in_identity'];

    protected $casts = ['in_identity' => 'boolean', 'allow_local' => 'boolean', 'allow_external' => 'boolean', 'allow_training' => 'boolean'];

    protected $hidden = ['disk', 'path'];

    public function available(bool $verify = false): bool
    {
        try {
            $disk = Storage::disk($this->disk);
            if (! $verify || ! $this->sha256) {
                return $disk->exists($this->path);
            }
            $stream = $disk->readStream($this->path);
            if (! is_resource($stream)) {
                return false;
            }
            try {
                $hash = hash_init('sha256');
                hash_update_stream($hash, $stream);

                return hash_equals($this->sha256, hash_final($hash));
            } finally {
                fclose($stream);
            }
        } catch (\Throwable) {
            return false;
        }
    }

    public function obstacle(string $today): ?string
    {
        return match (true) {
            $this->trashed() => 'En papelera',
            $this->classification === 'restricted' => 'Uso restringido',
            $this->rights_until && $this->rights_until < $today => 'Derechos vencidos',
            default => null,
        };
    }

    public function permits(string $destination, array $controls, string $today): bool
    {
        return $this->in_identity && ! $this->obstacle($today) && match ($destination) {
            'local' => $controls['local'] && $this->allow_local,
            'external' => $controls['external'] && $controls['transfer'] && $this->allow_external,
            'training' => $controls['training'] && $this->allow_training,
            default => false,
        };
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
