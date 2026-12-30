<?php

namespace App\Services\Creative;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use App\Services\BrandHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class BatchAuthorization
{
    public static function scope(Brand $brand, CreativeCampaign $grid, string $slot, string $kind, ?array $catalog = null): string
    {
        $plan = $grid->marketingCampaign;
        $card = $grid->cards[$slot];
        $line = Dispatch::quote([$slot => $card], $kind, $grid->brief)['lines'][$slot];
        $review = Studio::analyze($grid->cards, $slot, $catalog ?? CommercialValidator::catalog($brand), $grid->brief);
        $data = [$brand->uuid, $brand->revision, $brand->status, $brand->controls(), $grid->owner_id,
            $plan?->uuid, $plan?->strategy, $grid->uuid, Generation::access($brand, $grid)['service'], $grid->brief, $slot, $kind,
            Studio::fingerprint($brand, $card, $review, Studio::logo($brand)), $line,
            Budget::rule($brand, $line['provider']), config('creative.max_calls'), config('creative.max_usd_cents')];

        return hash('sha256', json_encode(BrandHistory::canonical($data), JSON_THROW_ON_ERROR));
    }

    public static function preview(Brand $brand, CreativeCampaign $grid, array $input, bool $confirm = false): array
    {
        $plan = $grid->marketingCampaign;
        abort_unless($plan && $plan->brand_id === $brand->id && $plan->owner_id === $grid->owner_id, 409);
        $kind = $input['kind'];
        $mode = $input['mode'];
        $replace = in_array($mode, ['replace', 'regenerate'], true);
        $slots = $input['slots'] ?? [];
        $cards = [];
        $retries = [];
        $issues = [];
        $totals = [];
        $attempts = [];
        $jobs = DB::table('creative_jobs')->where('campaign_id', $grid->id)->orderByDesc('version')->get();
        if ($mode === 'retry') {
            $retries = $jobs->where('batch', $input['retry'])->whereNotNull('scope_hash')->where('kind', $kind)
                ->where('state', 'error')->whereNotNull('released_at')->keyBy('slot');
        }
        foreach ($grid->cards as $slot => $card) {
            if ($mode === 'missing' && ($kind === 'image' ? $card['target'] : ($card['text_target'] ?? 'gemini')) === 'local') {
                continue;
            }
            if ($card['state'] === 'queued' || BatchQueue::uncertain($grid, $slot)) {
                continue;
            }
            $replacement = BatchQueue::replacement($card, $kind);
            if ($mode === 'retry') {
                if ($replacement || ! isset($retries[$slot]) || $retries[$slot]->version !== $card['version'] || $retries[$slot]->attempt >= 3) {
                    continue;
                }
            } elseif ($replace && (! $replacement || ($mode === 'regenerate' && $card['approval']))) {
                continue;
            } elseif (! $replace && $replacement) {
                continue;
            } elseif ($mode !== 'missing' && ! in_array($slot, $slots, true)) {
                continue;
            }
            $last = $jobs->where('kind', $kind)->firstWhere('slot', $slot);
            $attempt = $last && $last->state === 'error' && $last->version === $card['version'] ? $last->attempt + 1 : 1;
            if ($attempt > 3 && ! $replace) {
                continue;
            }
            $attempts[$slot] = $replace ? 1 : $attempt;
            $cards[$slot] = $card;
        }
        Dispatch::check(count($cards) > 0, 'No hay variantes elegibles. Comprueba aprobaciones, intentos y resultados inciertos.');
        if (in_array($mode, ['selected', 'replace', 'regenerate'], true)) {
            Dispatch::check(count($cards) === count($slots) && ($mode !== 'replace' || count($slots) === 1),
                'Revisa la selección. Para regenerar varias, elige solo resultados sin aprobar.');
        }
        ArtDirection::prepare($brand,$grid,array_keys($cards));
        $cards=array_intersect_key($grid->cards,$cards);
        $quote = Dispatch::quote($cards, $kind, $grid->brief);
        $issues = Generation::obstacles($brand, $grid, $kind);
        if (count($cards) > config('creative.max_calls')) {
            $issues[] = 'Selecciona hasta '.config('creative.max_calls').' solicitudes por vez.';
        }
        if ($quote['known'] > config('creative.max_usd_cents')) {
            $issues[] = 'El importe supera el máximo autorizado por lote de '.Budget::usd(config('creative.max_usd_cents')).'. Reduce la selección.';
        }
        $lines = [];
        $catalog = CommercialValidator::catalog($brand);
        foreach ($quote['lines'] as $slot => $line) {
            ArtDirection::validate($brand,$grid,$cards[$slot],$kind);
            $prompt = Dispatch::prompt($grid->brief, $cards[$slot], $kind);
            Dispatch::checkPrompt($prompt);
            $provider = $line['provider'];
            $label = Generation::LABELS[$provider];
            if (! $line['ready']) {
                $issues[] = "$label aún no está habilitado para este recurso.";
            }
            if (! preg_match('/^[a-z0-9.-]{2,100}$/D', $line['model'])) {
                $issues[] = "Revisa el modelo configurado para $label.";
            }
            if (! $line['cents']) {
                $issues[] = "Falta una tarifa verificable de $label. No se puede estimar el gasto.";
            }
            $totals[$provider] = ($totals[$provider] ?? 0) + $line['cents'];
            $lines[$slot] = $line + ['version' => $cards[$slot]['version'], 'prompt' => $prompt,
                'attempt' => $attempts[$slot], 'scope' => self::scope($brand, $grid, $slot, $kind, $catalog)];
        }
        $budgets = [];
        foreach ($totals as $provider => $amount) {
            $limit = min(Budget::limit($brand, $provider), Generation::settings($brand)['caps'][$provider] ?? PHP_INT_MAX);
            $balance = Budget::balance($brand, $provider, $confirm);
            $used = $balance['spent'] + $balance['reserved'];
            $label = Generation::LABELS[$provider];
            if (! Budget::pilot($brand, $provider)) {
                $issues[] = "Antes de automatizar con $label, genera una imagen de prueba y verifica el resultado y el cobro con el titular.";
            }
            if (! $limit) {
                $issues[] = "Falta autorizar el presupuesto mensual de $label.";
            } elseif ($used + $amount > $limit) {
                $issues[] = "Sin presupuesto mensual suficiente para $label. Revisa el saldo y las reservas.";
            }
            if ($balance['unknown']) {
                $issues[] = "Hay importes sin confirmar en $label. Concilia los cobros antes de continuar.";
            }
            $budgets[$provider] = compact('limit', 'used', 'amount') + $balance;
        }
        $issues = array_merge($issues, Budget::issues($brand, $grid, $lines, $confirm));
        $total = $quote['total'];
        $month = Budget::month($brand);
        $uuid = $confirm ? $input['uuid'] : (string) Str::uuid();
        $until = $confirm ? (int) $input['until'] : now()->addMinutes(15)->timestamp;
        $retry = $input['retry'] ?? null;
        $issues = array_values(array_unique($issues));
        $signature = hash_hmac('sha256', json_encode([$uuid, $grid->revision, $mode, $kind, $lines, $month,
            $total, $budgets, $retry, $until, $issues], JSON_THROW_ON_ERROR), config('app.key'));

        return compact('uuid', 'until', 'mode', 'kind', 'lines', 'budgets', 'total', 'month', 'retry', 'issues', 'signature');
    }

