<?php

namespace Database\Seeders;

use App\Services\ServiceCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use UnexpectedValueException;

class ServiceCatalogSeeder extends Seeder
{
    private const VERSION = 1;

    public function run(ServiceCatalog $catalog): void
    {
        $catalog->seed(self::VERSION, function () {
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
        }, $this->consolidate(...));
    }

    private function consolidate(array $families): array
    {
        $defaults = config('catalog.families');
        if (!empty($families['sitios']['packages']) && isset($defaults['sitios']['packages']['express-mini'])) {
            $sites = &$families['sitios'];
            $plans = &$sites['services']['maintenance'];
            $sites['packages'] = ['express-mini' => $sites['packages']['express-mini']
                ?? $defaults['sitios']['packages']['express-mini']] + $sites['packages'];
            $plans = ['hospedaje' => $plans['hospedaje']
                ?? $defaults['sitios']['services']['maintenance']['hospedaje']] + $plans;
            foreach (['express', 'express-plus', 'landing', 'informativo', 'catalogo'] as $code) {
                if (($sites['packages'][$code]['maintenance'] ?? null) === ['estatico']) {
                    $sites['packages'][$code]['maintenance'] = ['hospedaje', 'estatico'];
                }
            }
            if (isset($plans['estatico'])) {
                $sites['notes']['maintenance'] ??= $defaults['sitios']['notes']['maintenance'];
            }
            unset($sites, $plans);
        }

        // Replace only fields that still match the previous edition, never an entire row.
        $previous = [
            'sitios.packages.express.scope' => [
                'Tú entregas los textos y las imágenes finales.',
                'Adaptamos el contenido a la plantilla y corregimos los errores de entrega.',
            ],
            'sitios.packages.express.exclusions' => ['Cambios de diseño después de la entrega.'],
            'sitios.services.setup.publicacion.detail' => 'Opcional para Landing personalizada, Sitio informativo y Catálogo estático. Se publica una vez en una dirección web estándar.',
            'sitios.services.maintenance.estatico.name' => 'Cuidado del sitio',
            'sitios.services.maintenance.estatico.detail' => 'Revisión mensual de enlaces y contacto, más una solicitud de cambios menores en textos o imágenes de secciones existentes. No incluye nuevas secciones ni rediseño.',
            'sitios.services.extras.dominio.detail' => 'No incluye compra, renovación ni migración de correo.',
            'sitios.services.extras.formulario.detail' => 'Solo si el paquete no lo incluye. Envío a un correo y confirmación en pantalla. Sin historial, adjuntos ni cuotas del servicio de envío.',
            'informacion.packages.miniapp.term' => '1 mes',
            'informacion.packages.miniapp.exclusions' => ['Sincronización con otras plataformas y reportes personalizados.'],
            'informacion.packages.foro.term' => null,
            'informacion.packages.foro.exclusions' => ['Carga de todo el catálogo o curso, migración de usuarios y desarrollo de funciones nuevas.'],
            'informacion.notes.setup' => 'La instalación no incluye suscripción ni migración.',
            'sistemas.packages.plataforma.price' => 'Bajo cotización',
            'sistemas.packages.plataforma.term' => null,
            'sistemas.notes.setup' => 'El servidor, el dominio y los demás servicios externos son gastos separados.',
        ];
        foreach ($previous as $path => $old) {
            $parent = substr($path, 0, strrpos($path, '.'));
            if (Arr::has($families, $parent) && Arr::has($defaults, $path) && Arr::get($families, $path) === $old) {
                Arr::set($families, $path, Arr::get($defaults, $path));
            }
        }

        return $families;
    }
}
