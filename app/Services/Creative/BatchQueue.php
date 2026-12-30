<?php

namespace App\Services\Creative;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use Illuminate\Support\Facades\DB;

final class BatchQueue
{
    public const LIVE = ['waiting', 'reserved', 'sent'];

    public const STATES = ['waiting' => 'Pendiente', 'reserved' => 'Pendiente', 'sent' => 'Generando',
        'done' => 'Generada', 'error' => 'Error', 'cancelled' => 'Cancelada', 'uncertain' => 'Resultado incierto',
        'charged' => 'Conciliado con cargo'];

    public static function jobs(CreativeCampaign $grid)
    {
        return DB::table('creative_jobs')->where('campaign_id', $grid->id)->whereNotNull('scope_hash');
    }

    public static function uncertain(CreativeCampaign $grid, string $slot): bool
    {
        return self::jobs($grid)->where('slot', $slot)->where('state', 'uncertain')->exists()
            || self::unsettledManual($grid)->where('slot', $slot)->exists();
    }

    public static function unsettledManual(CreativeCampaign $grid)
    {
        // JS-MKT-001 recibe el cuerpo al reclamar. Después de esa fase no se
        // puede deducir que un error o una revocación descartaron el cobro.
        return DB::table('creative_jobs')->where('campaign_id', $grid->id)->whereNull('scope_hash')
            ->whereNotNull('lease_hash')->whereNull('actual_usd_cents')
            ->whereIn('state', ['error', 'expired', 'cancelled', 'revoked']);
    }

    public static function manualLedger(CreativeCampaign $grid)
    {
        return DB::table('creative_jobs')->where('campaign_id', $grid->id)->whereNull('scope_hash')
            ->whereNull('actual_usd_cents')->whereNotNull('lease_hash')
            ->whereIn('state', ['done', 'error', 'expired', 'cancelled', 'revoked']);
    }

    public static function replacement(array $card, string $kind): bool
    {
        return $card['approval'] || ($kind === 'image' ? (! empty($card['asset']) || (bool) $card['image']) : isset($card['copy_model']));
    }

    public static function counts($jobs): array
    {
        return ['total' => $jobs->count(), 'finished' => $jobs->whereNotIn('state', self::LIVE)->count(),
            'images' => $jobs->where('state', 'done')->where('kind', 'image')->count(),
            'texts' => $jobs->where('state', 'done')->where('kind', 'text')->count(),
            'uncertain' => $jobs->where('state', 'uncertain')->count(),
            'errors' => $jobs->whereIn('state', ['error', 'charged'])->count(),
            'cancelled' => $jobs->where('state', 'cancelled')->count()];
    }

    // Un único aviso persistente por lote. El enlace se reconstruye con la ruta autorizada.
    public static function notify(string $batch): void
    {
        $counts = self::counts(DB::table('creative_jobs')->where('batch', $batch)->get(['state', 'kind']));
        if ($counts['total'] > 0 && $counts['finished'] === $counts['total']) {
            DB::table('creative_batches')->where('uuid', $batch)->whereNull('notice')
                ->update(['notice' => json_encode($counts), 'updated_at' => now()]);
        }
    }

    // Con el bloqueo de la parrilla, nunca se libera un envío sin conciliar.
    public static function stop(CreativeCampaign $grid, object $job, string $state): void
    {
        $state = $job->sent_at ? 'uncertain' : $state;
        self::jobs($grid)->where('uuid', $job->uuid)->update(['state' => $state,
            'released_at' => $job->sent_at ? null : now(), 'updated_at' => now()]);
        $cards = $grid->cards;
        if ($cards[$job->slot]['version'] === $job->version && $cards[$job->slot]['state'] === 'queued') {
            $cards[$job->slot]['state'] = 'error';
            $grid->cards = $cards;
            $grid->revision++;
            $grid->save();
        }
        self::notify($job->batch);
    }

    public static function cancel(CreativeCampaign $grid, ?string $batch = null, ?string $slot = null, bool $revoke = false): void
    {
        $pending = self::jobs($grid)->whereIn('state', $revoke ? self::LIVE : ['waiting', 'reserved'])
            ->when($batch, fn ($q) => $q->where('batch', $batch))->when($slot, fn ($q) => $q->where('slot', $slot));
        foreach ($pending->get() as $job) {
            self::stop($grid, $job, 'cancelled');
        }
    }

