<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Http\Controllers\FamilyCollaborationController;
use App\Http\Controllers\FamilyMemoryController;
use App\Http\Controllers\BusinessWorkspaceController;
use App\Services\BusinessWorkspace;
use App\Support\WorkspaceAccess;
use App\Http\Controllers\WorkspaceCollaborationController;
use App\Http\Controllers\WorkspaceTaskController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ClientJobController;
use App\Http\Controllers\ProjectContactController;
use App\Http\Controllers\ExampleSiteController;
use App\Http\Controllers\InteractiveQuoteController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\BrandControlController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\CreativeCampaignController;
use App\Http\Controllers\CreativeBatchController;

Route::middleware(['auth','throttle:90,1,creative-panel'])->controller(CreativeCampaignController::class)
    ->prefix('marketing/{brand}/parrilla')->whereNumber('brand')->name('creative.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/catalogo/gestionar', [\App\Http\Controllers\EditorialController::class,'commercial'])->name('commercial');
        Route::post('/configurar/generacion', [\App\Http\Controllers\GenerationController::class, 'save'])->name('settings');
        Route::get('/{campaign}', 'show')->name('show');
        Route::post('/{campaign}', 'change')->name('change');
        Route::post('/{campaign}/lotes/previa', [CreativeBatchController::class, 'preview'])->name('batches.preview');
        Route::get('/{campaign}/lotes/previa', [CreativeBatchController::class, 'back']);
        Route::post('/{campaign}/lotes', [CreativeBatchController::class, 'change'])->name('batches.change');
        Route::get('/{campaign}/lotes', [CreativeBatchController::class, 'progress'])->name('batches.progress');
        Route::get('/{campaign}/{slot}/fondo', 'image')->name('image');
    });

Route::middleware('auth')->prefix('marketing/integraciones')->controller(IntegrationController::class)
    ->name('integrations.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'create')->middleware('throttle:10,1,integration-create')->name('create');
        Route::get('/{identity}', 'show')->whereUuid('identity')->name('show');
        Route::post('/{identity}/credencial/{action}', 'credential')->whereUuid('identity')
            ->whereIn('action', ['rotate', 'revoke', 'disable'])->middleware('throttle:20,1,integration-key')->name('credential');
        Route::post('/{identity}/accesos', 'grant')->whereUuid('identity')->name('grant');
        Route::get('/{identity}/accesos/{grant}', 'preview')->whereUuid(['identity','grant'])->name('preview');
        Route::post('/{identity}/accesos/{grant}/{decision}', 'decide')->whereUuid(['identity','grant'])
            ->whereIn('decision', ['approve','revoke'])->name('decide');
    });

Route::middleware('auth')->controller(BrandControlController::class)->prefix('/marketing/{brand}')->whereNumber('brand')->name('marketing.')->group(function () {
    Route::get('/control/{panel}', 'page')->name('control');
    Route::post('/memoria/{operation}', 'memory')->whereIn('operation', ['sync', 'rebuild'])
        ->middleware('throttle:20,1,brand-memory')->name('memory');
    Route::post('/versiones/{version}/restaurar', 'restore')->whereUuid('version')->name('restore');
    Route::post('/preferencias', 'preference')->name('propose');
    Route::put('/preferencias/{preference}', 'preference')->whereUuid('preference')->name('preference');
    Route::post('/preferencias/{preference}/decision', 'decide')->whereUuid('preference')->name('decision');
    Route::put('/politicas', 'policy')->name('policy');
    Route::put('/recursos/{asset}/derechos', 'rights')->whereNumber('asset')->name('rights');
    Route::post('/recursos/{asset}/restaurar', 'recover')->whereNumber('asset')->name('recover');
});

Route::middleware('auth')->controller(BrandController::class)->name('marketing.')->group(function () {
    Route::get('/marketing', 'index')->name('index');
    Route::get('/negocios/{business}/marketing', 'index')->whereNumber('business')->name('business');
    Route::post('/marketing', 'store')->middleware('throttle:30,1,brand-create')->name('store');
    Route::prefix('/marketing/{brand}')->whereNumber('brand')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::get('/ficha', 'show')->name('sheet');
        Route::put('/', 'update')->name('update');
        Route::post('/archivar', 'archive')->name('archive');
        Route::post('/recursos', 'asset')->middleware('throttle:30,1,brand-upload')->name('upload');
        Route::match(['put', 'delete'], '/recursos/{asset}', 'asset')->whereNumber('asset')->name('asset');
        Route::get('/recursos/{asset}', 'download')->whereNumber('asset')->name('download');
        Route::post('/colaboradores', 'member')->middleware('throttle:20,1,brand-members')->name('invite');
        Route::match(['put', 'delete'], '/colaboradores/{member}', 'member')->whereNumber('member')->name('member');
    });
});

