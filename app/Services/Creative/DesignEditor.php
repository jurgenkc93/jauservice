<?php

namespace App\Services\Creative;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DesignEditor
{
    public static function master(Brand $brand, CreativeCampaign $grid, Request $r)
    {
        Dispatch::check(! DB::table('creative_jobs')->where('campaign_id', $grid->id)->whereIn('state', BatchQueue::LIVE)->exists(),
            'Espera a que terminen las solicitudes antes de cambiar la dirección.');
        $brief = $grid->brief;
        $master = $brief['master'] ?? ArtDirection::master($brand, $brief);
        $session = 'art.'.$grid->uuid;
        $back = redirect()->route('creative.show', [$brand, $grid->uuid])->withFragment('direction');
        if ($r->input('action') === 'propose_master') {
            $r->validate(['note' => 'required|string|max:220']);
            $note = $r->input('note');
            ArtDirection::checkInstruction($master, $note);
            $text = Str::lower(Str::ascii($note));
            $next = ArtDirection::master($brand, $brief, GridPlanner::context($brand));
            $next['version'] = $master['version'] + 1;
            $next['concept'] = $master['concept'];
            $next['lighting'] = $master['lighting'];
            $next['art'] = $master['art'];
            $changed = false;
            foreach (['calida' => 'Luz cálida de tarde', 'natural' => 'Luz natural suave', 'estudio' => 'Iluminación de estudio', 'nocturna' => 'Luz nocturna con contraste'] as $word => $light) {
                if (str_contains($text, $word)) {
                    $next['lighting'] = $light;
                    $changed = true;
                    break;
                }
            }
            $direction = GridPlanner::direction($note, '');
            if ($direction) {
                $next['art'] = GridPlanner::DIRECTIONS[$direction];
                $changed = true;
            }
            if (preg_match('/^concepto\s*:\s*(.{3,155})$/iu', $note, $m)) {
                Dispatch::check(! preg_match('/[\d$%]|gratis|descuento|promoci[oó]n/iu', $m[1]), 'El concepto no puede establecer condiciones comerciales.');
                $next['concept'] = $m[1];
                $changed = true;
            }
            Dispatch::check($changed || str_contains($text, 'actualiza'), 'Prueba con luz natural, cálida, nocturna o de estudio, una dirección artística o «Concepto: …».');
            session()->put($session, ['next' => $next, 'owner' => auth()->id(), 'brand' => $brand->revision, 'revision' => $grid->revision, 'token' => Str::random(40)]);

            return $back;
        }
        $pending = session()->get($session);
        if ($r->input('proposal')) {
            abort_unless($pending && $pending['owner'] === auth()->id() && $pending['brand'] === $brand->revision &&
                $pending['revision'] === $grid->revision && hash_equals($pending['token'], (string) $r->input('proposal')), 409);
            $brief['master_history'][] = $master;
            $master = $pending['next'];
        } else {
            Dispatch::check(! $master['approved'], 'La dirección ya está aprobada. Propón una revisión independiente.');
        }
        $master['approved'] = ['by' => auth()->id(), 'at' => now()->toIso8601String()];
        $brief['master'] = $master;
        $grid->update(['brief' => $brief, 'revision' => $grid->revision + 1]);
        session()->forget($session);
        Audit::write('creative.master', ['resource' => $grid->id, 'revision' => $master['version']]);

        return $back;
    }

    public static function change(Brand $brand, CreativeCampaign $grid, Request $r, string $slot, string $action)
    {
        $cards = $grid->cards;
        $card = $cards[$slot] ?? null;
        abort_unless($card && $card['version'] === $r->integer('version'), 409);
        Dispatch::check($card['state'] !== 'queued' && ! BatchQueue::uncertain($grid, $slot), 'Termina o concilia la solicitud antes de editar.');
        $brief = $grid->brief;
        if (! isset($brief['master'])) {
            Dispatch::check(! BatchQueue::jobs($grid)->whereIn('state', BatchQueue::LIVE)->exists(), 'Hay solicitudes en curso.');
            $brief['master'] = ArtDirection::master($brand, $brief);
            $grid->brief = $brief;
        }
        $master = $brief['master'];
        $order = $grid->order();
        $base = $card['composition'] ?? Composition::make($master, $card, array_search(substr($slot, 0, -1), $order, true));
        $source = $slot;
        if ($action === 'design_variants') {
            Dispatch::check($card['image'] && empty($card['asset']), 'Selecciona una fotografía generada antes de crear diseños compartidos.');
            $r->validate(['count' => 'required|integer|between:1,3']);
            $choices = array_values(array_diff(['editorial_left', 'price_focus', 'minimal', 'hero_top', 'editorial_right', 'full_bleed'], [$base['preset']]));
            for ($i = 0; $i < $r->integer('count'); $i++) {
                $piece = substr($source, 0, -1);
                $letter = Studio::nextVariant(Studio::variantsByPiece($cards)[$piece]);
                Dispatch::check($letter !== null, 'No hay suficientes espacios disponibles. Usa menos variantes o cambia la composición de una existente.');
                $slot = $piece.$letter;
                $next = ['approval' => null, 'selected' => false, 'version' => 1, 'state' => 'review', 'based_on' => $source,
                    'source_version' => $card['version'], 'concept' => $letter, 'note' => '', 'shared' => true] + $card;
                $next['composition'] = Composition::patch($base, ['preset' => $choices[$i], 'mode' => in_array('hybrid', $master['allowed_modes'], true) ? 'hybrid' : 'template'], $master, $card);
                $cards[$slot] = ArtDirection::direct($brief, $cards, $order, $slot, $next);
            }
        } else {
            Dispatch::check(! $card['approval'], 'Conserva la aprobación. Crea una variante para modificar el diseño.');
            if ($action === 'design') {
                $r->validate(['design' => 'required|string|json|max:10000']);
                $patch = json_decode($r->input('design'), true);
                Dispatch::check(is_array($patch), 'Revisa la configuración del diseño.');
                $card['composition'] = Composition::patch($base, $patch, $master, $card);
            } elseif ($action === 'reject_design') {
                abort_unless($brand->controls()['feedback'], 403);
                $card['note'] = $r->validate(['reason' => 'required|string|max:240'])['reason'];
                $card['feedback'] = ['decision' => 'rejected', 'reason' => $card['note'], 'composition' => $base,
                    'photo' => $master['photo'], 'palette' => $master['palette'], 'references' => $master['references'],
                    'by' => auth()->id(), 'at' => now()->toIso8601String()];
            } else {
                $card['composition'] = Composition::make($master, $card, array_search(substr($slot, 0, -1), $order, true));
            }
            $card['version']++;
            $card['state'] = 'review';
            $cards[$slot] = ArtDirection::direct($brief, $cards, $order, $slot, $card);
        }
        $grid->cards = $cards;
        $grid->revision++;
        $grid->save();
        Audit::write('creative.'.$action,['resource' => $grid->id, 'revision' => $grid->revision, 'action' => $source]);

        return redirect()->route('creative.show',[$brand, $grid->uuid])->withFragment($slot);
    }
}
