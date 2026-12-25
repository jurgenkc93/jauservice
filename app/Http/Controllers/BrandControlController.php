<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\BrandAiPolicy;
use App\Models\BrandPreference;
use App\Services\BrandAiContext;
use App\Services\BrandHistory;
use App\Services\BrandStorage;
use App\Services\Memory\BrandMemory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BrandControlController extends Controller
{
    use Concerns\ChangesBrand;

    public const PAGES = [
        'versions' => 'Historial de versiones', 'preferences' => 'Preferencias', 'policies' => 'Políticas de IA',
        'contexts' => 'Contextos de IA', 'restoreAsset' => 'Papelera', 'storage' => 'Almacenamiento',
        'memory' => 'Memoria',
    ];

    public function page(Request $request, Brand $brand, string $panel, BrandAiContext $ai, BrandStorage $storage)
    {
        abort_unless(isset(self::PAGES[$panel]), 404);
        if ($panel === 'preferences') {
            abort_unless(Gate::any(['preferences', 'approve'], $brand), 403);
        } else {
            Gate::authorize($panel, $brand);
        }
        $props = ['brand' => $brand, 'panel' => $panel, 'today' => $brand->today(), 'editable' => $brand->status !== 'archived'];
        if ($panel === 'memory') {
            $memory = app(BrandMemory::class)->preview($brand, $request->user());
            $rows = collect($memory['rows'] ?? []);
            $page = min(max(1, $request->integer('page')), max(1, (int) ceil($rows->count() / 12)));
            $props += compact('memory', 'page') + ['sources' => $rows->forPage($page, 12), 'total' => $rows->count()];
        } elseif ($panel === 'versions') {
            $query = $request->validate(['version' => 'sometimes|uuid', 'compare' => 'sometimes|uuid']);
            $versions = $brand->versions()->with('author')->get(['id', 'uuid', 'number', 'description', 'author_id', 'created_at', 'brand_id']);
            $load = fn ($key) => $brand->versions()->where('uuid', $query[$key] ?? $versions->first()?->uuid)->firstOrFail();
            $selected = $load('version');
            $compare = $load('compare');
            $props += compact('versions', 'selected', 'compare') + [
                'differences' => BrandHistory::compare($selected, $compare),
                'references' => BrandHistory::references($brand, $selected, true),
                'identity' => BrandHistory::fields($selected),
            ];
        } elseif ($panel === 'preferences') {
            $props['preferences'] = $brand->preferences()->with(['creator', 'approver'])->get();
        } elseif ($panel === 'policies') {
            $props += ['controls' => $brand->controls(), 'history' => $brand->policies()->with('author')->get()];
        } elseif ($panel === 'restoreAsset') {
            $props['retired'] = $brand->assets()->onlyTrashed()->get();
        } elseif ($panel === 'storage') {
            $props['report'] = $storage->report($request->user(), $brand);
        } elseif ($panel === 'contexts') {
            $purpose = $request->query('purpose', 'visual');
            $destination = $request->query('destination', 'local');
            abort_unless(is_string($purpose) && is_string($destination), 422);
            $controls = $brand->controls();
            $missing = array_filter(BrandAiContext::required($purpose, $destination), fn ($key) => ! $controls[$key]);
            $preview = $missing ? null : $ai->forUser($request->user(), $brand, $purpose, $destination);
            $props += compact('purpose', 'destination', 'missing', 'preview', 'controls');
        }

        return response()->view('marketing.control', $props)->header('Cache-Control', 'private, no-store');
    }

    public function memory(Request $request, Brand $brand, string $operation, BrandMemory $memory)
    {
        Gate::authorize('syncMemory', $brand);
        $data = $request->validate([
            'revision' => 'required|integer|min:1', 'confirm' => 'accepted',
            'brand_uuid' => 'required|uuid', 'token' => 'required|string|size:64',
            'actor_id' => 'prohibited', 'purpose' => 'prohibited', 'destination' => 'prohibited',
        ]);
        abort_unless($data['brand_uuid'] === $brand->uuid, 403);
        abort_unless((int) $data['revision'] === $brand->revision, 409, 'Recarga la vista previa.');
        $result = $memory->run($brand->uuid, $request->user()->id, $operation, $data['token']);
        abort_if($result['status'] === 'denied', 403);
        abort_if($result['status'] === 'stale', 409, 'La vista previa cambió. Recarga antes de confirmar.');
        if ($result['status'] === 'failed') {
            return response()->json(['message' => 'Verificación pendiente. Vuelve a intentarlo.'], 503);
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function restore(Request $request, Brand $brand, string $version)
    {
        return $this->change($request, $brand, 'restoreVersion', function ($current) use ($version) {
            Gate::authorize('versions', $current);
            $entry = $current->versions()->where('uuid', $version)->firstOrFail();
            $warnings = BrandHistory::restore($current, $entry);

            return ['restored' => $entry->number, 'warnings' => $warnings];
        });
    }

    public function preference(Request $request, Brand $brand, string $preference = '')
    {
        return $this->change($request, $brand, 'preferences', function ($current) use ($request, $preference) {
            $data = $request->validate([
                'category' => ['required', Rule::in(array_keys(BrandPreference::CATEGORIES))],
                'priority' => ['required', Rule::in(array_keys(BrandPreference::PRIORITIES))],
                'origin' => ['required', Rule::in(array_keys(BrandPreference::ORIGINS))],
                'name' => 'required|string|max:140', 'description' => 'required|string|max:3000',
                'starts_on' => 'nullable|date_format:Y-m-d', 'ends_on' => ['nullable', 'date_format:Y-m-d', $request->filled('starts_on') ? 'after_or_equal:starts_on' : 'sometimes'],
                'notes' => 'nullable|string|max:1500', 'status' => 'prohibited', 'approved_by' => 'prohibited', 'approved_at' => 'prohibited',
            ]);
            $row = $preference ? $current->preferences()->where('uuid', $preference)->firstOrFail() : $current->preferences()->make();
            if (! $row->exists) {
                $row->created_by = $request->user()->id;
            }
            $row->fill($data);
            if ($row->isDirty()) {
                $row->status = 'proposed';
                $row->approved_at = null;
                $row->approved_by = null;
                $row->save();
            }
        });
    }

    public function decide(Request $request, Brand $brand, string $preference)
    {
        $status = $request->validate(['status' => 'required|in:approved,rejected,archived'])['status'];

        return $this->change($request, $brand, $status === 'archived' ? 'preferences' : 'approve', function ($current) use ($request, $status, $preference) {
            $row = $current->preferences()->where('uuid', $preference)->firstOrFail();
            if ($row->status === 'archived' || $row->status === $status || ($status === 'approved' && $row->status !== 'proposed')) {
                throw ValidationException::withMessages(['status' => 'Revisa el estado. Solo se pueden aprobar propuestas pendientes.']);
            }
            $row->status = $status;
            if ($status === 'approved') {
                $row->approved_by = $request->user()->id;
                $row->approved_at = now();
            }
            $row->save();
        });
    }

    public function policy(Request $request, Brand $brand)
    {
        return $this->change($request, $brand, 'policies', function ($current) use ($request) {
            $allowed = array_keys(BrandAiPolicy::FLAGS);
            $data = $request->validate([
                'settings' => ['required', 'array:'.implode(',', $allowed)],
                'settings.*' => 'boolean',
            ]);
            $settings = $current->controls();
            foreach ($data['settings'] as $key => $value) {
                $settings[$key] = (bool) $value;
            }
            if ($settings['human'] && $settings['publish']) {
                throw ValidationException::withMessages(['publish' => 'La aprobación humana y la publicación automática son incompatibles.']);
            }
            if ($settings['transfer'] && ! $settings['external']) {
                throw ValidationException::withMessages(['transfer' => 'Desactiva la transferencia de archivos si no autorizas procesamiento externo.']);
            }
            if ($settings != $current->controls()) {
                $current->policies()->create(['settings' => $settings, 'author_id' => $request->user()->id, 'revision' => $current->revision + 1]);
            }
        });
    }

    public function rights(Request $request, Brand $brand, int $asset, BrandStorage $storage)
    {
        return $this->change($request, $brand, 'policies', function ($current) use ($request, $asset, $storage) {
            $row = $current->assets()->findOrFail($asset);
            $data = $request->validate(['allow_local' => 'required|boolean', 'allow_external' => 'required|boolean', 'allow_training' => 'required|boolean']);
            if (array_filter($data)) {
                if ($reason = $row->obstacle($current->today())) {
                    throw ValidationException::withMessages(['file' => $reason]);
                }
                $storage->inspect($row);
            }
            $row->forceFill($data)->save();

            return ['audit' => $row->only(['uuid', 'allow_local', 'allow_external', 'allow_training'])];
        });
    }

    public function recover(Request $request, Brand $brand, int $asset, BrandStorage $storage)
    {
        return $this->change($request, $brand, 'restoreAsset', function ($current) use ($asset, $storage) {
            $row = $current->assets()->onlyTrashed()->findOrFail($asset);
            $storage->inspect($row);
            $row->allow_local = $row->allow_external = $row->allow_training = false;
            $row->restore();
        });
    }
}