    public static function valid(Brand $brand, CreativeCampaign $grid, object $job, bool $receiving = false): bool
    {
        $plan = $grid->marketingCampaign;
        $card = $grid->cards[$job->slot] ?? null;
        $batch = DB::table('creative_batches')->where('grid_id', $grid->id)->where('uuid', $job->batch)->first();

        $access = Generation::access($brand, $grid);

        return $batch && now()->lt($batch->authorized_until) && $access['service'] === $job->service
            && $access['until']?->isFuture() && $brand->status === 'active'
            && $plan && $plan->owner_id === $grid->owner_id && $plan->brand_id === $brand->id
            && $brand->revision === $job->brand_revision && $card && $card['state'] === 'queued'
            && $job->version === $card['version'] && Dispatch::contextAllowed($brand, $grid->brief, $job->kind)
            && Budget::accepted($brand, $job->provider)
            && ($receiving || ($job->budget_month === Budget::month($brand)
                && Budget::withinCaps($brand, $grid, $job, true)))
            && hash_equals($job->scope_hash, BatchAuthorization::scope($brand, $grid, $job->slot, $job->kind));
    }

    public static function sweep(Brand $brand, CreativeCampaign $grid): void
    {
        foreach (self::jobs($grid)->whereIn('state', self::LIVE)->get() as $job) {
            if (! self::valid($brand, $grid, $job, (bool) $job->sent_at)) {
                self::stop($grid, $job, 'error');
            } elseif (now()->gte($job->expires_at)) {
                if ($job->state === 'reserved' && ! $job->sent_at && $job->claims < 3) {
                    $until = DB::table('creative_batches')->where('uuid', $job->batch)->value('authorized_until');
                    self::jobs($grid)->where('uuid', $job->uuid)->update(['state' => 'waiting',
                        'expires_at' => $until, 'lease_hash' => null, 'updated_at' => now()]);
                } else {
                    self::stop($grid, $job, 'error');
                }
            }
        }
    }

    public static function next(Brand $brand, CreativeCampaign $grid, array $providers): array
    {
        self::sweep($brand, $grid);
        $queue = self::jobs($grid)->where('service', Generation::access($brand, $grid)['service']);
        if (DB::table('creative_jobs')->where('campaign_id', $grid->id)->whereIn('state', ['reserved', 'sent'])
            ->where('expires_at', '>', now())->exists()) {
            return ['status' => 'busy'];
        }
        $job = (clone $queue)->where('state', 'waiting')->whereIn('provider', $providers)
            ->orderBy('created_at')->orderBy('slot')->orderBy('uuid')->lockForUpdate()->first();
        if (! $job) {
            return ['status' => 'empty'];
        }
        $lease = bin2hex(random_bytes(32));
        abort_unless($queue->where('uuid', $job->uuid)->where('state', 'waiting')->update([
            'state' => 'reserved', 'lease_hash' => hash('sha256', $lease), 'claims' => $job->claims + 1,
            'expires_at' => now()->addMinutes(3), 'updated_at' => now(),
        ]) === 1, 409);

        return ['status' => 'reserved', 'job' => $job->uuid, 'brand' => $brand->uuid, 'lease' => $lease];
    }

    public static function send(Brand $brand, CreativeCampaign $grid, object $job): array
    {
        abort_unless($job->state === 'reserved' && ! $job->sent_at && now()->lt($job->expires_at), 409);
        abort_unless(self::valid($brand, $grid, $job), 409);
        ArtDirection::validate($brand,$grid,$grid->cards[$job->slot],$job->kind);
        $provider = $job->provider === 'gemini' ? new Gemini : new OpenAI;
        $prompt = Dispatch::prompt($grid->brief, $grid->cards[$job->slot], $job->kind);
        $body = $provider->body($job->model, $prompt, $job->kind);
        abort_unless(self::jobs($grid)->where('uuid', $job->uuid)->where('state', 'reserved')
            ->whereNull('sent_at')->update(['state' => 'sent', 'sent_at' => now(),
                'expires_at' => now()->addMinutes(10), 'updated_at' => now()]) === 1, 409);

        return ['job' => $job->uuid, 'brand' => $brand->uuid, 'provider' => $job->provider,
            'kind' => $job->kind, 'model' => $job->model, 'body' => $body];
    }
}
