<?php

namespace App\Services\Creative;

use App\Models\Brand;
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
        $pilot = self::rule($brand, $provider)['pilot_job'] ?? '';
        if (! config('creative.batches') || ! is_string($pilot) || ! Str::isUuid($pilot)) {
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
    public static function committed(Brand $brand, string $provider, bool $lock = false): int
    {
        $zone = $brand->profile['general']['timezone'] ?? 'America/Mexico_City';
        $start = now(in_array($zone, timezone_identifiers_list(), true) ? $zone : 'America/Mexico_City')->startOfMonth();
        $from = $start->copy()->setTimezone(config('app.timezone'));
        $to = $start->copy()->addMonth()->setTimezone(config('app.timezone'));
        $query = DB::table('creative_jobs')->whereIn('campaign_id', DB::table('creative_campaigns')
            ->select('id')->where('brand_id', $brand->id))->where('provider', $provider)
            ->whereNull('released_at')->where(fn ($q) => $q->where('budget_month', self::month($brand))
                ->orWhere(fn ($legacy) => $legacy->whereNull('budget_month')->where('created_at', '>=', $from)
                    ->where('created_at', '<', $to)));
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get(['reserved_usd_cents', 'actual_usd_cents'])->sum(
            fn ($j) => $j->actual_usd_cents ?? $j->reserved_usd_cents ?? 0
        );
    }

    public static function manual(Brand $brand, array $line): void
    {
        $provider = $line['provider'];
        if ($line['cents'] !== null && array_key_exists('monthly_cents', self::rule($brand, $provider))) {
            Dispatch::check(self::committed($brand, $provider, true) + $line['cents'] <= self::limit($brand, $provider),
                'Presupuesto mensual insuficiente.');
        }
    }
}