Route::get('/', [CatalogController::class, 'home'])->name('public.home');
Route::post('/contacto', ProjectContactController::class)->name('public.contact');

Route::controller(InteractiveQuoteController::class)->name('calculator.')->group(function () {
    Route::get('/cotizador', 'index')->name('index');
    Route::post('/cotizador/calcular', 'calculate')->middleware('throttle:120,1,calculator-preview')->name('calculate');
    Route::post('/cotizador', 'save')->middleware('throttle:15,1,calculator-save')->name('save');
    Route::get('/cotizador/{id}', 'show')->whereNumber('id')->name('show');
    Route::post('/cotizador/{id}', 'transition')->whereNumber('id')->name('transition');
    Route::middleware(['auth', 'can:manage-quotes'])->group(function () {
        Route::get('/administracion/cotizador', 'settings')->name('settings');
        Route::put('/administracion/cotizador', 'configure')->name('configure');
    });
});

Route::controller(ExampleSiteController::class)->name('examples.')->group(function () {
    Route::get('/ejemplos/{slug}/portada', 'cover')->name('cover');
    Route::get('/ejemplos/{slug}/fotos/{photo}', 'photo')->name('photo');
    Route::get('/ejemplos/{slug}/{page?}', 'show')->name('show');
    Route::prefix('administracion/sitios-de-ejemplo')->middleware(['auth', 'admin'])->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nuevo', 'editor')->name('create');
        Route::post('/', 'save')->name('store');
        Route::post('/vista-previa/{site?}', 'previewChanges')->whereNumber('site')->name('preview-changes');
        Route::get('/{site}/editar', 'editor')->whereNumber('site')->name('edit');
        Route::get('/{site}/vista-previa/{page?}', 'preview')->whereNumber('site')->name('preview');
        Route::get('/{site}/fotos/{photo}', 'previewPhoto')->whereNumber('site')->name('preview-photo');
        Route::get('/{site}/portada', 'previewCover')->whereNumber('site')->name('preview-cover');
        Route::put('/{site}', 'save')->whereNumber('site')->name('update');
        Route::delete('/{site}', 'destroy')->whereNumber('site')->name('destroy');
        Route::post('/{site}/restaurar', 'restore')->whereNumber('site')->name('restore');
    });
});

Route::get('/cotizacion/{token}', [ClientJobController::class, 'published'])
    ->where('token', '[a-f0-9]{64}')->name('quotes.public');
Route::prefix('administracion/clientes')->middleware(['auth', 'can:manage-quotes'])
    ->controller(ClientJobController::class)->group(function () {
        Route::get('/', 'index')->name('jobs.index');
        Route::get('/cotizaciones-disponibles', 'availableQuotes')->name('jobs.quotes');
        Route::post('/', 'saveClient');
        Route::put('/{client}', 'saveClient')->whereNumber('client');
        Route::delete('/{client}', 'deleteClient')->whereNumber('client');
        Route::post('/trabajos', 'saveJob');
        Route::put('/trabajos/{job}', 'saveJob')->whereNumber('job');
        Route::delete('/trabajos/{job}', 'deleteJob')->whereNumber('job');
        Route::get('/trabajos/{job}/cotizacion', 'preview')->whereNumber('job')->name('jobs.preview');
        Route::match(['post', 'delete'], '/trabajos/{job}/liga', 'share')->whereNumber('job');
    });

Route::prefix('administracion/catalogos')->middleware(['auth', 'can:manage-catalog'])
    ->controller(CatalogController::class)->group(function () {
        Route::get('/', 'index')->name('catalog.index');
        Route::post('/', 'saveFamily');
        Route::put('/{family}', 'saveFamily');
        Route::delete('/{family}', 'destroy');
        Route::post('/{family}/paquetes', 'savePackage');
        Route::put('/{family}/paquetes/{package}', 'savePackage');
        Route::delete('/{family}/paquetes/{package}', 'destroy');
    });

Route::controller(PortfolioController::class)->name('portfolio.')->group(function () {
    Route::get('/portafolio', 'show')->name('show');
    Route::post('/portafolio/acceso', 'unlock')->middleware('throttle:6,1,portfolio-access')->name('unlock');
    Route::post('/portafolio/salir', 'lock')->name('lock');
    Route::get('/portafolio/imagen/{file}', 'image')->name('image');
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/administracion/portafolio', 'edit')->name('edit');
        Route::get('/administracion/portafolio/imagen/{file}', 'image')->name('draft-image');
        Route::post('/api/portafolio/borrador', 'save')->name('save');
        Route::post('/api/portafolio/preview', 'preview')->name('preview');
        Route::post('/api/portafolio/publicar', 'publish')->name('publish');
        Route::post('/api/portafolio/retirar', 'unpublish')->name('unpublish');
    });
});

