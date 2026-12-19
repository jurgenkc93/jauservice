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

    // Claim the initial import inside the same transaction as every inserted row.
    public function initialize(Closure $source): void
    {
        DB::transaction(function () use ($source) {
            if (!DB::table('catalog_state')->where('id', 1)->whereNull('revision')->update(['revision' => 0])) {
                return;
            }

            $data = $source();
            foreach ($data['families'] as $code => $family) {
                $this->saveFamily($code, $family);
            }
            DB::table('catalog_state')->where('id', 1)->update(['revision' => $data['revision']]);
        });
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
        foreach ($family['packages'] as $key => $item) {
            if (($oldPackages[$key] ?? null) === $item) {
                continue;
            }
            $package = $catalog->packages()->firstOrNew(['code' => $key]);
            $package->code = $key;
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