    // La transacción del controlador ya bloqueó marca y parrilla.
    public static function confirm(Brand $brand, CreativeCampaign $grid, array $input): void
    {
        $preview = self::preview($brand, $grid, $input, true);
        Dispatch::check(! $preview['issues'], implode(' ', $preview['issues']));
        abort_unless(hash_equals($preview['signature'], $input['signature']) && now()->timestamp < $preview['until']
            && $preview['total'] === (int) $input['budget'], 409, 'Repite la vista previa.');
        $access = Generation::access($brand, $grid);
        $until = now()->addDay()->min($access['until']);
        DB::table('creative_batches')->insert(['uuid' => $preview['uuid'], 'grid_id' => $grid->id,
            'authorization' => $preview['signature'], 'estimate' => $preview['total'], 'authorized_until' => $until,
            'created_at' => now(), 'updated_at' => now()]);
        $cards = $grid->cards;
        foreach ($preview['lines'] as $slot => $line) {
            $cards[$slot]['execution']=ArtDirection::trace($brand,$grid,$cards[$slot],$line,$preview['kind']);
            $cards[$slot]['version']++;
            $cards[$slot]['state'] = 'queued';
            $cards[$slot]['approval'] = null;
        }
        $grid->cards = $cards;
        foreach ($preview['lines'] as $slot => $line) {
            DB::table('creative_jobs')->insert([
                'uuid' => (string) Str::uuid(), 'campaign_id' => $grid->id, 'service' => $access['service'],
                'batch' => $preview['uuid'], 'kind' => $preview['kind'], 'slot' => $slot,
                'version' => $cards[$slot]['version'], 'brand_revision' => $brand->revision,
                'provider' => $line['provider'], 'model' => $line['model'], 'reserved_usd_cents' => $line['cents'],
                'budget_month' => $preview['month'], 'attempt' => $line['attempt'],
                'scope_hash' => self::scope($brand, $grid, $slot, $preview['kind']),
                'state' => 'waiting', 'expires_at' => $until, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $grid->revision++;
        $grid->save();
    }
}
