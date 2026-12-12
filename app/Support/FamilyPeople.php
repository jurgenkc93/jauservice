<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;

class FamilyPeople
{
    public static function validate(array $people): array
    {
        Validator::make(['people' => $people], [
            'people' => 'required|array|min:1|max:3000',
            'people.*' => 'required|array',
            'people.*.id' => 'required|integer|min:1|distinct',
            'people.*.name' => 'required|string|max:300',
            'people.*.birth' => 'nullable|regex:/^\d{4}(-\d{2}-\d{2})?$/',
            'people.*.death' => 'nullable|regex:/^\d{4}(-\d{2}-\d{2})?$/',
            'people.*.photo' => 'nullable|string|max:60000',
            'people.*.mother' => 'nullable|integer|min:0',
            'people.*.father' => 'nullable|integer|min:0',
            'people.*.legacyParent' => 'nullable|integer|min:0',
            'people.*.referencePerson' => 'nullable|integer|min:0',
            'people.*.partnerLabels' => 'nullable|array|max:3000',
            'people.*.partnerLabels.*' => 'nullable|string|max:100',
            'people.*.spouses' => 'nullable|array|max:3000',
            'people.*.spouses.*' => 'integer|min:1',
        ])->validate();
        // Keep the existing rendering fields, but canonicalize identifiers for both SQL drivers.
        foreach ($people as &$p) {
            $p['id'] = (int) $p['id'];
            $p['mother'] = (int) ($p['mother'] ?? 0);
            $p['father'] = (int) ($p['father'] ?? 0);
            $p['spouses'] = array_values(array_unique(array_map('intval', $p['spouses'] ?? [])));
            if (!empty($p['photo'])) {
                abort_unless(preg_match('#^data:image/(webp|jpeg|png);base64,([A-Za-z0-9+/=]+)$#', $p['photo'], $matches), 422, 'La foto principal no es válida.');
                $image = @getimagesizefromstring(base64_decode($matches[2], true) ?: '');
                abort_unless($image && $image[0] <= 256 && $image[1] <= 256, 422, 'La foto principal debe ser una miniatura válida de hasta 256 píxeles.');
            }
        }
        unset($p);
        $byId = collect($people)->keyBy('id');
        $visited = $visiting = [];
        $visit = function (int $id) use (&$visit, &$visited, &$visiting, $byId) {
            abort_if(isset($visiting[$id]), 422, 'Los progenitores forman un ciclo.');
            if (isset($visited[$id])) return;
            $visiting[$id] = true;
            $p = $byId[$id];
            abort_if($p['mother'] && $p['mother'] === $p['father'], 422, 'Madre y padre deben ser personas diferentes.');
            foreach (array_filter([$p['mother'], $p['father']]) as $parent) {
                abort_unless(isset($byId[$parent]), 422, 'No se encontró un progenitor del árbol.');
                $visit($parent);
            }
            foreach ($p['spouses'] as $partner) abort_unless(isset($byId[$partner]) && $partner !== $id, 422, 'La pareja no es válida.');
            unset($visiting[$id]);
            $visited[$id] = true;
        };
        foreach ($byId->keys() as $id) $visit($id);
        return array_values($people);
    }
}