$workspace = function (Request $request) {
    if ($request->is('inicio') && !$request->user()->canManageFinance() && WorkspaceAccess::owner($request)===$request->user()->id) return redirect('/familia');
    $session=['user'=>null,'trees'=>[]];
    if($user=$request->user()){
        $owner=WorkspaceAccess::owner($request);
        $shared=$owner!==$user->id;
        if($request->is('invitaciones/*'))abort_unless($user->isFamilyUser(),403);
        $trees=$user->isFamilyUser()?DB::table('family_trees')->join('family_members','family_members.tree_id','=','family_trees.id')->where('family_members.user_id',$user->id)->select('family_trees.id','family_trees.name','family_members.role')->get():collect();
        $active=$trees->firstWhere('id',(int)$request->session()->get('active_tree_id'))??$trees->first();
        $tree=$active?DB::table('family_trees')->find($active->id):null;
        $session=['user'=>['id'=>$user->id,'name'=>$user->name,'email'=>$user->email,'isAdmin'=>$user->isAdmin(),'role'=>$user->accessRole(),'canFamily'=>$user->isFamilyUser(),'canFinance'=>$user->canManageFinance(),'locale'=>$user->locale??'es-MX','timezone'=>$user->timezone??'UTC'],'trees'=>$trees,'treeId'=>$tree?->id,'revision'=>$tree?->revision,'people'=>$tree?json_decode($tree->people,true):[]];
        $session['workspace']=['ownerId'=>$owner,'isOwner'=>!$shared,'spaces'=>WorkspaceAccess::spaces($user),'members'=>WorkspaceAccess::members($owner,null,$user->id)];
        $session['user']['canViewFinance']=$user->canManageFinance()||$shared;
        if($user->canManageFinance()||$shared)$session['business']=app(BusinessWorkspace::class)->snapshotFor($owner,$user->id);
        $session['taskBoard']=app(WorkspaceTaskController::class)->snapshot($owner,$user->id);
        if ($request->route('person') !== null) abort_unless(collect($session['people'])->contains('id',(int)$request->route('person')),404);
        if ($request->route('business') !== null) abort_unless(collect($session['business']['businesses'])->contains('id',(int)$request->route('business')),404);
    }
    return response()->view('workspace',['kinshipTypes'=>$request->user()?DB::table('kinship_types')->orderByRaw('proximity IS NULL')->orderBy('proximity')->orderBy('label')->get():collect(),'collaboration'=>$session])->header('Cache-Control','private, no-store');
};

