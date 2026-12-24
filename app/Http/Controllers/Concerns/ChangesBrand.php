<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Brand;
use App\Services\BrandHistory;
use App\Services\BrandProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

trait ChangesBrand
{
    private function change(Request $request, Brand $brand, string $ability, callable $apply)
    {
        Gate::authorize($ability, $brand);
        $revision = $request->validate(['revision' => 'required|integer|min:1'])['revision'];

        return DB::transaction(function () use ($brand, $request, $ability, $revision, $apply) {
            $current = Brand::lockForUpdate()->findOrFail($brand->id);
            Gate::authorize($ability, $current);
            abort_if($current->status === 'archived' && ! in_array($ability, ['archive', 'members'], true), 403);
            abort_if($current->revision !== (int) $revision, 409, 'La marca cambió en otra ventana. Recarga antes de continuar.');
            $extra = $apply($current) ?? [];
            $current->revision++;
            $current->save();
            $description = match ($ability) {
                'update' => 'Edición · '.BrandProfile::TABS[$request->input('section')],
                'assets' => $request->isMethod('delete') ? 'Retirada de recurso' : 'Actualización de recursos',
                'restoreAsset' => 'Recuperación de recurso',
                'restoreVersion' => 'Restauración de la versión '.$extra['restored'],
                default => null,
            };
            if ($description) {
                BrandHistory::record($current, $request->user()->id, $description, $extra['restored'] ?? null);
            }
            BrandHistory::invalidate($current, $ability, $request->user()->id, $extra['audit'] ?? null);
            unset($extra['audit']);

            return response()->json(['revision' => $current->revision] + $extra);
        });
    }
}
