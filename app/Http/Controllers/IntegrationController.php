<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\IntegrationGrant;
use App\Models\IntegrationIdentity;
use App\Models\User;
use App\Services\IntegrationAudit;
use App\Services\IntegrationContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

final class IntegrationController extends Controller
{
    private const SCOPE = ['destination' => 'prohibited', 'purpose' => 'prohibited', 'operation' => 'prohibited', 'owner_id' => 'prohibited'];

    private const DAYS = 'required|integer|min:1|max:365';

    private function owned()
    {
        Gate::authorize('integrations', Brand::class);

        return IntegrationIdentity::where('owner_id', auth()->id());
    }

    private function locked(string $uuid): IntegrationIdentity
    {
        $service = IntegrationIdentity::where('owner_id', auth()->id())->where('uuid', $uuid)->lockForUpdate()->firstOrFail();
        abort_unless(User::sharedLock()->find($service->owner_id)?->isActive(), 403);

        return $service;
    }

    public function index()
    {
        $owned = $this->owned();
        $identities = Schema::hasTable('integration_identities') ? $owned->latest('id')->paginate(12) : null;

        return view('marketing.integrations.index', compact('identities'));
    }

    public function show(string $identity)
    {
        $service = $this->owned()->where('uuid', $identity)->firstOrFail();
        $brands = Brand::whereHas('project', fn ($q) => $q->where('user_id', auth()->id()))
            ->whereNotIn('uuid', $service->currentGrants()->select('brand_uuid'))
            ->where('status', 'active')->orderBy('name')->get(['name', 'uuid']);
        $grants = $service->grants()->with('brand')->latest('id')->paginate(10, ['*'], 'grants')->withQueryString();
        $events = DB::table('integration_events')->where('identity_id', $service->id)
            ->latest('id')->paginate(12, ['*'], 'events')->withQueryString();

        return view('marketing.integrations.show', compact('service', 'brands', 'grants', 'events'));
    }

    public function create(Request $request)
    {
        $start = hrtime(true);
        Gate::authorize('integrations', Brand::class);
        $data = $request->validate(self::SCOPE + ['name' => 'required|string|max:100',
            'instance' => ['required', Rule::in(array_keys(IntegrationIdentity::INSTANCES))], 'days' => self::DAYS]);

        return DB::transaction(function () use ($data, $start) {
            $user = User::sharedLock()->findOrFail(auth()->id());
            abort_unless($user->isActive(), 403);
            $service = new IntegrationIdentity;
            $service->owner_id = $user->id;
            $service->name = $data['name'];
            $service->instance = $data['instance'];
            $service->destination = 'external';
            $service->active = true;
            $token = $service->issue($data['days']);
            IntegrationAudit::record($service, 'identity.create', 201, $start, actor: $user->id);

            return response()->json(['token' => $token, 'uuid' => $service->uuid,
                'url' => route('integrations.show', $service->uuid)], 201)->header('Cache-Control', 'private, no-store');
        });
    }

    public function credential(Request $request, string $identity, string $action)
    {
        $start = hrtime(true);
        $data = $request->validate(self::SCOPE + ['days' => $action === 'rotate' ? self::DAYS : 'prohibited']);

        return DB::transaction(function () use ($identity, $action, $data, $start) {
            $service = $this->locked($identity);
            abort_unless($service->active, 409);
            $result = [];
            if ($action === 'rotate') {
                $result['token'] = $service->issue($data['days']);
            } else {
                $service->token_hash = null;
                $service->revoked_at = now();
                $service->active = $action !== 'disable';
                $service->save();
            }
            $service->grants()->whereNull('revoked_at')->update(['approved_hash' => null, 'approved_by' => null, 'approved_at' => null]
                + ($action === 'disable' ? ['revoked_at' => now()] : []));
            IntegrationAudit::record($service, 'credential.'.$action, 200, $start, actor: auth()->id());

            return response()->json($result + ['url' => route('integrations.show', $identity)])->header('Cache-Control', 'private, no-store');
        });
    }

    public function grant(Request $request, string $identity)
    {
        $start = hrtime(true);
        $data = $request->validate(self::SCOPE + ['brand_uuid' => 'required|uuid', 'days' => self::DAYS, 'confirm' => 'accepted']);

        return DB::transaction(function () use ($identity, $data, $start) {
            $service = $this->locked($identity);
            abort_unless($service->valid(), 403);
            $brand = Brand::where('uuid', $data['brand_uuid'])->lockForUpdate()->firstOrFail();
            Gate::authorize('integrate', $brand);
            $existing = $service->currentGrants()->where('brand_uuid', $brand->uuid)->first();
            if ($existing) {
                return response()->json(['uuid' => $existing->uuid, 'url' => route('integrations.preview', [$identity, $existing->uuid])]);
            }
            $grant = $service->grants()->make();
            $grant->brand_uuid = $brand->uuid;
            $grant->purpose = IntegrationGrant::PURPOSE;
            $grant->destination = $service->destination;
            $grant->operation = IntegrationGrant::OPERATION;
            $grant->expires_at = now()->addDays((int) $data['days']);
            $grant->save();
            IntegrationAudit::record($service, 'grant.create', 201, $start, $grant, auth()->id());

            return response()->json(['uuid' => $grant->uuid, 'url' => route('integrations.preview', [$identity, $grant->uuid])], 201);
        });
    }

    private function proof(IntegrationIdentity $service, IntegrationGrant $access, array $projection): string
    {
        return hash_hmac('sha256', $service->uuid.$access->uuid.$projection['source_hash'].$service->token_hash, config('app.key'));
    }

    public function preview(string $identity, string $grant, IntegrationContext $context)
    {
        return DB::transaction(function () use ($identity, $grant, $context) {
            $service = $this->locked($identity);
            $access = $service->grants()->where('uuid', $grant)->sharedLock()->firstOrFail();
            $review = $context->inspect($service, $access, diagnose: true);
            $proof = isset($review['projection']) ? $this->proof($service, $access, $review['projection']) : null;

            return view('marketing.integrations.preview', compact('service', 'access', 'review', 'proof'));
        });
    }

    public function decide(Request $request, string $identity, string $grant, string $decision, IntegrationContext $context)
    {
        $start = hrtime(true);
        $data = $request->validate(self::SCOPE + ['confirm' => 'accepted', 'proof' => $decision === 'approve' ? 'required|string|size:64' : 'prohibited']);

        return DB::transaction(function () use ($identity, $grant, $decision, $context, $start, $data) {
            $service = $this->locked($identity);
            $access = $service->grants()->where('uuid', $grant)->whereNull('revoked_at')->lockForUpdate()->firstOrFail();
            $brand = $access->brand()->sharedLock()->firstOrFail();
            abort_unless($brand->project()->sharedLock()->value('user_id') === auth()->id(), 403);
            if ($decision === 'approve') {
                $review = $context->inspect($service, $access);
                abort_unless(isset($review['projection']) && $review['human'], 403);
                abort_unless(hash_equals($this->proof($service, $access, $review['projection']), $data['proof']), 409,
                    'La proyección cambió. Recarga y revísala de nuevo.');
                $access->approved_hash = $review['projection']['source_hash'];
                $access->approved_at = now();
                $access->approved_by = auth()->id();
            } else {
                $access->revoked_at = now();
            }
            $access->save();
            IntegrationAudit::record($service, 'grant.'.$decision, 200, $start, $access, auth()->id());

            return response()->json(['url' => route('integrations.show', $identity)]);
        });
    }
}
