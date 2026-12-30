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
            $plan?->uuid, $plan?->strategy, $grid->uuid, $grid->service, $grid->brief, $slot, $kind,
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
            if ($card['state'] === 'queued' || BatchQueue::uncertain($grid, $slot)) {
                continue;
            }
            $replacement = BatchQueue::replacement($card, $kind);
            if ($mode === 'retry') {
                if ($replacement || ! isset($retries[$slot]) || $retries[$slot]->version !== $card['version'] || $retries[$slot]->attempt >= 3) {
                    continue;
                }
            } elseif ($mode !== 'replace' && $replacement) {
                continue;
            } elseif ($mode !== 'missing' && ! in_array($slot, $slots, true)) {
                continue;
            }
            $last = $jobs->where('kind', $kind)->firstWhere('slot', $slot);
            $attempt = $last && $last->state === 'error' && $last->version === $card['version'] ? $last->attempt + 1 : 1;
            if ($attempt > 3 && $mode !== 'replace') {
                continue;
            }
            $attempts[$slot] = $mode === 'replace' ? 1 : $attempt;
            $cards[$slot] = $card;
        }
        Dispatch::check(count($cards) > 0, 'No hay variantes elegibles. Comprueba aprobaciones, intentos y resultados inciertos.');
        if (in_array($mode, ['selected', 'replace'], true)) {
            Dispatch::check(count($cards) === count($slots) && ($mode !== 'replace' || count($slots) === 1),
                'La selección cambió o requiere una regeneración individual.');
        }
        $quote = Dispatch::quote($cards, $kind, $grid->brief);
        if (! $grid->token_hash || ! $grid->expires_at?->isFuture() || ! Dispatch::contextAllowed($brand, $grid->brief, $kind)) {
            $issues[] = 'Falta acceso creativo vigente, permiso de marca o habilitación externa.';
        }
        if (count($cards) > config('creative.max_calls') || $quote['known'] > config('creative.max_usd_cents')) {
            $issues[] = 'El lote supera el límite de llamadas o de gasto.';
        }
        $lines = [];
        $catalog = CommercialValidator::catalog($brand);
        foreach ($quote['lines'] as $slot => $line) {
            $prompt = Dispatch::prompt($grid->brief, $cards[$slot], $kind);
            Dispatch::checkPrompt($prompt);
            $provider = $line['provider'];
            if (! $line['ready'] || ! preg_match('/^[a-z0-9.-]{2,100}$/D', $line['model']) || ! $line['cents']) {
                $issues[] = "Falta configurar el proveedor, modelo o tarifa de $provider.";
            }
            $totals[$provider] = ($totals[$provider] ?? 0) + $line['cents'];
            $lines[$slot] = $line + ['version' => $cards[$slot]['version'], 'prompt' => $prompt,
                'attempt' => $attempts[$slot], 'scope' => self::scope($brand, $grid, $slot, $kind, $catalog)];
        }
        $budgets = [];
        foreach ($totals as $provider => $amount) {
            $limit = Budget::limit($brand, $provider);
            $used = Budget::committed($brand, $provider, $confirm);
            if (! Budget::accepted($brand, $provider)) {
                $issues[] = "Lotes de $provider bloqueados hasta validar el piloto real de la fase 2.4 y habilitar el servicio.";
            }
            if (! $limit || $used + $amount > $limit) {
                $issues[] = "Sin presupuesto mensual suficiente para $provider.";
            }
            $budgets[$provider] = compact('limit', 'used', 'amount');
        }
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
        $until = now()->addDay()->min($grid->expires_at);
        DB::table('creative_batches')->insert(['uuid' => $preview['uuid'], 'grid_id' => $grid->id,
            'authorization' => $preview['signature'], 'estimate' => $preview['total'], 'authorized_until' => $until,
            'created_at' => now(), 'updated_at' => now()]);
        $cards = $grid->cards;
        foreach ($preview['lines'] as $slot => $line) {
            $cards[$slot]['version']++;
            $cards[$slot]['state'] = 'queued';
            $cards[$slot]['approval'] = null;
        }
        $grid->cards = $cards;
        foreach ($preview['lines'] as $slot => $line) {
            DB::table('creative_jobs')->insert([
                'uuid' => (string) Str::uuid(), 'campaign_id' => $grid->id, 'service' => $grid->service,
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
