<?php

namespace App\Services\Creative;

use App\Models\CreativeCampaign;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreativeRevision
{
    public static function interpret(array $card, string $note, int $i): array
    {
        $text = Str::lower(Str::ascii($note));
        $layout = $card['layout'] ?? GridPlanner::layout('D', $i, false);
        if (Str::contains($text, ['variedad', 'diversidad', 'variado'])) {
            $layout['tone'] = ($i + 1) % 3;
        }
        foreach (['claro' => 0, 'clara' => 0, 'oscuro' => 1, 'oscura' => 1, 'contraste' => 1, 'complementario' => 2] as $word => $tone) {
            if (str_contains($text, $word)) {
                $layout['tone'] = $tone;
            }
        }
        if (str_contains($text, 'precio') && Str::contains($text, ['destaca', 'resalta', 'grande', 'enfatiza'])) {
            $layout['emphasis'] = true;
            $card['show_price'] = true;
        }
        if (str_contains($text, 'sin precio')) {
            $card['show_price'] = false;
        }
        if (str_contains($text, 'computadora') || str_contains($text, 'portatil')) {
            $layout['device'] = 'computadora';
        } elseif (str_contains($text, 'telefono')) {
            $layout['device'] = 'teléfono';
        }
        if (preg_match('/\b(?:utiliza|usa|muestra|en|por)\s+(?:un[ao]? |la |el )?([\pL]+(?:ría|dería|tería|taller|restaurante|tienda|oficina|negocio)|taller|restaurante|tienda|oficina)\b/iu', $note, $match)) {
            $card['scene'] = 'Escena de '.$match[1];
        }
        if (str_contains($text, 'enfoque comercial')) {
            $card['goal'] = 'Comercial';
            $card['titular'] = '¿Listo para elegir?';
            $card['cta'] = 'Consulta las opciones';
        }
        if (preg_match('/(?:titular|título|hook|cta)\s*[:“"]\s*([^”"\n]+)/iu', $note, $match)) {
            $card[str_starts_with(Str::lower($match[0]), 'cta') ? 'cta' : 'titular'] = trim($match[1]);
        }
        $card['layout'] = $layout;

        return $card;
    }

    public static function propose(CreativeCampaign $grid, array $targets, string $note, ?string $direction, bool $individual): array
    {
        $changes = [];
        $master=$grid->brief['master']??null;
        if($master) ArtDirection::checkInstruction($master,$note);
        $order=$grid->order();
        $cards = $grid->cards;
        $groups = Studio::variantsByPiece($cards);
        foreach ($grid->order() as $i => $piece) {
            foreach ($groups[$piece] as $key) {
                $old = $cards[$key];
                if (! in_array($key, $targets, true) || $old['state'] === 'queued' ||
                    (! $individual && $old['approval']) || BatchQueue::uncertain($grid, $key)) {
                    continue;
                }
                $new = $old;
                if ($direction) {
                    $new['layout'] = GridPlanner::layout($direction, $i, ! empty($old['show_price']));
                } else {
                    $patch=Composition::interpret($note,$old,$cards[($order[$i-1]??'').'A']['composition']??null);
                    if($patch && $master && isset($old['composition'])){
                        $new['composition']=Composition::patch($old['composition'],$patch,$master,$old);
                    }else{
                        $new = self::interpret($old, $note, $i);
                    }
                }
                if (! isset($old['layout']) && ! $direction && array_diff_key($new, ['layout' => 1]) == $old && ! preg_match('/claro|oscuro|variedad|contraste|teléfono|computadora|precio/iu', $note)) {
                    continue;
                }
                if ($old == $new) {
                    continue;
                }
                $new['note'] = $note;
                if ($new['scene'] !== $old['scene']) {
                    self::resetImage($new);
                }
                if($master && $master['approved']){
                    Dispatch::check($old['goal']===$new['goal'] && (!$direction || GridPlanner::DIRECTIONS[$direction]===$master['art']),
                        'La propuesta cambia la función o dirección aprobada. Propón el cambio en el brief maestro.');
                }
                $new['prompt'] = isset($new['layout'])?GridPlanner::prompt($new):$old['prompt'];
                $changes[$key] = $master ? ArtDirection::direct($grid->brief,$cards,$order,$key,$new) : $new;
            }
        }
        Dispatch::check((bool) $changes, 'Sin cambios aplicables. Indica fondo claro u oscuro, dispositivo, escenario, variedad, precio, enfoque comercial o «Titular: …». Las aprobadas quedan fuera de cambios colectivos.');

        return $changes;
    }

    public static function resetImage(array &$card): void
    {
        unset($card['asset'],$card['original'],$card['execution']);
        $card['image'] = null;
        $card['provider'] = 'Simulado';
        $card['model'] = 'Estudio v2';
        $card['cost'] = 0;
        unset($card['mime']);
    }

    public static function restore(CreativeCampaign $grid, string $slot, int $version): array
    {
        $snapshot = DB::table('creative_post_versions')->where('grid_id', $grid->id)
            ->where('slot', $slot)->where('version', $version)->value('snapshot');
        abort_unless($snapshot,404);

        return json_decode($snapshot,true,512,JSON_THROW_ON_ERROR);
    }
}
