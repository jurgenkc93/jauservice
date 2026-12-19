<?php

namespace Database\Seeders;

use App\Services\ServiceCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use UnexpectedValueException;

class ServiceCatalogSeeder extends Seeder
{
    public function run(ServiceCatalog $catalog): void
    {
        $catalog->initialize(function () {
            $disk = Storage::disk('catalog');
            $data = $disk->exists('catalog.json')
                ? json_decode($disk->get('catalog.json'), true, 64, JSON_THROW_ON_ERROR)
                : ['revision' => 0, 'families' => config('catalog.families')];

            if (!is_int($data['revision'] ?? null) || $data['revision'] < 0 || !is_array($data['families'] ?? null)) {
                throw new UnexpectedValueException('El catálogo inicial no tiene una revisión y catálogos válidos.');
            }

            foreach ($data['families'] as $code => $family) {
                $services = $family['services'] ?? [];
                if (!is_array($family['packages'] ?? null) || array_diff_key(config('catalog.groups'), $services)) {
                    throw new UnexpectedValueException("Faltan paquetes o grupos de servicios en {$code}.");
                }
                foreach ($family['packages'] as $key => $package) {
                    if ((isset($package['setup']) && !isset($services['setup'][$package['setup']]))
                        || array_diff($package['maintenance'] ?? [], array_keys($services['maintenance']))) {
                        throw new UnexpectedValueException("El paquete {$code}/{$key} tiene servicios inexistentes.");
                    }
                }
            }

            return $data;
        });
    }
}
