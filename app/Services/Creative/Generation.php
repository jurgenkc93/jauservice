<?php

namespace App\Services\Creative;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class Generation
{
    public const LABELS = ['openai' => 'OpenAI', 'gemini' => 'Gemini', 'local' => 'Solo bocetos'];

    public const CAPS = ['brand' => 'Marca al mes', 'openai' => 'OpenAI al mes', 'gemini' => 'Gemini al mes',
        'campaign' => 'Esta campaña al mes', 'batch' => 'Por lote', 'request' => 'Por solicitud'];

    public static function settings(Brand $brand): array
    {
        $row = DB::table('creative_brand_settings')->where('brand_id', $brand->id)
            ->where('owner_id', $brand->project->user_id)->first();

        return [
            'image' => $row->image ?? 'openai', 'text' => $row->text ?? 'gemini',
            'variants' => (int) ($row->variants ?? 1), 'revision' => $row->revision ?? 0,
            'caps' => json_decode($row->caps ?? '{}', true, 32, JSON_THROW_ON_ERROR),
            'service' => $row->service ?? null,
            'until' => isset($row->expires_at) ? Carbon::parse($row->expires_at) : null,
        ];
    }

    // Una conexión dedicada, incluso vencida, nunca se sustituye por otra implícitamente.
    public static function access(Brand $brand, CreativeCampaign $grid): array
    {
        if ($grid->service || $grid->token_hash) {
            return ['service' => $grid->service, 'until' => $grid->token_hash ? $grid->expires_at : null];
        }

        return self::settings($brand);
    }

    public static function obstacles(Brand $brand, CreativeCampaign $grid, string $kind): array
    {
        $access = self::access($brand, $grid);
        $flags = $brand->controls();
        $issues = [];
        if (! config('creative.enabled')) {
            $issues[] = 'La generación real está apagada. Puedes seguir trabajando con bocetos.';
        }
        if (! config('creative.batches')) {
            $issues[] = 'La recogida automática está desactivada. Revisa la configuración de generación.';
        }
        if (! $access['service']) {
            $issues[] = 'Conecta el servicio de generación para esta marca o parrilla.';
        } elseif (! $access['until']?->isFuture()) {
            $issues[] = 'La conexión ha vencido. Vuelve a conectar el servicio antes de autorizar.';
        }
        foreach (['external' => 'procesamiento externo', 'commercial' => 'uso comercial',
            $kind === 'text' ? 'text' : 'images' => $kind === 'text' ? 'texto' : 'imágenes'] as $key => $label) {
            if (! $flags[$key]) {
                $issues[] = 'Revisa en Políticas de IA el permiso de '.$label.'.';
            }
        }
        if (($kind === 'image' || ! empty($grid->brief['art_suggestions'])) && ! $flags['visual']) {
            $issues[] = 'Falta el permiso de identidad visual de la marca.';
        }

        return $issues;
    }
}
