<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\BrandAsset;
use App\Models\BrandMember;
use App\Models\BusinessProject;
use App\Models\CreativeCampaign;
use App\Models\User;
use App\Services\BrandContext;
use App\Services\BrandHistory;
use App\Services\BrandProfile;
use App\Support\Audit;
use App\Support\WorkspaceAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BrandController extends Controller
{
    use Concerns\ChangesBrand;

    public function index(Request $request, ?int $business = null)
    {
        $actor = $request->user();
        $current = null;
        $businessUrl = null;
        $projects = BusinessProject::query()->whereHas('owner', fn ($q) => $q->where('is_blocked', false))
            ->where(fn ($q) => $q->where('user_id', $actor->id)->orWhereHas('brands.members', fn ($q) => $q->where('user_id', $actor->id)));
        if ($business !== null) {
            $owner = WorkspaceAccess::owner($request);
            $scoped = WorkspaceAccess::project($actor->id, $owner, $business);
            $projects->whereKey($scoped->id);
            $current = $business;
            $businessUrl = url('/negocios/'.$business).'?workspace_owner='.$owner;
        }
        $projects = $projects->with('owner')->get();
        $available = $projects->filter(fn ($project) => $actor->can('create', [Brand::class, $project]));
        $brands = Brand::visibleTo($actor)->whereIn('project_id', $projects->modelKeys())
            ->with(['project', 'logo'])->withCount('audiences')->latest('updated_at')->get();

        return response()->view('marketing.index', compact('brands', 'projects', 'available', 'current', 'businessUrl'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|integer|min:1', 'name' => 'required|string|max:140',
            'copy_business' => 'sometimes|boolean',
        ]);

        $brand = DB::transaction(function () use ($data, $request) {
            $project = BusinessProject::lockForUpdate()->findOrFail($data['project_id']);
            Gate::authorize('create', [Brand::class, $project]);
            $general = ! empty($data['copy_business']) ? ['summary' => $project->content['description'] ?? null] : [];
            $brand = $project->brands()->create(['name' => $data['name'], 'profile' => ['general' => $general], 'guidelines' => []]);
            if ($project->user_id != $request->user()->id) {
                $brand->members()->make(['permissions' => ['update', 'assets']])->user()->associate($request->user())->save();
            }

            $brand->refresh();
            BrandHistory::record($brand, $request->user()->id, 'Creación de la marca');
            BrandHistory::invalidate($brand, 'created', $request->user()->id);

            return $brand;
        }, 3);

        return response()->json(['url' => route('marketing.show', $brand), 'id' => $brand->id], 201);
    }

    public function show(Request $request, Brand $brand, BrandContext $context)
    {
        Gate::authorize('view', $brand);
        $brand->load(['project', 'assets', 'audiences', 'logo'])->loadCount('audiences');
        $sheet = $request->routeIs('marketing.sheet');
        $data = $context->forUser($request->user(), $brand);
        $controls = $brand->controls();
        $members = ! $sheet && $request->user()->can('members', $brand)
            ? $brand->members()->with('user')->get() : collect();

        $recentCampaigns = $request->user()->can('integrate', $brand)
            ? CreativeCampaign::where('brand_id', $brand->id)->where('owner_id', $request->user()->id)
                ->latest('id')->limit(3)->get(['uuid', 'brief', 'created_at'])
            : null;

        return response()->view('marketing.show', compact('brand', 'data', 'members', 'sheet', 'controls', 'recentCampaigns'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, Brand $brand)
    {
        return $this->change($request, $brand, 'update', function ($current) use ($request) {
            $input = $request->validate([
                'section' => ['required', Rule::in(array_keys(BrandProfile::FIELDS))],
                'data' => 'present|array',
            ]);
            $section = $input['section'];
            BrandProfile::apply($current, $section, BrandProfile::validate($section, $input['data']));
        });
    }

    public function archive(Request $request, Brand $brand)
    {
        return $this->change($request, $brand, 'archive', function ($current) {
            $current->status = $current->status === 'archived' ? 'draft' : 'archived';
        });
    }

    public function member(Request $request, Brand $brand, ?int $member = null)
    {
        return $this->change($request, $brand, 'members', function ($current) use ($request, $member) {
            if ($request->isMethod('delete')) {
                $entry = $current->members()->findOrFail($member);
                Gate::authorize('grant', [$current, (int) $entry->user_id, []]);
                $entry->delete();

                return;
            }
            abort_if($current->status === 'archived', 403);
            $fields = $request->validate([
                'email' => $member ? 'prohibited' : 'required|string|email|max:254',
                'permissions' => 'sometimes|array|list',
                'permissions.*' => ['string', 'distinct', Rule::in(array_keys(BrandMember::PERMISSIONS))],
            ]);
            $permissions = $fields['permissions'] ?? [];
            if ($member) {
                $entry = $current->members()->findOrFail($member);
            } else {
                $target = User::where('email', mb_strtolower($fields['email']))->where('is_blocked', false)->first();
                if (! $target || $current->members()->where('user_id', $target->id)->exists()) {
                    throw ValidationException::withMessages(['email' => 'Revisa que sea una cuenta activa que aún no colabore en esta marca.']);
                }
                $entry = $current->members()->make();
                $entry->user()->associate($target);
            }
            Gate::authorize('grant', [$current, (int) $entry->user_id, $permissions]);
            $entry->permissions = $permissions;
            $entry->save();
        });
    }

    public function asset(Request $request, Brand $brand, ?int $asset = null)
    {
        $path = null;
        $disk = config('filesystems.brand_disk');
        try {
            return $this->change($request, $brand, 'assets', function ($current) use ($request, $asset, &$path, $disk) {
                $item = $asset ? $current->assets()->findOrFail($asset) : $current->assets()->make();
                if ($request->isMethod('delete')) {
                    $item->delete();

                    return;
                }
                $metadata = $request->validate([
                    'type' => ['required', Rule::in(array_keys(BrandAsset::TYPES))],
                    'description' => 'nullable|string|max:1000',
                    'origin' => 'nullable|string|max:500',
                    'restrictions' => 'nullable|string|max:1500',
                    'classification' => ['sometimes', Rule::in(array_keys(BrandAsset::CLASSES))],
                    'author' => 'nullable|string|max:255', 'license' => 'nullable|string|max:1500',
                    'rights_until' => 'nullable|date_format:Y-m-d', 'in_identity' => 'sometimes|boolean',
                    'file' => $asset ? 'prohibited' : 'required|file|max:10240|mimes:jpg,jpeg,png,webp,pdf',
                ], [
                    'file.max' => 'El original no puede superar 10 MB.',
                    'file.mimes' => 'Usa una imagen JPEG, PNG, WebP o un documento PDF.',
                ]);
                $item->fill(collect($metadata)->except('file')->all());
                if ($item->isDirty(['classification', 'author', 'license', 'rights_until', 'origin', 'restrictions', 'type', 'description'])) {
                    $item->allow_local = $item->allow_external = $item->allow_training = false;
                }
                $pdf = in_array($item->type, ['manual', 'reference'], true);
                if (! $asset) {
                    $file = $request->file('file');
                    if ($file->getMimeType() !== 'application/pdf') {
                        $request->validate(['file' => 'image|mimes:jpg,jpeg,png,webp|dimensions:max_width=8192,max_height=8192']);
                    }
                    $item->mime = $file->getMimeType();
                    $item->format = $file->extension();
                    $item->size = $file->getSize();
                    $item->sha256 = hash_file('sha256', $file->getRealPath());
                    if ($item->mime !== 'application/pdf') {
                        [$item->width,$item->height] = getimagesize($file->getRealPath());
                    }
                }
                if (! $pdf && $item->mime === 'application/pdf') {
                    throw ValidationException::withMessages(['file' => 'Solo manuales y referencias admiten PDF.']);
                }
                if (! $asset) {
                    abort_unless(in_array($disk, ['brands', 's3'], true), 500);
                    $path = Storage::disk($disk)->putFile('brands/'.$current->id, $file, 'private');
                    abort_unless($path, 500, 'No se pudo guardar el original.');
                    $item->disk = $disk;
                    $item->path = $path;
                }
                $item->save();
            });
        } catch (\Throwable $error) {
            if ($path) {
                try {
                    Storage::disk($disk)->delete($path);
                } catch (\Throwable) {
                    Audit::write('brand.asset.cleanup_failed', [], 'warning');
                }
            }
            throw $error;
        }
    }

    public function download(Request $request, Brand $brand, int $asset)
    {
        Gate::authorize('view', $brand);
        $item = $brand->assets()->findOrFail($asset);
        $disk = Storage::disk($item->disk);
        abort_unless($disk->exists($item->path), 404);
        $inline = $request->boolean('preview') && in_array($item->mime, ['image/jpeg', 'image/png', 'image/webp'], true);

        return $disk->response($item->path, 'marca-'.$brand->id.'-'.$item->id.'.'.$item->format,
            ['Content-Type' => $item->mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'],
            $inline ? 'inline' : 'attachment');
    }
}
