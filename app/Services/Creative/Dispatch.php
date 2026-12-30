<?php

namespace App\Services\Creative;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Dispatch
{
    public static function check(bool $ok, string $message): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['creative' => $message]);
        }
    }

    public static function allowed(Brand $brand, string $kind): bool
    {
        $flags = $brand->controls();

        return config('creative.enabled') && $flags['external'] && $flags['commercial']
            && ($kind === 'text' ? $flags['text'] : ($flags['images'] && $flags['visual']));
    }

    public static function contextAllowed(Brand $brand, array $brief, string $kind): bool
    {
        return self::allowed($brand, $kind)
            && ($kind !== 'text' || empty($brief['art_suggestions']) || $brand->controls()['visual']);
    }

    public static function quote(array $cards, string $kind, array $brief): array
    {
        $total = 0;
        $known = 0;
        $lines = [];
        foreach ($cards as $key => $card) {
            $id = $kind === 'text' ? 'text' : $card['target'];
            $target = $kind === 'text' ? ($card['text_target'] ?? 'gemini') : $card['target'];
            self::check($target !== 'local', 'Esta variante está configurada para preparación local. Elige un proveedor en sus opciones avanzadas.');
            $provider = config('creative.providers.'.$id);
            $cents = filter_var($provider['cents'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) ?: null;
            $known += $cents ?? 0;
            $lines[$key] = ['provider' => $id === 'text' ? 'gemini' : $id, 'model' => $provider['model'], 'ready' => $provider['ready'], 'cents' => $cents,
                'prompt_hash' => hash('sha256', self::prompt($brief, $card, $kind))];
            $total = $total === null || $cents === null ? null : $total + $cents;
        }
        ksort($lines);

        return ['lines' => $lines, 'total' => $total, 'known' => $known, 'digest' => hash('sha256', json_encode([$kind, $lines]))];
    }

    public static function prompt(array $brief, array $card, string $kind): string
    {
        return $kind === 'text' ? Studio::textPrompt($brief, $card) : $card['prompt'];
    }

    public static function checkPrompt(string $prompt): void
    {
        self::check(! preg_match('~://|www\.|@|[0-9]{5}|(?:\d[\s().+-]*){7}|bearer|contraseña|api[_ -]?key|token|secreto|[a-z0-9_-]{32,}|\b[a-z0-9-]+\.(?:mx|com|io|net|es|org)\b|(?:sk|pk|ghp)[-_][a-z0-9_-]{6,}~iu', $prompt), 'Retira enlaces, contactos o datos privados del brief.');
    }

    public static function queue(CreativeCampaign $campaign, Brand $brand, array $data): void
    {
        $cards = $campaign->cards;
        $kind = $data['kind'];
        self::check($campaign->token_hash && $campaign->expires_at?->isFuture() && self::contextAllowed($brand, $campaign->brief, $kind), 'Falta una autorización creativa o la salida externa está apagada.');
        self::check($data['slot'] !== 'all', 'Autoriza los lotes desde la vista previa.');
        self::check(isset($cards[$data['slot']]), 'Variante inválida.');
        $slot = $data['slot'];
        self::check(! BatchQueue::uncertain($campaign, $slot), 'Concilia el resultado incierto antes de repetir.');
        self::check(! BatchQueue::replacement($cards[$slot], $kind) || $data['replace'], 'Confirma explícitamente la sustitución de esta versión.');
        ArtDirection::prepare($brand,$campaign,[$slot]);
        $cards=$campaign->cards;
        ArtDirection::validate($brand,$campaign,$cards[$slot],$kind);
        $subset = [$data['slot'] => $cards[$data['slot']]];
        self::check(count($subset) == $data['calls'] && count($subset) <= config('creative.max_calls'), 'Límite de solicitudes excedido.');
        $quote = self::quote($subset, $kind, $campaign->brief);
        self::check(hash_equals($quote['digest'], $data['digest']), 'Revisa el modelo y el coste actualizado.');
        self::check(($quote['total'] !== null || $data['unknown']) && $quote['known'] <= config('creative.max_usd_cents') && $quote['known'] <= $data['budget'], 'Confirma el coste desconocido o revisa el límite en centavos USD.');
        $batch = (string) Str::uuid();
        foreach ($quote['lines'] as $slot => $line) {
            self::check($line['ready'] && preg_match('/^[a-z0-9.-]{2,100}$/D', $line['model']), 'Proveedor no disponible. Conserva el boceto y el prompt.');
            $card = $cards[$slot];
            self::check($card['state'] !== 'queued', 'Ya hay una solicitud para esta versión.');
            $prompt = self::prompt($campaign->brief, $card, $kind);
            self::checkPrompt($prompt);
            Budget::manual($brand, $campaign, $line);
            $card['execution']=ArtDirection::trace($brand,$campaign,$card,$line,$kind);
            $card['version']++;
            $card['state'] = 'queued';
            $card['approval'] = null;
            $card['request'] = $line;
            $cards[$slot] = $card;
            DB::table('creative_jobs')->insert([
                'uuid' => (string) Str::uuid(), 'campaign_id' => $campaign->id, 'service' => $campaign->service,
                'batch' => $batch, 'slot' => $slot, 'version' => $card['version'], 'brand_revision' => $brand->revision,
                'provider' => $line['provider'], 'model' => $line['model'], 'reserved_usd_cents' => $line['cents'],
                'budget_month' => Budget::month($brand),
                'kind' => $kind, 'state' => 'waiting', 'expires_at' => now()->addHours(24), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $campaign->cards = $cards;
    }
}
