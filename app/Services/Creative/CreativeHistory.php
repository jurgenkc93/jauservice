<?php

namespace App\Services\Creative;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use Illuminate\Support\Str;

// Solo índices locales. Ningún prompt ni comentario histórico se añade al contexto enviado.
final class CreativeHistory
{
    private const MOMENTS = [
        'responsable abriendo el negocio al amanecer', 'cliente comparando alternativas en un mostrador',
        'especialista explicando un primer uso paso a paso', 'equipo preparando una demostración en el taller',
        'persona revisando una maqueta junto al escaparate', 'visitante probando una opción en una feria',
        'asesora resolviendo dudas en una reunión privada', 'emprendedor organizando su agenda en el estudio',
        'manos seleccionando muestras sobre una mesa', 'diseñadora documentando un proceso en su cuaderno',
        'pareja tomando una decisión en casa', 'colaboradores planificando una presentación en oficina',
        'artesana preparando el espacio antes de recibir visitas', 'encargado coordinando al equipo en un almacén',
        'profesional consultando opciones durante un viaje', 'clienta pidiendo orientación desde una cafetería',
        'presentador revelando el resultado ante un grupo pequeño', 'comprador descubriendo la oferta en una vitrina',
        'facilitadora enseñando un detalle en una clase práctica', 'equipo evaluando prototipos alrededor de un tablero',
        'familia conversando sobre necesidades en la terraza', 'dueña fotografiando una muestra en un set improvisado',
        'aprendiz ensayando el procedimiento con su mentora', 'visitante explorando una exhibición interactiva',
        'socia verificando detalles al cierre de la jornada', 'consultor preparando una propuesta en una biblioteca',
        'usuaria mostrando su elección a una amiga', 'experto atendiendo una consulta por videollamada',
        'coordinador revisando los preparativos desde la entrada', 'participantes intercambiando ideas en un auditorio',
        'asistente ordenando herramientas en una estación móvil', 'anfitriona recibiendo a un visitante en recepción',
        'usuario consultando una guía en el patio', 'productora ajustando una maqueta para la sesión',
        'compañeras evaluando el resultado en una sala de pruebas', 'emprendedora presentando su proyecto en un mercado',
    ];

    private array $uses = [];

    private array $prompts = [];

    private array $scenes = [];

    private array $words = [];

    private array $layouts = [];

    private int $offset = 0;

    public ?string $last = null;

    public array $stats = ['grids' => 0, 'approved' => 0, 'feedback' => 0, 'exact' => 0, 'similar' => 0, 'reused' => 0];

    public function __construct(Brand $brand, array $context)
    {
        if (! isset($context['images'], $context['visual'])) {
            $this->offset = random_int(0, count(self::MOMENTS) - 1);

            return;
        }
        $feedback = $brand->controls()['feedback'];
        $history = CreativeCampaign::where('brand_id', $brand->id)->where('owner_id', $brand->project->user_id)
            ->latest('id')->limit(12)->get(['brief', 'cards']);
        foreach ($history as $grid) {
            $this->last ??= $grid->brief['direction'] ?? null;
            $this->stats['grids']++;
            foreach ($grid->cards as $card) {
                if (! $feedback) {
                    unset($card['note']);
                }
                $this->index($card, isset($context['copy']));
                $this->stats['approved'] += (int) ! empty($card['approval']);
                $this->stats['feedback'] += (int) ! empty($card['note']);
            }
        }
        $this->offset = $this->stats['grids'] * 7 + count($this->prompts);
    }

    private function index(array $card, bool $copy): void
    {
        if (isset($card['moment'])) {
            $id = $card['moment'];
            $this->uses[$id] = ($this->uses[$id] ?? 0) + (empty($card['note']) ? 1 : 2);
            $this->layouts[$id] ??= [$card['product'] ?? null, $card['layout']];
        }
        $this->prompts[Str::lower(trim($card['prompt']))] = true;
        if(isset($card['intent'],$card['layout'])){
            $this->prompts[Str::lower(trim(GridPlanner::prompt($card)))]=true;
        }
        $this->scenes[$card['scene']] ??= self::tokens($card['scene']);
        if ($copy) {
            foreach (['titular', 'apoyo', 'cta', 'palabra'] as $key) {
                if (! empty($card[$key])) {
                    $word = $card[$key];
                    $this->words[$word] = ($this->words[$word] ?? 0) + 1;
                }
            }
        }
    }

    private static function tokens(string $scene): array
    {
        $tokens = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($scene)));

        return array_flip(array_diff(array_filter($tokens, fn ($v) => strlen($v) > 3),
            ['claro', 'oscuro', 'rojo', 'azul', 'verde', 'arriba', 'abajo', 'derecha', 'izquierda', 'fondo', 'color', 'para', 'sobre', 'desde']));
    }

    public function pick(array $options, int $index): string
    {
        $options = array_values($options);
        $start = ($index + $this->stats['grids']) % count($options);
        $options = array_merge(array_slice($options, $start), array_slice($options, 0, $start));

        return collect($options)->sortBy(fn ($v) => $this->words[$v] ?? 0)->first();
    }

    public function plan(int $index, ?string $product, array $layout, bool $explore): array
    {
        $start = $index + $this->offset + ($explore ? 13 : 0);
        $scores = [];
        for ($i = 0; $i < count(self::MOMENTS); $i++) {
            $key = ($start + $i) % count(self::MOMENTS);
            [$previous,$art] = $this->layouts[$key] ?? [null, []];
            $scores[$key] = 10 * ($this->uses[$key] ?? 0) + ($art ? (int) ($previous === $product)
                + count(array_intersect_assoc($layout, $art)) : 0);
        }
        $id = array_search(min($scores), $scores, true);
        if (isset($this->uses[$id])) {
            $this->stats['reused']++;
        }

        return [$id, self::MOMENTS[$id]];
    }

    public function record(array $piece): void
    {
        $card = $piece + ['scene' => $piece['visual']];
        $card['prompt'] = GridPlanner::prompt($card);
        if (isset($this->prompts[Str::lower(trim($card['prompt']))])) {
            $this->stats['exact']++;
        }
        $tokens = self::tokens($card['scene']);
        foreach ($this->scenes as $prior) {
            if ($tokens && count(array_intersect_key($tokens, $prior)) / count($tokens + $prior) >= 0.65) {
                $this->stats['similar']++;
                break;
            }
        }
        $this->index($card, true);
    }
}
