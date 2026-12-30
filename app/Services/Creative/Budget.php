<?php

namespace App\Services\Creative;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Budget
{
    public static function month(Brand $brand): string
    {
        return substr($brand->today(), 0, 7);
    }

    public static function rule(Brand $brand, string $provider): array
    {
        $rule = config('creative.limits')[$brand->uuid][$provider] ?? [];

        return is_array($rule) ? $rule : [];
    }

    public static function limit(Brand $brand, string $provider): int
    {
        $value = self::rule($brand, $provider)['monthly_cents'] ?? 0;

        return is_int($value) && $value > 0 && $value <= 1000000000 ? $value : 0;
    }

    // La coincidencia con una imagen no activa el servicio. El operador debe
    // registrar expresamente el UUID del piloto verificado en el entorno alojado.
    public static function accepted(Brand $brand, string $provider): bool
    {
        return config('creative.batches') && self::pilot($brand, $provider);
    }

    public static function pilot(Brand $brand, string $provider): bool
    {
        $pilot = self::rule($brand, $provider)['pilot_job'] ?? '';
        if (! is_string($pilot) || ! Str::isUuid($pilot)) {
            return false;
        }
        $job = DB::table('creative_jobs as j')->join('creative_campaigns as g', 'j.campaign_id', 'g.id')
            ->where('g.brand_id', $brand->id)->where('g.owner_id', $brand->project->user_id)
            ->where('j.uuid', $pilot)->where('j.provider', $provider)->where('j.kind', 'image')
            ->where('j.state', 'done')->whereNull('j.scope_hash')->value('j.batch');

        return $job && DB::table('creative_jobs')->where('batch', $job)->count() === 1;
    }

    // Todas las escrituras toman primero el bloqueo de la marca. La lectura
    // bloqueante ve los compromisos ya confirmados también en REPEATABLE READ.
    public static function balance(Brand $brand, ?string $provider = null, bool $lock = false, ?int $plan = null): array
    {
        $zone = $brand->profile['general']['timezone'] ?? 'America/Mexico_City';
        $start = now(in_array($zone, timezone_identifiers_list(), true) ? $zone : 'America/Mexico_City')->startOfMonth();
        $from = $start->copy()->setTimezone(config('app.timezone'));
        $to = $start->copy()->addMonth()->setTimezone(config('app.timezone'));
        $query = DB::table('creative_jobs')->whereIn('campaign_id', DB::table('creative_campaigns')
            ->select('id')->where('brand_id', $brand->id)->when($plan, fn ($q) => $q->where('marketing_campaign_id', $plan)))
            ->when($provider, fn ($q) => $q->where('provider', $provider))
            ->whereNull('released_at')->where(fn ($q) => $q->where('budget_month', self::month($brand))
            ->orWhere(fn ($legacy) => $legacy->whereNull('budget_month')->where('created_at', '>=', $from)
                ->where('created_at', '<', $to)));
        if ($lock) {
            $query->lockForUpdate();
        }

        $entries = $query->get(['reserved_usd_cents', 'actual_usd_cents']);
        $pending = $entries->whereNull('actual_usd_cents');

        return ['spent' => $entries->sum('actual_usd_cents'), 'reserved' => $pending->sum('reserved_usd_cents'),
            'unknown' => $pending->whereNull('reserved_usd_cents')->count()];
    }

    public static function committed(Brand $brand, string $provider, bool $lock = false): int
    {
        $balance = self::balance($brand, $provider, $lock);

        return $balance['spent'] + $balance['reserved'];
    }

    public static function usd(?int $amount): string
    {
        return $amount === null ? 'Sin tarifa' : number_format($amount / 100, 2, '.', ',').' USD';
    }

    public static function issues(Brand $brand, CreativeCampaign $grid, array $lines, bool $lock, ?object $existing = null): array
    {
        $caps = Generation::settings($brand)['caps'];
        $plan = $grid->marketing_campaign_id;
        $errors = [];
        $items = collect($lines);
        $batch = $existing ? DB::table('creative_batches')->where('grid_id', $grid->id)
            ->where('uuid', $existing->batch)->value('estimate') : null;
        foreach (Generation::CAPS as $key => $label) {
            $provider = in_array($key, ['gemini', 'openai'], true) ? $key : null;
            $subset = $provider ? $items->where('provider', $provider) : $items;
            $cap = $caps[$key === 'campaign' ? 'campaign_'.$plan : $key] ?? null;
            if ($provider && array_key_exists('monthly_cents', self::rule($brand, $provider))) {
                $cap = min($cap ?? PHP_INT_MAX, self::limit($brand, $provider));
            }
            if ($cap === null || $subset->isEmpty()) {
                continue;
            }
            $unknown = $subset->whereNull('cents')->isNotEmpty();
            if ($key === 'request') {
                $amount = $items->max('cents');
            } elseif ($key === 'batch') {
                $amount = $batch ?? $items->sum('cents');
            } else {
                $balance = self::balance($brand, $provider, $lock, $key === 'campaign' ? $plan : null);
                $unknown = $unknown || $balance['unknown'];
                $amount = $balance['spent'] + $balance['reserved'] + ($existing ? 0 : $subset->sum('cents'));
            }
            if ($unknown) {
                $errors[] = "$label · Falta confirmar un importe para comprobar el presupuesto.";
            } elseif ($amount > $cap) {
                $errors[] = "$label · Presupuesto insuficiente. Límite de ".self::usd($cap).'.';
            }
        }

        return $errors;
    }

    public static function withinCaps(Brand $brand, CreativeCampaign $grid, object $job, bool $lock): bool
    {
        return ! self::issues($brand, $grid, [['provider' => $job->provider, 'cents' => $job->reserved_usd_cents]], $lock, $job);
    }

    public static function manual(Brand $brand, CreativeCampaign $grid, array $line): void
    {
        $issues = self::issues($brand, $grid, [$line], true);
        Dispatch::check(! $issues, implode(' ', $issues));
    }
}
