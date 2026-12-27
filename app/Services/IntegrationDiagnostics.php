<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\BrandPreference;
use Illuminate\Support\Facades\Gate;

/** Preview only. Aggregates fixed labels and reasons, never source values or excerpts. */
final class IntegrationDiagnostics
{
    private const BLOCKS = [
        'identity' => ['Identidad', 'campos', 'general'],
        'voice' => ['Tono y comunicación', 'campos', 'voice'],
        'restrictions' => ['Restricciones', 'claves', 'guidelines'],
        'audiences' => ['Públicos', 'registros', 'audiences'],
        'preferences' => ['Preferencias', 'registros', 'preferences'],
        'visual' => ['Reglas visuales', 'campos', 'visual'],
        'colors' => ['Colores', 'registros', 'visual'],
        'fonts' => ['Tipografías', 'registros', 'visual'],
    ];

    private const REASONS = [
        'commercial' => 'Sin permiso comercial. Este contenido es opcional para el flujo.',
        'visual' => 'Consulta visual desactivada. El flujo puede funcionar sin este bloque.',
        'approval' => 'Sin aprobación vigente. Revisa la propuesta y su decisión.',
        'rejected' => 'Rechazada. Revisa la decisión en Preferencias.',
        'archived' => 'Archivada. Consulta su historial en Preferencias.',
        'expired' => 'Vencida. Comprueba la fecha de fin en la marca.',
        'future' => 'Todavía no está vigente. Comprueba la fecha de inicio.',
        'category' => 'Categoría fuera del contrato. Se conserva en la marca.',
        'empty' => 'Campo vacío. Complétalo únicamente si corresponde.',
        'protected' => 'Contenido protegido. Revisa el original y expresa la regla sin datos sensibles.',
        'review' => 'Revisión manual. Se omitió la unidad completa porque el texto es ambiguo o su formato no es válido.',
        'partial' => 'Lista parcial. Revisa los elementos protegidos en el campo original.',
    ];

    private array $blocks = [];

    public function __construct(Brand $brand)
    {
        $profile = Gate::allows('update', $brand);
        $preferences = Gate::allows('preferences', $brand);
        foreach (self::BLOCKS as $key => [$title, $unit, $tab]) {
            if (! ($key === 'preferences' ? $preferences : $profile)) {
                continue;
            }
            $url = $tab === 'preferences' ? route('marketing.control', [$brand, $tab]) : route('marketing.show', $brand).'#'.$tab;
            $this->blocks[$key] = [
                'title' => $title, 'unit' => $unit, 'url' => $url, 'included' => 0,
                'partial' => 0, 'omitted' => 0, 'issues' => [], 'skipped' => false,
            ];
        }
    }

    public function skip(string $block, string $reason): void
    {
        if (isset($this->blocks[$block])) {
            $this->blocks[$block]['skipped'] = true;
            $this->issue($block, '', $reason);
        }
    }

    public function preference(string $category, string $reason): void
    {
        $this->count('preferences', 'omitted');
        $this->issue('preferences', BrandPreference::CATEGORIES[$category] ?? 'Otra categoría', $reason);
    }

    public function count(string $block, string $state): void
    {
        if (isset($this->blocks[$block])) {
            $this->blocks[$block][$state]++;
        }
    }

    public function issue(string $block, string $field, string $reason): void
    {
        if (! isset($this->blocks[$block])) {
            return;
        }
        $key = $field.'|'.$reason;
        $this->blocks[$block]['issues'][$key] ??= ['field' => $field, 'reason' => self::REASONS[$reason], 'count' => 0];
        $this->blocks[$block]['issues'][$key]['count']++;
    }

    public function report(): array
    {
        $report = $this->blocks;
        foreach ($report as &$block) {
            $block['considered'] = $block['included'] + $block['partial'] + $block['omitted'];
        }

        return $report;
    }
}
