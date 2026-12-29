<?php

use App\Models\BusinessProject;
use App\Models\MarketingCampaign;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

defined('STDIN') && ($batches ?? false) || exit(1);
$owner = User::whereEmail($accounts['adminEmail'])->firstOrFail();
$project = BusinessProject::create(['user_id'=>$owner->id, 'client_id'=>1, 'content'=>['id'=>1,'type'=>'Negocio','name'=>'Estudio de prueba','description'=>'Prueba','icon'=>'N']]);
$brand = $project->brands()->create(['name'=>'Marca de prueba', 'status'=>'active', 'profile'=>[], 'guidelines'=>[]])->refresh();
$brand->policies()->create(['revision'=>1, 'author_id'=>$owner->id, 'settings'=>[
    'external'=>true, 'commercial'=>true, 'visual'=>true, 'images'=>true, 'text'=>true, 'human'=>true,
]]);
$pilot = (string) Str::uuid();
$plan = MarketingCampaign::create(['owner_id'=>$owner->id, 'brand_id'=>$brand->id,
    'strategy'=>['name'=>'Piloto ficticio','objective'=>'Prueba','audience'=>'Prueba','offer'=>'Prueba','cta'=>'Prueba']]);
$grid = $plan->grids()->create(['owner_id'=>$owner->id, 'brand_id'=>$brand->id, 'cards'=>[],
    'brief'=>['name'=>'Piloto ficticio','count'=>0,'grid_name'=>'Datos de prueba']]);
DB::table('creative_jobs')->insert(['uuid'=>$pilot,'campaign_id'=>$grid->id,'service'=>(string) Str::uuid(),
    'batch'=>(string) Str::uuid(),'slot'=>'P01A','version'=>1,'brand_revision'=>1,'provider'=>'gemini','model'=>'fixture',
    'kind'=>'image','state'=>'done','expires_at'=>now()]);
// Solo los procesos HTTP de prueba reciben estos valores efímeros. Sin credenciales de proveedor.
foreach (['CREATIVE_ENABLED'=>'true','CREATIVE_BATCHES_ENABLED'=>'true','CREATIVE_GEMINI_READY'=>'true',
    'CREATIVE_GEMINI_IMAGE'=>'simulado','CREATIVE_GEMINI_TEXT'=>'texto-simulado','CREATIVE_GEMINI_CENTS'=>'8',
    'CREATIVE_TEXT_CENTS'=>'2','CREATIVE_MAX_CALLS'=>'6','CREATIVE_MAX_USD_CENTS'=>'48',
    'CREATIVE_BRAND_LIMITS'=>json_encode([$brand->uuid=>['gemini'=>['monthly_cents'=>48,'pilot_job'=>$pilot]]])
] as $key=>$value) {
    putenv($key.'='.$value);
}
if ($mysql) {
    $peer = proc_open([PHP_BINARY, '-d', 'upload_tmp_dir='.$directory.'/uploads', '-S', '127.0.0.1:18081', '-t', $root.'/public',
        $root.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'],
        [0=>STDIN, 1=>STDOUT, 2=>STDERR], $pipes, $root.'/public');
    register_shutdown_function(static function () use ($peer) {
        if (is_resource($peer)) {
            proc_terminate($peer);
            proc_close($peer);
        }
    });
}
