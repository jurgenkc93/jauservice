<?php

namespace App\Services;

use App\Models\ServiceCatalog as Catalog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ServiceCatalog
{
    public function read(): array
    {
        return DB::transaction(function () {
            $revision = DB::table('catalog_state')->where('id', 1)->sharedLock()->value('revision');
            if ($revision === null) {
                throw new RuntimeException('Inicializa los catálogos con php artisan db:seed --class=ServiceCatalogSeeder.');
            }

            return ['revision' => (int) $revision, 'families' => $this->families()];
        });
    }

    public function publicFamilies(): array
    {
        $public = [];
        foreach ($this->read()['families'] as $code => $family) {
            $packages = $family['packages'];
            $visible = array_filter($packages, fn ($item) => $item['visible'] ?? true);
            if (!$visible) {
                continue;
            }

            $family['packages'] = $visible;
            $hidden = array_diff_key($packages, $visible);
            if ($hidden) {
                $family = $this->publicServices($code, $family, $hidden);
            }
            $public[$code] = $family;
        }

        return $public;
    }

    private function publicServices(string $code, array $family, array $hidden): array
    {
        // Keep shared services and independent extras, but omit plans exclusive to hidden packages.
        $visible = $family['packages'];
        foreach (['setup', 'maintenance'] as $group) {
            $links = fn (array $packages) => collect($packages)->pluck($group)->flatten()->filter()->all();
            $private = array_diff($links($hidden), $links($visible));
            if ($private) {
                $family['services'][$group] = array_diff_key($family['services'][$group], array_flip($private));
                if (!$family['services'][$group]) {
                    unset($family['notes'][$group]);
                }
            }
        }

        // The original publication copy lists packages by name. Preserve custom editor text.
        if ($code === 'sitios' && array_intersect(['modalidades', 'publicacion'], array_column($hidden, 'setup'))) {
            $setup = &$family['services']['setup'];
            $defaults = config('catalog.families.sitios.services.setup');
            if (isset($setup['modalidades']) && $setup['modalidades']['name'] === ($defaults['modalidades']['name'] ?? null)) {
                $setup['modalidades']['name'] = 'Modalidades de entrega';
            }
            if (isset($setup['publicacion']) && $setup['publicacion']['detail'] === ($defaults['publicacion']['detail'] ?? null)) {
                $setup['publicacion']['detail'] = 'Pago único para los paquetes con publicación opcional. Se publica en una dirección estándar, sin mensualidad obligatoria. Las modalidades publicadas ya lo incluyen.';
            }
        }

        return $family;
    }

    public function seed(int $version, Closure $source, Closure $upgrade): void
    {
        DB::transaction(function () use ($version, $source, $upgrade) {
            // Claim the version before reading. A failed import also rolls back this claim.
            $state = DB::table('catalog_state')->where('id', 1);
            if (!(clone $state)->where('seed_version', '<', $version)->update(['seed_version' => $version])) {
                return;
            }

            $revision = $state->value('revision');
            $initial = $revision === null;
            $data = $initial ? $source() : ['revision' => $revision, 'families' => $this->families()];
            $before = $initial ? [] : $data['families'];
            $families = $upgrade($data['families']);
            foreach ($families as $code => $family) {
                if (($before[$code] ?? null) !== $family) {
                    $this->saveFamily($code, $family, $before[$code] ?? []);
                }
            }
            $state->update(['revision' => $data['revision'] + (int) ($families !== $data['families'])]);
        }, 3);
    }

    public function change(int $revision, Closure $edit): array
    {
        return DB::transaction(function () use ($revision, $edit) {
            // Acquire the write lock before reading, including on SQLite.
            $updated = DB::table('catalog_state')->where('id', 1)->where('revision', $revision)->increment('revision');
            abort_unless($updated, 409, 'El catálogo cambió en otra ventana. Recarga la página antes de guardar.');

            $before = $this->families();
            $families = $before;
            $code = $edit($families);
            if (isset($families[$code])) {
                $this->saveFamily($code, $families[$code], $before[$code] ?? []);
            } else {
                Catalog::where('code', $code)->delete();
                $code = null;
            }

            return ['family' => $code, 'revision' => $revision + 1];
        }, 3);
    }

    private function families(): array
    {
        $families = [];
        foreach (Catalog::with(['packages', 'services'])->orderBy('id')->get() as $catalog) {
            $family = $this->fields($catalog);
            $family['setupLabel'] = $family['setup_label'];
            unset($family['setup_label']);
            $family['packages'] = [];
            foreach ($catalog->packages as $package) {
                $item = $this->fields($package);
                // Older catalog files and seed data omit the flag for published packages.
                if ($package->is_visible === false) {
                    $item['visible'] = false;
                }
                if (isset($item['price_label'])) {
                    $item['priceLabel'] = $item['price_label'];
                    unset($item['price_label']);
                }
                $family['packages'][$package->code] = $item;
            }
            $family['services'] = array_fill_keys(array_keys(config('catalog.groups')), []);
            foreach ($catalog->services as $service) {
                $family['services'][$service->category][$service->code] = $this->fields($service);
            }
            $families[$catalog->code] = $family;
        }

        return $families;
    }

    private function fields(Model $row): array
    {
        return array_filter($row->only($row->getFillable()), static fn ($value) => $value !== null);
    }

    private function saveFamily(string $code, array $family, array $before = []): void
    {
        $catalog = Catalog::firstOrNew(['code' => $code]);
        $catalog->code = $code;
        $catalog->fill([
            'label' => $family['label'],
            'heading' => $family['heading'] ?? null,
            'theme' => $family['theme'] ?? null,
            'goal' => $family['goal'],
            'purpose' => $family['purpose'],
            'intro' => $family['intro'],
            'setup_label' => $family['setupLabel'],
            'notes' => $family['notes'],
        ])->save();

        $oldPackages = $before['packages'] ?? [];
        $removed = array_diff_key($oldPackages, $family['packages']);
        if ($removed) {
            $catalog->packages()->whereIn('code', array_keys($removed))->delete();
        }
        $keys = array_keys($family['packages']);
        $reorder = array_keys($oldPackages) !== $keys;
        foreach ($keys as $position => $key) {
            $item = $family['packages'][$key];
            if (!$reorder && $oldPackages[$key] === $item) {
                continue;
            }
            $package = $catalog->packages()->firstOrNew(['code' => $key]);
            $package->code = $key;
            $package->is_visible = $item['visible'] ?? $oldPackages[$key]['visible'] ?? true;
            if ($reorder) {
                $package->position = $position;
            }
            $item['price_label'] = $item['priceLabel'] ?? null;
            // The editor submits a replacement. Clear fields omitted when switching pricing modes.
            foreach ($package->getFillable() as $field) {
                $package->$field = $item[$field] ?? null;
            }
            $package->save();
        }

        foreach ($family['services'] as $group => $services) {
            if (($before['services'][$group] ?? []) === $services) {
                continue;
            }
            $catalog->services()->where('category', $group)->whereNotIn('code', array_keys($services))->delete();
            $position = 0;
            foreach ($services as $key => $item) {
                $service = $catalog->services()->firstOrNew(['category' => $group, 'code' => $key]);
                $service->category = $group;
                $service->code = $key;
                $service->position = $position++;
                $service->fill(['name' => $item['name'], 'price' => $item['price'] ?? null, 'detail' => $item['detail']])->save();
            }
        }
    }
}
