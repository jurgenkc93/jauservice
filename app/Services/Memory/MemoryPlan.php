<?php

namespace App\Services\Memory;

final class MemoryPlan
{
    public array $write = [];

    public array $retire = [];

    public array $counts = ['added' => 0, 'modified' => 0, 'removed' => 0];

    public array $rows = [];

    public array $usable = [];

    public int $pending = 0;

    public int $retired = 0;

    public function __construct(array $current, array $entries, bool $manual, bool $rebuild)
    {
        foreach ($current['sources'] as $key => $hash) {
            $entry = $entries[$key] ?? null;
            $active = isset($entry['fingerprint']);
            $same = $active && $entry['fingerprint'] === $hash;
            $approved = $same && $entry['confirmed'];
            $usable = $same && (! $current['human'] || $approved);
            if ($usable) {
                $this->usable[] = $key;
            } else {
                $this->pending++;
            }
            $action = $usable ? 'Vigente' : ($active ? 'Cambio' : 'Alta');
            if (! $manual && $current['human'] && ! $approved) {
                // No unattended approval. Retire obsolete fingerprints even if their replacements wait.
                if ($active) {
                    $this->retire[] = $key;
                }
                $action = 'Por confirmar';
            } else {
                if (! $usable) {
                    $this->counts[$active ? 'modified' : 'added']++;
                }
                if ($rebuild || ! $usable || ($manual && ! $approved)) {
                    $this->write[$key] = ['fingerprint' => $hash, 'confirmed' => $manual || $approved];
                }
            }
            $this->rows[$key] = $action;
        }
        foreach (array_diff_key($entries, $current['sources']) as $key => $entry) {
            if ($entry['retired_at']) {
                $this->rows[$key] = 'Retirada';
                $this->retired++;
            } else {
                $this->rows[$key] = 'Baja';
                $this->retire[] = $key;
                $this->pending++;
            }
        }
        $this->counts['removed'] = count($this->retire);
    }
}
