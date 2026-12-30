<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use App\Services\Creative\BatchQueue;
use App\Services\Creative\ArtDirection;
use App\Services\Creative\Budget;
use App\Services\Creative\Dispatch;
use App\Services\Creative\Gemini;
use App\Services\Creative\OpenAI;
use App\Services\Creative\Studio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class CreativeJobController
{
    public function next(Request $request)
    {
        return $this->handle($request, 'next');
    }

    public function send(Request $request)
    {
        return $this->handle($request, 'send');
    }

    public function claim(Request $request)
    {
        return $this->handle($request, 'claim');
    }

    public function result(Request $request)
    {
        return $this->handle($request, 'result');
    }

    private function handle(Request $r, string $operation)
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        try {
            abort_if((int) $r->header('Content-Length') > ($operation === 'result' ? 8500000 : 1024), 413);
            $token = $r->bearerToken();
            abort_unless(is_string($token) && preg_match('/^mk[ta]_[a-f0-9]{64}$/D', $token), 401);
            abort_unless($r->isJson(), 422);
            $hash = hash('sha256', $token);
            $worker = str_starts_with($token, 'mka_');
            $brandId = $worker ? DB::table('creative_brand_settings')->where('token_hash', $hash)->value('brand_id')
                : CreativeCampaign::where('token_hash', $hash)->value('brand_id');
            abort_unless($brandId, 401);
            $value = DB::transaction(function () use ($r, $operation, $hash, $brandId, $worker) {
                $claim = $operation === 'claim';
                $brand = Brand::lockForUpdate()->findOrFail($brandId);
                $providerList = $r->input('providers', ['gemini']);
                if ($operation === 'next') {
                    abort_unless(is_array($providerList) && array_is_list($providerList) && count($providerList) >= 1 && count($providerList) <= 2
                        && collect($providerList)->every(fn ($p) => in_array($p, ['gemini', 'openai'], true)), 422);
                }
                if ($worker) {
                    abort_if($claim, 403);
                    $credential = DB::table('creative_brand_settings')->where('brand_id', $brandId)
                        ->where('owner_id', $brand->project->user_id)->where('token_hash', $hash)->first();
                    abort_unless($credential && $credential->service && now()->lt($credential->expires_at), 401);
                    $service = $credential->service;
                    $allowedJobs = DB::table('creative_jobs')->where('service', $service)->whereNotNull('scope_hash')
                        ->whereIn('campaign_id', CreativeCampaign::where('brand_id', $brandId)->where('owner_id', $credential->owner_id)
                            ->whereNull('service')->select('id'));
                    if ($operation === 'next') {
                        if ((clone $allowedJobs)->whereIn('state', ['reserved', 'sent'])->where('expires_at', '>', now())->exists()) {
                            return ['status' => 'busy'];
                        }
                        $id = $allowedJobs->whereIn('state', BatchQueue::LIVE)->whereIn('provider', $providerList)
                            ->orderBy('created_at')->orderBy('uuid')->value('campaign_id');
                        if (! $id) {
                            return ['status' => 'empty'];
                        }
                    } else {
                        abort_unless(is_string($r->input('job')) && Str::isUuid($r->input('job')), 422);
                        $id = $allowedJobs->where('uuid', $r->input('job'))->value('campaign_id');
                        abort_unless($id, 404);
                    }
                    $campaign = CreativeCampaign::where('brand_id', $brandId)->whereNull('service')->lockForUpdate()->findOrFail($id);
                } else {
                    $campaign = CreativeCampaign::where('brand_id', $brandId)->where('token_hash', $hash)->lockForUpdate()->first();
                    abort_unless($campaign && $campaign->expires_at?->isFuture(), 401);
                    $service = $campaign->service;
                }
                $owner = $brand->project->owner;
                abort_unless($owner && $owner->id === $campaign->owner_id && $owner->can('integrate', $brand), 403);
                if ($operation === 'next') {
                    return BatchQueue::next($brand, $campaign, $providerList);
                }
                abort_unless(is_string($r->input('job')) && Str::isUuid($r->input('job')), 422);
                $query = DB::table('creative_jobs')->where('campaign_id', $campaign->id)->where('service', $service)->where('uuid', $r->input('job'));
                $job = (clone $query)->lockForUpdate()->first();
                abort_unless($job, 404);
                $auto = $job->scope_hash !== null;
                abort_if(($auto && $claim) || (! $auto && $operation === 'send'), 409);
                $cards = $campaign->cards;
                $card = $cards[$job->slot];
                $config = config('creative.providers.'.($job->kind === 'text' ? 'text' : $job->provider));
                abort_unless(Dispatch::contextAllowed($brand, $campaign->brief, $job->kind) && $config['ready'] && $config['model'] === $job->model, 403);
                abort_unless($brand->revision === $job->brand_revision && $card['version'] === $job->version, 409);
                if (! $claim) {
                    abort_unless($r->input('brand') === $brand->uuid && is_string($r->input('lease')) && $job->lease_hash && hash_equals($job->lease_hash, hash('sha256', $r->input('lease'))), 403);
                    if ($operation === 'send') {
                        return BatchQueue::send($brand, $campaign, $job);
                    }
                    if (in_array($job->state, ['done', 'error', 'uncertain'], true)) {
                        return ['status' => $job->state];
                    }
                }
                if ($auto && $job->state === 'sent' && (now()->gte($job->expires_at) || ! BatchQueue::valid($brand, $campaign, $job, true))) {
                    BatchQueue::stop($campaign, $job, 'uncertain');

                    return ['status' => 'expired'];
                }
                abort_unless($job->state === ($claim ? 'waiting' : ($auto ? 'sent' : 'reserved')) && $card['state'] === 'queued', 409);
                if (now()->gte($job->expires_at)) {
                    $query->update(['state' => 'expired', 'released_at' => $claim ? now() : null, 'updated_at' => now()]);
                    $cards[$job->slot]['state'] = 'error';
                    $campaign->update(['cards' => $cards, 'revision' => $campaign->revision + 1]);

                    return ['status' => 'expired'];
                }
                if ($claim) {
                    abort_if(DB::table('creative_jobs')->where('campaign_id', $campaign->id)->whereIn('state', ['reserved', 'sent'])
                        ->where('expires_at', '>', now())->exists(), 409);
                    abort_if($job->budget_month && $job->budget_month !== Budget::month($brand), 409);
                    abort_unless(Budget::withinCaps($brand, $campaign, $job, true), 409);
                    ArtDirection::validate($brand,$campaign,$card,$job->kind);
                    $quote = Dispatch::quote([$job->slot => $card], $job->kind, $campaign->brief);
                    abort_unless($quote['lines'][$job->slot] == $card['request'] && $quote['known'] <= config('creative.max_usd_cents'), 409);
                    $lease = bin2hex(random_bytes(32));
                    abort_unless($query->where('state', 'waiting')->update(['state' => 'reserved', 'lease_hash' => hash('sha256', $lease), 'expires_at' => now()->addMinutes(10), 'updated_at' => now()]) === 1, 409);
                    $provider = $job->provider === 'gemini' ? new Gemini : new OpenAI;
                    $prompt = Dispatch::prompt($campaign->brief, $card, $job->kind);

                    return ['job' => $job->uuid, 'brand' => $brand->uuid, 'lease' => $lease, 'provider' => $job->provider, 'model' => $job->model, 'kind' => $job->kind, 'body' => $provider->body($job->model, $prompt, $job->kind)];
                }
                if ($auto && in_array($r->input('status'), ['uncertain', 'error'], true)) {
                    BatchQueue::stop($campaign, $job, 'uncertain');

                    return ['status' => 'uncertain'];
                }
                abort_unless(in_array($r->input('status'), ['ok', 'error'], true), 422);
                $success = $r->input('status') === 'ok';
                if ($success && $job->kind === 'text') {
                    $rules = ['copy' => 'required|array:estrategia,'.implode(',', array_keys(Studio::LIMITS)),
                        'copy.estrategia' => 'required|array:audiencia,objetivo,propuesta,indicador'];
                    if (! empty($campaign->brief['art_suggestions']) && $brand->controls()['visual']) {
                        $rules['copy'] .= ',direccion';
                        $rules['copy.direccion'] = 'sometimes|string|in:A,B,C,D,E,F';
                    }
                    foreach (['audiencia', 'objetivo', 'propuesta', 'indicador'] as $field) {
                        $rules['copy.estrategia.'.$field] = 'required|string|max:250';
                    }
                    foreach (Studio::LIMITS as $k => $max) {
                        $rules['copy.'.$k] = "required|string|max:$max";
                    }
                    abort_if(Validator::make($r->all(), $rules)->fails(), 422);
                    unset($card['direccion']);
                    $card = array_replace($card, $r->input('copy'));
                    $card['copy_model'] = $job->model;
                    $card['copy_cost'] = $job->reserved_usd_cents;
                } elseif ($success) {
                    $encoded = $r->input('image');
                    abort_unless(is_string($encoded) && strlen($encoded) <= 8400000, 422);
                    $bytes = base64_decode($encoded, true);
                    $size = $bytes ? @getimagesizefromstring($bytes) : false;
                    abort_unless($size && in_array($size['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)
                        && (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) === $size['mime']
                        && min($size[0], $size[1]) >= 512 && max($size[0], $size[1]) <= 4096, 422);
                    $path = "creative/{$brand->uuid}/{$campaign->uuid}/{$job->uuid}";
                    abort_unless(Storage::disk(config('filesystems.brand_disk'))->put($path, $bytes, 'private'), 500);
                    unset($card['asset']);
                    $card['image'] = $path;
                    $card['mime'] = $size['mime'];
                    $card['original'] = ['width'=>$size[0],'height'=>$size[1],'at'=>now()->toIso8601String(),
                        'version'=>$card['version'],'slot'=>$job->slot,'prompt'=>$card['prompt'],'provider'=>$job->provider,
                        'model'=>$job->model,'estimated'=>$job->reserved_usd_cents,'trace'=>$card['execution']??null,
                        'checks'=>['decoded'=>true,'dimensions'=>true,'human_review'=>true]];
                    $card['provider'] = $job->provider;
                    $card['model'] = $job->model;
                    $card['cost'] = $job->reserved_usd_cents;
                }
                $card['state'] = $success ? 'review' : 'error';
                if ($success && $job->kind === 'text' && isset($campaign->brief['master'])) {
                    $card=ArtDirection::direct($campaign->brief,$cards,$campaign->order(),$job->slot,$card);
                }
                $cards[$job->slot] = $card;
                $campaign->update(['cards' => $cards, 'revision' => $campaign->revision + 1]);
                $state = $success ? 'done' : 'error';
                $query->update(['state' => $state, 'updated_at' => now()]);

                if ($auto) {
                    BatchQueue::notify($job->batch);
                }

                return ['status' => $state];
            }, 3);

            return response()->json($value, ($value['status'] ?? '') === 'expired' ? 409 : 200, $headers);
        } catch (\Throwable $e) {
            $code = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            return response()->json(['error' => 'creative_request_failed'], $code, $headers);
        }
    }
}
