<?php

namespace App\Services\Creative;

use App\Models\CreativeCampaign;
use Illuminate\Support\Facades\DB;

final class GenerationStatus
{
    public static function snapshot(CreativeCampaign $grid): array
    {
        $jobs = DB::table('creative_jobs')->where('campaign_id', $grid->id)
            ->orderByDesc('version')->get(['slot', 'version', 'kind', 'state', 'scope_hash', 'reserved_usd_cents', 'actual_usd_cents', 'released_at']);
        $latest = $jobs->groupBy('slot');
        $labels = [];
        foreach ($grid->cards as $slot => $card) {
            $labels[$slot] = ['image' => ! empty($card['asset']) ? 'Foto autorizada' : ($card['image'] ? 'Generada' : 'Boceto'),
                'text' => isset($card['copy_model']) ? 'Generada' : 'Boceto'];
            $job = $latest->get($slot)?->first();
            $manualCancel = $job && ! $job->scope_hash && $job->state === 'cancelled' &&
                $card['state'] === 'error' && $job->version + 1 === $card['version'];
            if ($job && ($manualCancel || $job->version === $card['version'])) {
                $labels[$slot][$job->kind] = match ($job->state) {
                    'waiting' => 'Pendiente',
                    'reserved' => $job->scope_hash ? 'Pendiente' : 'Generando',
                    'sent' => 'Generando',
                    'cancelled','revoked' => 'Cancelada',
                    'uncertain' => 'Resultado incierto',
                    'done' => $labels[$slot][$job->kind],
                    default => 'Error',
                };
            }
        }
        $counts = collect($labels)->pluck('image')->countBy();
        $live = $jobs->whereIn('state', BatchQueue::LIVE)->count();
        $reserved = $jobs->whereNull('released_at')->whereNull('actual_usd_cents')->sum('reserved_usd_cents');
        $total = $jobs->count();
        $signal = hash('sha256', json_encode([$grid->revision, $labels, $live, $total, $reserved], JSON_THROW_ON_ERROR));

        return compact('labels', 'counts', 'live', 'reserved', 'total', 'signal');
    }
}
