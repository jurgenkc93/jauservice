<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use App\Models\MarketingCampaign;
use App\Services\Creative\BatchQueue;
use App\Services\Creative\ArtDirection;
use App\Services\Creative\Composition;
use App\Services\Creative\DesignEditor;
use App\Services\Creative\Generation;
use App\Services\Creative\CommercialValidator;
use App\Services\Creative\CreativeRevision;
use App\Services\Creative\Dispatch;
use App\Services\Creative\GridPlanner;
use App\Services\Creative\Studio;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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

        return app(EditorialController::class)->createView($brand, $plan);
    }

    public function store(Request $request, Brand $brand)
    {
        Gate::authorize('integrate', $brand);
        $data = $request->validate(['campana' => 'sometimes|uuid']);
        $plan = isset($data['campana']) ? $this->plans($brand)->whereUuid($data['campana'])->firstOrFail() : null;
        if (! $request->has('pieces')) {
            return app(EditorialController::class)->plan($request, $brand, $plan);
        }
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
            'count' => 'required|integer|min:1|max:'.config('creative.grid_capacity'), 'compare' => 'required|in:concepts,providers', 'provider' => 'required|in:gemini,openai',
            'pieces' => 'required|array|list|size:'.$request->integer('count'), 'pieces.*' => 'array:objetivo,visual,'.implode(',', array_keys(Studio::LIMITS)),
        ];
        foreach (['objetivo' => 90, 'visual' => 350] + Studio::LIMITS as $field => $max) {
            $rules['pieces.*.'.$field] = "required|string|max:$max";
        }
        $brief = $request->validate($rules + ($plan ? [] : $strategyRules));
        $brief['variants'] = EditorialController::variantCount($request);
        $strategy = $plan?->strategy ?? Arr::only($brief, array_keys($strategyRules));
        $brief = $brief + $strategy;
        foreach ($strategyRules as $key => $rule) {
            $brief[$key] = $strategy[$key];
        }
        $brief['grid_name'] ??= 'Parrilla inicial';
        $brief['roles'] = 'v1';
        $brief['indicator'] = Studio::pilot()['indicador'];
        $campaign = DB::transaction(function () use ($plan, $brand, $strategy, $brief) {
            $owner = ['brand_id' => $brand->id, 'owner_id' => auth()->id()];
            $plan ??= MarketingCampaign::create($owner + ['strategy' => $strategy]);

            return $plan->grids()->create($owner + ArtDirection::initialize($brand,$brief));
        });

        return redirect()->route('creative.show', [$brand, $campaign->uuid]);
    }

    public function show(Brand $brand, string $campaign)
    {
        $item = $this->owned($brand)->whereUuid($campaign)->firstOrFail();
        $plan = $this->plans($brand)->find($item->marketing_campaign_id);
        $generation = Generation::settings($brand);
        $logo = Studio::logo($brand);
        $palette = ($item->brief['roles'] ?? '') === 'v1' ? Studio::palette($brand, true) : Studio::palette($brand);
        $catalog = CommercialValidator::catalog($brand);
        $cards = $item->cards;
        $master=$item->brief['master']??ArtDirection::master($brand,$item->brief);
        $pendingMaster=session('art.'.$item->uuid);
        if($pendingMaster && ($pendingMaster['owner']!==auth()->id() || $pendingMaster['brand']!==$brand->revision || $pendingMaster['revision']!==$item->revision))$pendingMaster=null;
        $ledger=DB::table('creative_jobs')->where('campaign_id',$item->id)->where('kind','image')->where('state','done')
            ->get(['slot','version','actual_usd_cents','created_at','provider','model','reserved_usd_cents'])->keyBy(fn($j)=>$j->slot.'-'.$j->version);
        $order = $item->order();
        $history = DB::table('creative_post_versions')->where('grid_id', $item->id)->orderByDesc('version')
            ->get(['slot', 'version', 'created_at'])->groupBy('slot');
        $preview = session('studio_preview') === $item->uuid ? session('studio.'.$item->uuid) : null;
        if ($preview && ($preview['revision'] !== $item->revision || $preview['brand'] !== $brand->revision || $preview['owner'] !== auth()->id())) {
            $preview = null;
        }
        $feed = Studio::feed($order, $cards);
        $controls = $brand->controls();
        $assets = $controls['visual'] && $controls['local']
            ? $brand->assets()->whereIn('type', ['photo', 'illustration', 'reference'])->get()
                ->filter(fn ($asset) => in_array($asset->mime, ['image/png', 'image/jpeg', 'image/webp']) &&
                    $asset->permits('local', $controls, $brand->today()) && $asset->available(true))->keyBy('uuid')
            : collect();
        if ($preview) {
            foreach ($preview['changes'] as $slot => &$next) {
                $facts = CommercialValidator::review($next, $catalog, $item->brief);
                $next['price'] = $facts['price'];
                $next['terms'] = $facts['terms'];
                $next['image'] = ! empty($next['asset']) && $assets->has($next['asset'])
                    ? route('marketing.download', [$brand, $assets[$next['asset']]->id, 'preview' => 1])
                    : ($next['image'] ? route('creative.image', [$brand, $campaign, $slot, 'v' => $next['version'], 'proposal' => 1]) : null);
            }
            unset($next);
        }
        $initial = DB::table('creative_post_versions')->where('grid_id', $item->id)
            ->where('version', 1)->whereIn('slot', array_keys(array_filter($cards, fn ($c) => $c['image'] || !empty($c['asset']))))
            ->pluck('snapshot', 'slot');
        $reviews = [];
        foreach ($cards as $slot => &$card) {
            $review = Studio::analyze($cards, $slot, $catalog, $item->brief);
            if (! empty($card['asset']) && (! $assets->has($card['asset']) || $assets[$card['asset']]->classification === 'reference' || $assets[$card['asset']]->obstacle($card['date'] ?? $brand->today()))) {
                $review['errors'][] = 'El recurso original ya no está autorizado.';
            }
            $review['fingerprint'] = Studio::fingerprint($brand, $card, $review, $logo);
            if ($card['approval'] && ($review['errors'] || $card['approval']['fingerprint'] !== $review['fingerprint'])) {
                $card['state'] = 'review';
            }
            if ($card['image']) {
                $original=$card['original']??[];
                $entry=$ledger->get(($original['slot']??$slot).'-'.($original['version']??$card['version']));
                if(!$entry && !isset($card['original'])){
                    foreach($ledger as $job)if($job->slot===$slot && $job->version<=$card['version'] && (!$entry || $entry->version<$job->version))$entry=$job;
                }
                $card['receipt']=['actual'=>$entry?->actual_usd_cents,'at'=>$original['at']??$entry?->created_at,'estimated'=>$original['estimated']??$card['cost']];
                $card['image'] = route('creative.image', [$brand, $campaign, $slot, 'v' => $card['version']]);
            }
            if (! empty($card['asset']) && $assets->has($card['asset'])) {
                $card['image'] = route('marketing.download', [$brand, $assets[$card['asset']]->id, 'preview' => 1]);
            }
            if ($card['image']) {
                $snapshot = $initial->get($slot);
                $draft = $snapshot ? json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR) : $card;
                $card['sketch'] = Arr::only($draft, [...array_keys(Studio::LIMITS), 'goal', 'scene', 'layout', 'cta']);
                $card['sketch_original'] = empty($draft['image']) && empty($draft['asset']) && (bool) $snapshot;
            }
            $card['legacy_art']=!isset($card['composition']) && $card['approval'] && empty($card['approval']['engine']);
            $card['composition']??=Composition::make($master,$card,array_search(substr($slot,0,-1),$order,true));
            $card['price'] = $review['price'];
            $card['terms'] = $review['terms'];
            $reviews[$slot] = $review;
        }
        unset($card);
        $supervision=ArtDirection::supervise($master,$cards,$feed);
        $snapshot = \App\Services\Creative\GenerationStatus::snapshot($item);
        $batches = CreativeBatchController::history($item);
        $manualReview = BatchQueue::manualLedger($item)->get(['uuid', 'batch', 'slot', 'version', 'provider','state']);
        $unsettled = $batches->flatMap(fn ($b) => $b->jobs->where('state','uncertain')->pluck('slot'))
            ->merge($manualReview->where('state','!=','done')->pluck('slot'))->all();
        $jobs = DB::table('creative_jobs')->whereNull('scope_hash')->where('campaign_id', $item->id)->where('service', $item->service)
            ->whereIn('state', ['waiting', 'reserved'])->orderBy('slot')->get(['uuid', 'slot', 'state', 'expires_at', 'kind', 'provider']);

        return response()->view('marketing.creative.show', compact('supervision','master','pendingMaster','snapshot','generation','controls','unsettled','feed', 'history', 'catalog', 'preview', 'assets', 'brand', 'plan', 'item', 'cards', 'palette', 'logo', 'reviews', 'jobs', 'batches', 'manualReview'), 200, self::HEADERS);
    }

    public function image(Request $r, Brand $brand, string $campaign, string $slot)
    {
        $item = $this->owned($brand)->whereUuid($campaign)->firstOrFail();
        $card = $item->cards[$slot] ?? null;
        if ($r->has('proposal')) {
            $pending = session('studio.'.$item->uuid);
            abort_unless($pending && $pending['owner'] === auth()->id() && $pending['revision'] === $item->revision &&
                $pending['brand'] === $brand->revision && $r->boolean('proposal'), 404);
            $card = $pending['changes'][$slot] ?? null;
        }
        abort_unless($card && $card['image'] && $r->integer('v') === $card['version'], 404);

        return Storage::disk(config('filesystems.brand_disk'))->response($card['image'], 'fondo', self::HEADERS + ['Content-Type' => $card['mime'], 'X-Content-Type-Options' => 'nosniff']);
    }

    public function change(Request $r, Brand $brand, string $campaign)
    {
        return DB::transaction(function () use ($r, $brand, $campaign) {
            $brand = Brand::lockForUpdate()->findOrFail($brand->id);
            $item = $this->owned($brand)->whereUuid($campaign)->lockForUpdate()->firstOrFail();
            abort_unless($item->revision === $r->integer('revision') && $brand->revision === $r->integer('brand_revision'), 409, 'Actualiza la parrilla.');
            $data = $r->validate(['action' => 'required|in:grant,revoke,queue,select,edit,changes,regenerate,approve,cancel,move,apply,discard,restore,suggest,add_variant,renew,design,design_variants,propose_master,approve_master,sync_design,reject_design', 'slot' => 'nullable|string|max:8']);
            $action = $data['action'];
            $slot = $data['slot'] ?? '';
            if(in_array($action,['approve_master','propose_master'],true)){
                return DesignEditor::master($brand,$item,$r);
            }
            if(in_array($action,['design','design_variants','sync_design','reject_design'],true)){
                return DesignEditor::change($brand,$item,$r,$slot,$action);
            }
            if (in_array($action, ['move', 'changes', 'apply', 'discard', 'restore', 'suggest'], true)) {
                return app(EditorialController::class)->change($r, $brand, $item, $action);
            }
            $token = null;
            if ($action === 'renew') {
                $r->validate(['confirm'=>'accepted']);
                Dispatch::check($item->token_hash && $item->expires_at?->isFuture(), 'La conexión ha vencido. Crea una nueva.');
                $item->expires_at = now()->addDays(7);
            } elseif (in_array($action, ['grant', 'revoke'], true)) {
                Dispatch::check($item->service || ! BatchQueue::jobs($item)->whereIn('state', BatchQueue::LIVE)->exists(), 'Hay trabajos de marca en curso. Espera a que terminen.');
                if ($action === 'grant') {
                    $r->validate(['confirm' => 'accepted']);
                    Dispatch::check(! DB::table('creative_jobs')->where('campaign_id',$item->id)->whereIn('state',BatchQueue::LIVE)->exists(), 'Espera a que terminen los trabajos antes de volver a conectar.');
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
                if ($action === 'add_variant') {
                    Dispatch::check(! BatchQueue::uncertain($item, $slot), 'Concilia el resultado pendiente antes de crear otra variante.');
                    [$slot, $card] = Studio::alternative($cards, $slot);
                } elseif ($action === 'select') {
                    foreach ($cards as $key => $other) {
                        if (substr($key, 0, -1) === substr($slot, 0, -1) && $key !== $slot) {
                            $cards[$key]['selected'] = false;
                            if ($other['approval']) {
                                Dispatch::check($r->boolean('replace'), 'Confirma la sustitución de la propuesta aprobada.');
                                $cards[$key]['version']++;
                                $cards[$key]['approval'] = null;
                                $cards[$key]['state'] = 'review';
                            }
                        }
                    }
                    $card['selected'] = true;
                } elseif ($action === 'approve') {
                    $review = Studio::analyze($cards, $slot, CommercialValidator::catalog($brand), $item->brief);
                    if (! empty($card['asset'])) {
                        $asset = $brand->assets()->whereUuid($card['asset'])->firstOrFail();
                        Dispatch::check($brand->controls()['visual'] && ! $asset->obstacle($card['date'] ?? $brand->today()) && $asset->classification !== 'reference' && $asset->permits('local', $brand->controls(), $brand->today()) && $asset->available(true), 'Revisa los derechos de uso.');
                    }
                    $fingerprint = Studio::fingerprint($brand, $card, $review, Studio::logo($brand));
                    Dispatch::check($card['selected'] && $card['state'] !== 'error' && ! $review['errors'] && $r->boolean('reviewed'), 'Selecciona y verifica la propuesta y su alcance.');
                    abort_unless($r->input('fingerprint') === $fingerprint, 409);
                    if(isset($item->brief['master'])){
                        ArtDirection::validate($brand,$item,$card,'approval');
                    }
                    if(($card['original']['trace']['composition']['mode']??null)==='generative' || ($card['composition']['mode']??null)==='generative'){
                        $r->validate(['verified_art'=>'accepted']);
                    }
                    $card['approval'] = ['engine'=>'layers-v1','design'=>$card['composition']??null,'master'=>$item->brief['master']['version']??null,'commercial' => ['price' => $review['price'], 'terms' => $review['terms'], 'scope' => $review['scope']], 'user' => auth()->id(), 'version' => $card['version'], 'fingerprint' => $fingerprint, 'at' => now()->toIso8601String()];
                    $card['state'] = 'approved';
                } else {
                    Dispatch::check(! $card['approval'] || $r->boolean('replace'), 'Confirma la sustitución de la versión aprobada.');
                    $card['approval'] = null;
                    $card['version']++;
                    $card['state'] = 'review';
                    if ($action === 'edit') {
                        $rules = [];
                        foreach (Studio::LIMITS as $field => $max) {
                            $rules[$field] = "required|string|max:$max";
                        }
                        $card = array_replace($card, $r->validate($rules));
                        if ($r->has('product')) {
                            $input = $r->validate(['product' => 'nullable|string|max:512', 'date' => 'nullable|date_format:Y-m-d',
                                'promotion' => 'nullable|integer', 'asset' => 'nullable|uuid', 'cta' => 'required|string|max:40',
                                'scene' => 'required|string|max:350', 'goal' => 'required|string|max:90']);
                            if ($r->has('target')) {
                                $input += $r->validate(['target'=>'required|in:openai,gemini,local', 'text_target'=>'sometimes|in:gemini,local']);
                            }
                            $catalog = CommercialValidator::catalog($brand);
                            $product = $catalog['products'][$input['product']] ?? null;
                            Dispatch::check(! $input['product'] || $product, 'El producto no está autorizado.');
                            Dispatch::check(empty($input['promotion']) || ($catalog['promotions'][$input['promotion']]->product ?? '') === $input['product'], 'Revisa la promoción.');
                            if (! empty($input['date']) && ! empty($item->brief['starts'])) {
                                Dispatch::check($input['date'] >= $item->brief['starts'] && $input['date'] <= $item->brief['ends'], 'Fecha fuera de la parrilla.');
                            }
                            if (! empty($input['asset'])) {
                                $asset = $brand->assets()->whereUuid($input['asset'])->whereIn('type', ['photo', 'illustration', 'reference'])->firstOrFail();
                                Dispatch::check($brand->controls()['visual'] && $asset->permits('local', $brand->controls(), $brand->today()) &&
                                    in_array($asset->mime, ['image/png', 'image/jpeg', 'image/webp'], true) && $asset->available(true) && $asset->classification !== 'reference', 'Selecciona material autorizado para composición.');
                            }
                            if (($input['scene'] ?? $card['scene']) !== $card['scene']) {
                                CreativeRevision::resetImage($card);
                            }
                            $card = array_replace($card, $input, ['product_name'=>$product['name']??null,'source_hash' => $product['hash'] ?? null, 'show_price' => $r->boolean('show_price')]);
                            $card['layout'] ??= GridPlanner::layout('D', 0, $card['show_price']);
                            $card['prompt'] = GridPlanner::prompt($card);
                        }
                    } elseif ($action === 'cancel') {
                        DB::table('creative_jobs')->whereNull('scope_hash')->where('campaign_id', $item->id)->where('slot', $slot)
                            ->where('state', 'waiting')->update(['released_at' => now()]);
                        DB::table('creative_jobs')->whereNull('scope_hash')->where('campaign_id', $item->id)->where('slot', $slot)->whereIn('state', ['waiting', 'reserved'])->update(['state' => 'cancelled', 'updated_at' => now()]);
                        $card['state'] = 'error';
                    } else {
                        Dispatch::check($card['selected'], 'Selecciona la variante para regenerarla.');
                        $card['generation']++;
                        unset($card['original'],$card['execution']);
                        $card['image'] = null;
                        $card['provider'] = 'Simulado';
                        $card['model'] = 'Estudio v1';
                        $card['cost'] = 0;
                        unset($card['asset']);
                        if (isset($card['layout'])) {
                            $card['layout']['tone'] = ($card['layout']['tone'] + 1) % 3;
                        }
                        $card['prompt'] = (isset($card['layout']) ? GridPlanner::prompt($card) : Studio::cards($item->brief)[$slot]['prompt']).' Encuadre '.($card['generation'] % 2 ? 'frontal' : 'diagonal').'.';
                    }
                }
                if(in_array($action,['add_variant','edit','regenerate'],true) && isset($item->brief['master'])){
                    if($action==='edit' && !empty($item->brief['master']['approved'])){
                        Dispatch::check($card['goal']===$item->cards[$slot]['goal'] && ($card['product']??null)===($item->cards[$slot]['product']??null),
                            'La oferta y la función de la pieza están vinculadas a la dirección aprobada. Revisa el brief maestro.');
                    }
                    $card=ArtDirection::direct($item->brief,$cards,$item->order(),$slot,$card);
                }
                $cards[$slot] = $card;
                $item->cards = $cards;
            }
            $item->revision++;
            $item->save();
            Audit::write('creative.'.$action, ['revision' => $item->revision, 'entity' => 'creative_campaign', 'resource' => $item->id, 'action' => isset($item->cards[$slot]) ? $slot : null]);
            if ($token) {
                return response()->json(['token' => $token], 200, self::HEADERS);
            }

            return redirect()->route('creative.show',[$brand, $campaign])->withFragment($slot === 'all' ? 'dispatch' : $slot);
        });
    }
}
