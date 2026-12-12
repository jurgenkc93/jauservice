<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FamilyAccess
{
    public static function tree(Request $request, int $id, bool $lock = false): object
    {
        abort_unless(DB::table('family_members')->where('tree_id', $id)
            ->where('user_id', $request->user()->id)->exists(), 403, 'No tienes acceso a este árbol.');
        $query = DB::table('family_trees')->where('id', $id);
        $tree = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($tree, 404);
        return $tree;
    }

    public static function person(Request $request, int $treeId, int $personId, bool $lock = false): object
    {
        $tree = self::tree($request, $treeId, $lock);
        abort_unless(collect(json_decode($tree->people, true))->contains('id', $personId), 404, 'No se encontró la persona.');
        return $tree;
    }
}
