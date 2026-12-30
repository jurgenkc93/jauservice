<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\MarketingCampaign;
use App\Services\Creative\BatchQueue;
use App\Services\Creative\Dispatch;
use App\Services\Creative\Generation;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class GenerationController
{
    public function save(Request $r, Brand $brand)
    {
        return DB::transaction(function () use ($r, $brand) {
            $brand = Brand::lockForUpdate()->findOrFail($brand->id);
            Gate::authorize('integrate', $brand);
            abort_unless($brand->project->user_id === auth()->id(), 403);
            $input = $r->validate(['operation' => 'required|in:settings,connect,renew,disconnect',
                'revision' => 'required|integer', 'confirm' => 'accepted', 'plan' => 'nullable|uuid']);
            $settings = Generation::settings($brand);
            abort_unless($settings['revision'] === $r->integer('revision'), 409);
            $plan = $r->filled('plan') ? MarketingCampaign::where('brand_id', $brand->id)->where('owner_id', auth()->id())
                ->whereUuid($input['plan'])->firstOrFail() : null;
            $op = $input['operation'];
            $changes = ['revision' => $settings['revision'] + 1, 'updated_at' => now(), 'owner_id' => auth()->id()];
            $secret = null;
            if ($op === 'settings') {
                $data = $r->validate(['image' => 'required|in:openai,gemini,local', 'text' => 'required|in:gemini,local',
                    'variants' => 'required|integer|between:1,4', 'caps' => 'sometimes|array:brand,openai,gemini,campaign,batch,request',
                    'caps.*' => ['nullable', 'regex:/^\d{1,7}(\.\d{1,2})?$/D']]);
                $caps = $settings['caps'];
                foreach ($data['caps'] ?? [] as $name => $value) {
                    if ($name === 'campaign') {
                        abort_unless($plan, 422);
                        $name = 'campaign_'.$plan->id;
                    }
                    if ($value === null) {
                        unset($caps[$name]);
                    } else {
                        [$whole,$fraction] = array_pad(explode('.', (string) $value), 2, '');
                        $caps[$name] = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
                    }
                }
                $changes += ['image' => $data['image'], 'text' => $data['text'], 'variants' => $data['variants'],
                    'caps' => json_encode($caps, JSON_THROW_ON_ERROR)];
            } elseif ($op === 'renew') {
                Dispatch::check($settings['service'] && $settings['until']?->isFuture(), 'La conexión venció. Crea una nueva.');
                $changes['expires_at'] = now()->addDays(30);
            } else {
                if ($settings['service']) {
                    Dispatch::check(! DB::table('creative_jobs')->where('service', $settings['service'])
                        ->whereIn('state', BatchQueue::LIVE)->exists(), 'Termina los trabajos en curso antes de cambiar la conexión.');
                }
                $connect = $op === 'connect';
                if ($connect) {
                    Dispatch::check(config('creative.enabled') && ! $settings['until']?->isFuture(), 'Comprueba el servicio y la conexión vigente.');
                    $secret = 'mka_'.bin2hex(random_bytes(32));
                }
                $changes += ['service' => $connect ? (string) Str::uuid() : null,
                    'expires_at' => $connect ? now()->addDays(30) : null, 'token_hash' => $secret ? hash('sha256', $secret) : null];
            }
            if (! $settings['revision']) {
                $changes['created_at'] = now();
            }
            DB::table('creative_brand_settings')->updateOrInsert(['brand_id' => $brand->id], $changes);
            Audit::write('creative.brand.'.$op, ['entity' => 'brand', 'resource' => $brand->id, 'revision' => $changes['revision']]);

            return $secret ? response()->json(['token' => $secret], 200, ['Cache-Control' => 'private, no-store'])
                : back()->with('generation_notice', 'Configuración de generación actualizada.');
        });
    }
}
