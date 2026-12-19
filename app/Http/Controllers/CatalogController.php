<?php

namespace App\Http\Controllers;

use App\Services\ServiceCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogController extends Controller
{
    private const THEMES = ['sitios' => 'Azul', 'informacion' => 'Verde', 'sistemas' => 'Naranja'];
    private const ICONS = [
        'art-express' => 'Archivos', 'art-express-plus' => 'Publicación', 'art-landing' => 'Diseño',
        'art-informativo' => 'Sitio', 'art-catalogo' => 'Tienda', 'art-local' => 'Equipo',
        'art-miniapp' => 'Código', 'art-modulo' => 'Módulo', 'art-sistema' => 'Sistema',
        'art-plataforma' => 'Plataforma', 'icon-informacion' => 'Documento',
    ];

    public function __construct(private ServiceCatalog $catalog) {}

    public function home()
    {
        $families = array_filter($this->catalog->read()['families'], fn ($family) => !empty($family['packages']));
        return view('welcome', compact('families'));
    }

    public function index()
    {
        return view('welcome', $this->catalog->read() + [
            'themes' => self::THEMES,
            'icons' => self::ICONS,
        ]);
    }

    public function saveFamily(Request $request, ?string $family = null)
    {
        $rules = [
            'revision' => 'required|integer|min:0',
            'label' => 'required|string|max:65',
            'heading' => 'nullable|string|max:100',
            'theme' => ['required', Rule::in(array_keys(self::THEMES))],
            'goal' => 'required|string|max:90',
            'purpose' => 'nullable|string|max:90',
            'intro' => 'required|string|max:700',
            'setupLabel' => 'nullable|string|max:60',
            'services' => 'array:setup,maintenance,extras',
            'notes' => 'array:setup,maintenance,extras',
            'notes.*' => 'nullable|string|max:700',
        ];
        foreach (config('catalog.groups') as $type => $title) {
            $rules["services.$type"] = 'array|list|max:40';
            $rules["services.$type.*"] = 'array:id,name,price,detail';
            $rules["services.$type.*.id"] = ['nullable', 'string', 'distinct', 'regex:/^[a-z][a-z0-9-]{0,63}$/'];
            $rules["services.$type.*.name"] = 'required|string|max:140';
            $rules["services.$type.*.price"] = ($type === 'maintenance' ? 'required' : 'nullable').'|string|max:80';
            $rules["services.$type.*.detail"] = 'required|string|max:1800';
        }

        $data = $request->validate($rules);
        return $this->catalog->change($data['revision'], function (array &$families) use ($family, $data) {
            abort_if($family !== null && !isset($families[$family]), 404);
            $id = $family ?? 'cat-'.Str::uuid();
            $old = $families[$id] ?? [];
            $next = $data;
            unset($next['revision']);
            $next['purpose'] ??= $data['goal'];
            $next['setupLabel'] ??= 'Instalación';
            $next['packages'] = $old['packages'] ?? [];
            $next['notes'] = $data['notes'] ?? $old['notes'] ?? [];
            $next['services'] = [];

            foreach (config('catalog.groups') as $type => $title) {
                $services = $old['services'][$type] ?? [];
                if (isset($data['services'][$type])) {
                    $services = [];
                    foreach ($data['services'][$type] as $service) {
                        $key = $service['id'] ?? 'svc-'.Str::uuid();
                        unset($service['id']);
                        $services[$key] = $service;
                    }
                }
                $next['services'][$type] = $services;
            }

            foreach ($next['packages'] as $package) {
                $this->checkServices($next, $package);
            }
            $families[$id] = $next;
            return $id;
        });
    }

    public function savePackage(Request $request, string $family, ?string $package = null)
    {
        $data = $request->validate([
            'revision' => 'required|integer|min:0',
            'name' => 'required|string|max:100',
            'icon' => ['nullable', Rule::in(array_keys(self::ICONS))],
            'result' => 'required|string|max:700',
            'limits' => 'array|list|max:15',
            'limits.*' => 'required|string|max:150',
            'scope' => 'required|array|list|max:40',
            'scope.*' => 'required|string|max:700',
            'exclusions' => 'array|list|max:40',
            'exclusions.*' => 'required|string|max:700',
            'term' => 'nullable|string|max:100',
            'price' => 'required_without:modes|prohibits:modes|nullable|string|max:70',
            'priceLabel' => 'nullable|string|max:60',
            'modes' => 'sometimes|array|list|min:2|max:12',
            'modes.*' => 'array:name,price',
            'modes.*.name' => 'required|string|distinct:ignore_case|max:80',
            'modes.*.price' => 'required|string|max:70',
            'setup' => 'nullable|string|max:64',
            'maintenance' => 'array|list|max:40',
            'maintenance.*' => 'required|string|distinct|max:64',
        ]);

        return $this->catalog->change($data['revision'], function (array &$families) use ($family, $package, $data) {
            abort_unless(isset($families[$family]), 404);
            abort_if($package !== null && !isset($families[$family]['packages'][$package]), 404);
            $id = $package ?? 'pkg-'.Str::uuid();
            $next = $data;
            unset($next['revision']);
            $next['limits'] ??= [];
            if (isset($data['modes'])) {
                $next['modes'] = array_column($data['modes'], 'price', 'name');
                unset($next['price']);
            }
            $this->checkServices($families[$family], $next);
            $families[$family]['packages'][$id] = $next;
            return $family;
        });
    }

    private function checkServices(array $family, array $package): void
    {
        $services = $family['services'];
        if ((isset($package['setup']) && !isset($services['setup'][$package['setup']]))
            || array_diff($package['maintenance'] ?? [], array_keys($services['maintenance']))) {
            throw ValidationException::withMessages([
                'services' => 'Revisa los servicios de «'.$package['name'].'». Para eliminar un servicio, primero desvincúlalo de sus paquetes.',
            ]);
        }
    }

    public function destroy(Request $request, string $family, ?string $package = null)
    {
        $data = $request->validate(['revision' => 'required|integer|min:0', 'confirm' => 'accepted']);
        return $this->catalog->change($data['revision'], function (array &$families) use ($family, $package) {
            abort_unless(isset($families[$family]), 404);
            if ($package === null) {
                unset($families[$family]);
                return $family;
            }
            abort_unless(isset($families[$family]['packages'][$package]), 404);
            unset($families[$family]['packages'][$package]);
            return $family;
        });
    }
}
