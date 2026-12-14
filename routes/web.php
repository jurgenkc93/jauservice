<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Http\Controllers\FamilyCollaborationController;
use App\Http\Controllers\FamilyMemoryController;
use App\Http\Controllers\BusinessWorkspaceController;
use App\Services\BusinessWorkspace;

$workspace = function (Request $request) {
    if ($request->path()==='/' && $request->user() && !$request->user()->isAdmin()) return redirect('/familia');
    $session=['user'=>null,'trees'=>[]];
    if($user=$request->user()){
        $trees=DB::table('family_trees')->join('family_members','family_members.tree_id','=','family_trees.id')->where('family_members.user_id',$user->id)->select('family_trees.id','family_trees.name','family_members.role')->get();
        $active=$trees->firstWhere('id',(int)$request->session()->get('active_tree_id'))??$trees->first();
        $tree=$active?DB::table('family_trees')->find($active->id):null;
        $session=['user'=>['id'=>$user->id,'name'=>$user->name,'email'=>$user->email,'isAdmin'=>$user->isAdmin()],'trees'=>$trees,'treeId'=>$tree?->id,'revision'=>$tree?->revision,'people'=>$tree?json_decode($tree->people,true):[]];
        if($user->isAdmin())$session['business']=app(BusinessWorkspace::class)->snapshot($user->id);
        if ($request->route('person') !== null) abort_unless(collect($session['people'])->contains('id',(int)$request->route('person')),404);
        if ($request->route('business') !== null) abort_unless(collect($session['business']['businesses'])->contains('id',(int)$request->route('business')),404);
    }
    return response()->view('workspace',['kinshipTypes'=>$request->user()?DB::table('kinship_types')->orderByRaw('proximity IS NULL')->orderBy('proximity')->orderBy('label')->get():collect(),'collaboration'=>$session])->header('Cache-Control','private, no-store');
};

foreach (['/', '/familia', '/negocios', '/movimientos', '/login'] as $path) {
    $route=Route::get($path, $workspace);
    if($path==='/login')$route->name('login');
    else $route->middleware('auth');
    if(in_array($path,['/negocios','/movimientos']))$route->middleware('admin');
}
Route::get('/familia/{person}', $workspace)->whereNumber('person')->middleware('auth');
Route::get('/negocios/{business}', $workspace)->whereNumber('business')->middleware(['auth','admin']);
Route::get('/invitaciones/{token}', $workspace)->where('token','[A-Za-z0-9]{64}');
Route::post('/api/register',[FamilyCollaborationController::class,'register'])->middleware('throttle:10,1');
Route::post('/api/login',[FamilyCollaborationController::class,'login'])->middleware('throttle:10,1');
Route::post('/api/telemetry',[\App\Http\Controllers\TelemetryController::class,'store'])->middleware('throttle:30,1');
Route::middleware('auth')->group(function(){
    Route::middleware('admin')->group(function(){
        Route::get('/api/businesses/{business}/image',[\App\Http\Controllers\BusinessImageController::class,'show'])->whereNumber('business')->name('business.image');
        Route::post('/api/businesses/{business}/image',[\App\Http\Controllers\BusinessImageController::class,'store'])->whereNumber('business');
        Route::get('/api/business-workspace',[BusinessWorkspaceController::class,'show']);
        Route::put('/api/business-workspace',[BusinessWorkspaceController::class,'save']);
        Route::post('/api/business-workspace/import',[BusinessWorkspaceController::class,'import']);
        Route::get('/api/business-sales/{sale}',[BusinessWorkspaceController::class,'sale']);
    });
    Route::post('/api/trees/{id}/import',[FamilyCollaborationController::class,'import']);
    Route::get('/api/trees/{tree}/people/{person}/memories',[FamilyMemoryController::class,'show'])->whereNumber(['tree','person']);
    Route::post('/api/trees/{tree}/people/{person}/memories',[FamilyMemoryController::class,'save'])->whereNumber(['tree','person']);
    Route::get('/api/family-assets/{asset}',[FamilyMemoryController::class,'download'])->whereNumber('asset')->name('family.asset');
    Route::post('/api/logout',[FamilyCollaborationController::class,'logout']);
    Route::get('/api/trees/{id}',[FamilyCollaborationController::class,'show']);
    Route::put('/api/trees/{id}',[FamilyCollaborationController::class,'update']);
    Route::post('/api/trees/{id}/select',[FamilyCollaborationController::class,'select']);
    Route::post('/api/trees/{id}/invitations',[FamilyCollaborationController::class,'invite'])->middleware('throttle:20,1');
    Route::post('/api/invitations/{token}/accept',[FamilyCollaborationController::class,'accept']);
});
