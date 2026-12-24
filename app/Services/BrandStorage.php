<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\BrandAsset;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class BrandStorage
{
    public function report(User $actor, Brand $brand): array
    {
        Gate::forUser($actor)->authorize('storage', $brand);
        $files = $brand->assets()->withTrashed()->get();
        $trash = $files->filter->trashed();

        return [
            'count' => $files->count(), 'bytes' => $files->sum('size'), 'retired' => $trash->count(), 'retired_bytes' => $trash->sum('size'),
            'formats' => $files->groupBy('format')->map(fn ($rows) => ['count' => $rows->count(), 'bytes' => $rows->sum('size')]),
            'files' => $files,
        ];
    }

    public function inspect(BrandAsset $asset): void
    {
        if ($asset->sha256) {
            if (! $asset->available(true)) {
                throw ValidationException::withMessages(['file' => 'El original falta o su huella no coincide.']);
            }

            return;
        }
        $bytes = Storage::disk($asset->disk)->get($asset->path);
        if (! $bytes || strlen($bytes) !== (int) $asset->size) {
            throw ValidationException::withMessages(['file' => 'No se pudo verificar el original.']);
        }
        $asset->sha256 = hash('sha256', $bytes);
        if ($asset->mime !== 'application/pdf') {
            $size = @getimagesizefromstring($bytes);
            if (! $size) {
                throw ValidationException::withMessages(['file' => 'Imagen no disponible.']);
            }
            [$asset->width,$asset->height] = $size;
        }
    }
}
