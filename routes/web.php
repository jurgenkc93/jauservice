<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

$workspace = fn () => view('workspace', ['kinshipTypes' => DB::table('kinship_types')
    ->orderByRaw('proximity IS NULL')->orderBy('proximity')->orderBy('label')->get()]);

foreach (['/', '/familia', '/negocios', '/movimientos', '/login'] as $path) {
    Route::get($path, $workspace);
}
Route::get('/familia/{person}', $workspace)->whereNumber('person');