foreach (['/inicio', '/familia', '/negocios', '/movimientos', '/tareas', '/colaboradores', '/usuarios', '/login'] as $path) {
    $route=Route::get($path, $workspace);
    if($path==='/login')$route->name('login');
    else $route->middleware('auth');
    if(in_array($path,['/negocios','/movimientos']))$route->middleware('finance');
    if($path==='/usuarios')$route->middleware('admin');
    if($path==='/familia')$route->middleware('family');
}
Route::get('/familia/{person}', $workspace)->whereNumber('person')->middleware(['auth','family']);
Route::get('/negocios/{business}', $workspace)->whereNumber('business')->middleware(['auth','finance']);
Route::get('/negocios/{business}/roadmaps', $workspace)->whereNumber('business')->middleware(['auth','finance']);
Route::get('/invitaciones/{token}', $workspace)->where('token','[A-Za-z0-9]{64}');
Route::post('/api/register',[FamilyCollaborationController::class,'register'])->middleware('throttle:10,1,account-register');
Route::post('/api/login',[FamilyCollaborationController::class,'login'])->middleware('throttle:login');
Route::post('/api/telemetry',[\App\Http\Controllers\TelemetryController::class,'store'])->middleware('throttle:30,1,client-telemetry');
Route::middleware('auth')->group(function(){
    Route::get('/api/workspace-collaborators',[WorkspaceCollaborationController::class,'index']);
    Route::post('/api/workspaces/select',[WorkspaceCollaborationController::class,'select']);
    Route::post('/api/workspace-collaborators/lookup',[WorkspaceCollaborationController::class,'lookup'])->middleware('throttle:30,1,workspace-lookup');
    Route::post('/api/workspace-collaborators',[WorkspaceCollaborationController::class,'store'])->middleware('throttle:30,1,workspace-members');
    Route::delete('/api/workspace-collaborators/{user}',[WorkspaceCollaborationController::class,'destroy'])->whereNumber('user');
    Route::get('/api/workspace-tasks',[WorkspaceTaskController::class,'index']);
    Route::post('/api/workspace-tasks/preview', [WorkspaceTaskController::class, 'previewDescription'])->middleware('throttle:60,1,task-preview');
    Route::middleware('throttle:60,1,workspace-task-statuses')->group(function () {
        Route::post('/api/workspace-task-statuses', [WorkspaceTaskController::class, 'status']);
        Route::match(['put', 'delete'], '/api/workspace-task-statuses/{status}', [WorkspaceTaskController::class, 'status'])->whereNumber('status');
    });
    Route::post('/api/workspace-tasks',[WorkspaceTaskController::class,'save'])->middleware('throttle:120,1,workspace-tasks');
    Route::put('/api/workspace-tasks/{task}',[WorkspaceTaskController::class,'save'])->whereUuid('task')->middleware('throttle:120,1,workspace-tasks');
    Route::post('/api/workspace-tasks/{task}/comments',[WorkspaceTaskController::class,'comment'])->whereUuid('task')->middleware('throttle:60,1,workspace-comments');
    Route::get('/api/account',[\App\Http\Controllers\AccountSettingsController::class,'show']);
    Route::get('/api/account/sessions',[\App\Http\Controllers\AccountSettingsController::class,'sessions']);
    Route::middleware('throttle:10,1,account-settings')->group(function(){
        Route::put('/api/account/profile',[\App\Http\Controllers\AccountSettingsController::class,'profile']);
        Route::put('/api/account/preferences',[\App\Http\Controllers\AccountSettingsController::class,'preferences']);
        Route::post('/api/account/sessions/revoke',[\App\Http\Controllers\AccountSettingsController::class,'revokeSessions']);
    });
    Route::put('/api/account/password',[\App\Http\Controllers\AccountPasswordController::class,'update'])->middleware('throttle:5,1,account-password');
    Route::middleware('admin')->group(function(){
        Route::get('/api/users',[\App\Http\Controllers\UserManagementController::class,'index']);
        Route::middleware('throttle:30,1,user-management')->group(function(){
            Route::post('/api/users',[\App\Http\Controllers\UserManagementController::class,'store']);
            Route::put('/api/users/{user}',[\App\Http\Controllers\UserManagementController::class,'update'])->whereNumber('user');
            Route::patch('/api/users/{user}/status',[\App\Http\Controllers\UserManagementController::class,'status'])->whereNumber('user');
            Route::delete('/api/users/{user}',[\App\Http\Controllers\UserManagementController::class,'destroy'])->whereNumber('user');
        });
    });
    Route::middleware('finance')->group(function(){
        Route::get('/movimientos/{movement}/ticket', [BusinessWorkspaceController::class, 'ticket'])
            ->where('movement', '[a-zA-Z0-9_-]{1,80}')->name('movement.ticket');
        Route::get('/api/businesses/{business}/image',[\App\Http\Controllers\BusinessImageController::class,'show'])->whereNumber('business')->name('business.image');
        Route::post('/api/businesses/{business}/image',[\App\Http\Controllers\BusinessImageController::class,'store'])->whereNumber('business');
        Route::get('/api/business-workspace',[BusinessWorkspaceController::class,'show']);
        Route::put('/api/business-workspace',[BusinessWorkspaceController::class,'save']);
        Route::post('/api/business-workspace/import',[BusinessWorkspaceController::class,'import']);
        Route::get('/api/business-sales/{sale}',[BusinessWorkspaceController::class,'sale']);
    });
    Route::post('/api/logout',[FamilyCollaborationController::class,'logout']);
    Route::middleware('family')->group(function(){
        Route::post('/api/trees/{id}/import',[FamilyCollaborationController::class,'import']);
        Route::get('/api/trees/{tree}/people/{person}/memories',[FamilyMemoryController::class,'show'])->whereNumber(['tree','person']);
        Route::post('/api/trees/{tree}/people/{person}/memories',[FamilyMemoryController::class,'save'])->whereNumber(['tree','person']);
        Route::get('/api/family-assets/{asset}',[FamilyMemoryController::class,'download'])->whereNumber('asset')->name('family.asset');
        Route::get('/api/trees/{id}',[FamilyCollaborationController::class,'show']);
        Route::put('/api/trees/{id}',[FamilyCollaborationController::class,'update']);
        Route::post('/api/trees/{id}/select',[FamilyCollaborationController::class,'select']);
        Route::post('/api/trees/{id}/invitations',[FamilyCollaborationController::class,'invite'])->middleware('throttle:20,1,family-invite');
        Route::post('/api/invitations/{token}/accept',[FamilyCollaborationController::class,'accept']);
    });
});
