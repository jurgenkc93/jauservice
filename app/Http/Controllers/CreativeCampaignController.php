<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use App\Models\MarketingCampaign;
use Illuminate\Support\Arr;
use App\Services\Creative\BatchQueue;
use App\Services\Creative\Dispatch;
use App\Services\Creative\Studio;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class CreativeCampaignController
{
    private const HEADERS = ['Cache-Control' => 'private, no-store'];

    private function owned(Brand $brand)
    {
        Gate::authorize('integrate', $brand);

        return CreativeCampaign::where('brand_id', $brand->id)->where('owner_id', auth()->id());
    }

    private function plans(Brand $brand)
    {
        return MarketingCampaign::where('brand_id', $brand->id)->where('owner_id', auth()->id());
    }

    public function index(Request $request, Brand $brand)
    {
        Gate::authorize('integrate', $brand);
        $data = $request->validate(['campana' => 'sometimes|uuid']);
        $plan = isset($data['campana']) ? $this->plans($brand)->whereUuid($data['campana'])->firstOrFail() : null;
        $pilot = Studio::pilot();

        return response()->view('marketing.creative.index', compact('brand', 'pilot', 'plan'), 200, self::HEADERS);
    }

    public function store(Request $request, Brand $brand)
    {
        Gate::authorize('integrate', $brand);
        $data = $request->validate(['campana' => 'sometimes|uuid']);
        $plan = isset($data['campana']) ? $this->plans($brand)->whereUuid($data['campana'])->firstOrFail() : null;
        $strategyRules = [
            'name' => 'required|string|max:90', 'objective' => 'required|string|max:250', 'audience' => 'required|string|max:180',
            'offer' => 'required|string|max:180', 'cta' => 'required|string|max:40',
        ];
        $rules = [
            'grid_name' => ($plan ? 'required' : 'nullable').'|string|max:90',
            'starts' => 'nullable|required_with:ends|date_format:Y-m-d',
            'ends' => 'nullable|required_with:starts|date_format:Y-m-d|after_or_equal:starts',
            'dates' => 'sometimes|array|list|max:'.$request->integer('count'),
            'dates.*' => 'nullable|date_format:Y-m-d'.($request->filled('starts') ? '|after_or_equal:starts|before_or_equal:ends' : ''),
            'channel' => 'required|in:Instagram,Facebook,Ambos',
            'count' => 'required|integer|between:1,3', 'compare' => 'required|in:concepts,providers', 'provider' => 'required|in:gemini,openai',
            'pieces' => 'required|array|list|size:'.$request->integer('count'), 'pieces.*' => 'array:objetivo,visual,'.implode(',', array_keys(Studio::LIMITS)),
        ];
        foreach (['objetivo' => 90, 'visual' => 350] + Studio::LIMITS as $field => $max) {
            $rules['pieces.*.'.$field] = "required|string|max:$max";
        }
        $brief = $request->validate($rules + ($plan ? [] : $strategyRules));
        $strategy = $plan?->strategy ?? Arr::only($brief, array_keys($strategyRules));
        $brief = $strategy + $brief;
        $brief['grid_name'] ??= 'Parrilla inicial';
        $brief['roles'] = 'v1';
        $brief['indicator'] = Studio::pilot()['indicador'];
        $campaign = DB::transaction(function () use ($plan, $brand, $strategy, $brief) {
            $owner = ['brand_id' => $brand->id, 'owner_id' => auth()->id()];
            $plan ??= MarketingCampaign::create($owner + ['strategy' => $strategy]);

            return $plan->grids()->create($owner + ['brief' => $brief, 'cards' => Studio::cards($brief)]);
        });

        return redirect()->route('creative.show', [$brand, $campaign->uuid]);
    }

    public function show(Brand $brand, string $campaign)
    {
        $item = $this->owned($brand)->whereUuid($campaign)->firstOrFail();
        $plan = $this->plans($brand)->find($item->marketing_campaign_id);
        $logo = Studio::logo($brand);
        $palette = Studio::palette($brand);
        $catalog = Studio::catalog();
        $cards = $item->cards;
        ksort($cards);
        $reviews = [];
        foreach ($cards as $slot => &$card) {
            $review = Studio::analyze($cards, $slot, $catalog, $item->brief);
            $review['fingerprint'] = Studio::fingerprint($brand, $card, $review, $logo);
            if ($card['approval'] && ($review['errors'] || $card['approval']['fingerprint'] !== $review['fingerprint'])) {
                $card['state'] = 'review';
            }
            if ($card['image']) {
                $card['image'] = route('creative.image', [$brand, $campaign, $slot, 'v' => $card['version']]);
            }
            $reviews[$slot] = $review;
        }
        unset($card);
        $batches = CreativeBatchController::history($item);
        $manualReview = BatchQueue::unsettledManual($item)->get(['uuid', 'batch', 'slot', 'version', 'provider']);
        $jobs = DB::table('creative_jobs')->whereNull('scope_hash')->where('campaign_id', $item->id)->where('service', $item->service)
            ->whereIn('state', ['waiting', 'reserved'])->orderBy('slot')->get(['uuid', 'slot', 'state', 'expires_at', 'kind', 'provider']);

        return response()->view('marketing.creative.show', compact('brand', 'plan', 'item', 'cards', 'palette', 'logo', 'reviews', 'jobs', 'batches', 'manualReview'), 200, self::HEADERS);
    }

    public function image(Request $r, Brand $brand, string $campaign, string $slot)
    {
        $item = $this->owned($brand)->whereUuid($campaign)->firstOrFail();
        $card = $item->cards[$slot] ?? null;
        abort_unless($card && $card['image'] && $r->integer('v') === $card['version'], 404);

        return Storage::disk(config('filesystems.brand_disk'))->response($card['image'], 'fondo', self::HEADERS + ['Content-Type' => $card['mime'], 'X-Content-Type-Options' => 'nosniff']);
    }

    public function change(Request $r, Brand $brand, string $campaign)
    {
        return DB::transaction(function () use ($r, $brand, $campaign) {
            $brand = Brand::lockForUpdate()->findOrFail($brand->id);
            $item = $this->owned($brand)->whereUuid($campaign)->lockForUpdate()->firstOrFail();
            abort_unless($item->revision === $r->integer('revision') && $brand->revision === $r->integer('brand_revision'), 409, 'Actualiza la parrilla.');
            $data = $r->validate(['action' => 'required|in:grant,revoke,queue,select,edit,changes,regenerate,approve,cancel', 'slot' => 'nullable|string|max:8']);
            $action = $data['action'];
            $slot = $data['slot'] ?? '';
            $token = null;
            if (in_array($action, ['grant', 'revoke'], true)) {
                if ($action === 'grant') {
                    $r->validate(['confirm' => 'accepted']);
                    $token = 'mkt_'.bin2hex(random_bytes(32));
                }
                BatchQueue::cancel($item, revoke: true);
                $item->service = $token ? (string) Str::uuid() : null;
                $item->token_hash = $token ? hash('sha256', $token) : null;
                $item->expires_at = $token ? now()->addDays(7) : null;
                $cards = $item->cards;
                foreach ($cards as &$card) {
                    if ($card['state'] === 'queued') {
                        $card['state'] = 'error';
                    }
                }
                unset($card);
                $item->cards = $cards;
                DB::table('creative_jobs')->whereNull('scope_hash')->where('campaign_id', $item->id)->where('state', 'waiting')
                    ->update(['released_at' => now()]);
                DB::table('creative_jobs')->whereNull('scope_hash')->where('campaign_id', $item->id)->whereIn('state', ['waiting', 'reserved'])->update(['state' => 'revoked', 'updated_at' => now()]);
            } elseif ($action === 'queue') {
                $input = $r->validate(['slot' => 'required|string|max:8', 'kind' => 'required|in:text,image', 'calls' => 'required|integer|between:1,6',
                    'budget' => 'nullable|integer|min:0|max:6000000', 'digest' => 'required|string|size:64', 'consent' => 'accepted']);
                Dispatch::queue($item, $brand, $input + ['unknown' => $r->boolean('unknown'), 'replace' => $r->boolean('replace'), 'budget' => 0]);
            } else {
                $cards = $item->cards;
                abort_unless(isset($cards[$slot]), 404);
                $card = $cards[$slot];
                abort_unless($card['version'] === $r->integer('version'), 409);
                Dispatch::check(($card['state'] === 'queued') === ($action === 'cancel'), 'Resuelve la solicitud pendiente primero.');
                if ($action === 'cancel' && BatchQueue::jobs($item)->where('slot', $slot)->whereIn('state', BatchQueue::LIVE)->exists()) {
                    abort_if(BatchQueue::jobs($item)->where('slot', $slot)->where('state', 'sent')->exists(), 409);
                    BatchQueue::cancel($item, slot: $slot);

                    return redirect()->route('creative.show', [$brand, $campaign])->withFragment('batches');
                }
                if ($action === 'select') {
                    foreach ($cards as $key => $other) {
                        if (substr($key, 0, 3) === substr($slot, 0, 3) && $key !== $slot) {
                            $cards[$key]['selected'] = false;
                            if ($other['approval']) {
                                $cards[$key]['approval'] = null;
                                $cards[$key]['state'] = 'review';
                            }
                        }
                    }
                    $card['selected'] = true;
                } elseif ($action === 'approve') {
                    $review = Studio::analyze($cards, $slot, Studio::catalog(), $item->brief);
                    $fingerprint = Studio::fingerprint($brand, $card, $review, Studio::logo($brand));
                    Dispatch::check($card['selected'] && $card['state'] !== 'error' && ! $review['errors'] && $r->boolean('reviewed'), 'Selecciona y verifica la propuesta y su alcance.');
                    abort_unless($r->input('fingerprint') === $fingerprint, 409);
                    $card['approval'] = ['user' => auth()->id(), 'version' => $card['version'], 'fingerprint' => $fingerprint, 'at' => now()->toIso8601String()];
                    $card['state'] = 'approved';
                } else {
                    $card['approval'] = null;
                    $card['version']++;
                    $card['state'] = 'review';
                    if ($action === 'edit') {
                        $rules = [];
                        foreach (Studio::LIMITS as $field => $max) {
                            $rules[$field] = "required|string|max:$max";
                        }
                        $card = array_replace($card, $r->validate($rules));
                    } elseif ($action === 'changes') {
                        $card['note'] = $r->validate(['note' => 'required|string|max:240'])['note'];
                        $card['state'] = 'draft';
                    } elseif ($action === 'cancel') {
                        DB::table('creative_jobs')->whereNull('scope_hash')->where('campaign_id', $item->id)->where('slot', $slot)
                            ->where('state', 'waiting')->update(['released_at' => now()]);
                        DB::table('creative_jobs')->whereNull('scope_hash')->where('campaign_id', $item->id)->where('slot', $slot)->whereIn('state', ['waiting', 'reserved'])->update(['state' => 'cancelled', 'updated_at' => now()]);
                        $card['state'] = 'error';
                    } else {
                        Dispatch::check($card['selected'], 'Selecciona la variante para regenerarla.');
                        $card['generation']++;
                        $card['image'] = null;
                        $card['provider'] = 'Simulado';
                        $card['model'] = 'Estudio v1';
                        $card['cost'] = 0;
                        $card['prompt'] = Studio::cards($item->brief)[$slot]['prompt'].' Encuadre '.($card['generation'] % 2 ? 'frontal' : 'diagonal').'.';
                    }
                }
                $cards[$slot] = $card;
                $item->cards = $cards;
            }
            $item->revision++;
            $item->save();
            Audit::write('creative.'.$action, ['revision' => $item->revision, 'entity' => 'creative_campaign', 'resource' => $item->id, 'action' => isset($item->cards[$slot]) ? $slot : null]);
            if ($token) {
                return response()->json(['token' => $token],200,self::HEADERS);
            }

            return redirect()->route('creative.show',[$brand, $campaign])->withFragment($slot === 'all' ? 'dispatch' : $slot);
        });
    }
}
