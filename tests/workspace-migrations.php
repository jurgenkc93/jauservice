<?php
// Disposable migration lifecycle checks. Never reads or migrates the user's database.
$root=dirname(__DIR__);
$mysql=in_array('--mysql',$argv,true);
$database=$mysql?(getenv('TEST_DB_DATABASE')?:''):':memory:';
if($mysql&&!preg_match('/\A[a-zA-Z0-9_]+_(test|testing)\z/',$database)){
    fwrite(STDERR,"Use a dedicated empty TEST_DB_DATABASE ending in _test or _testing.\n");exit(1);
}
$settings=['APP_ENV'=>'testing','APP_CONFIG_CACHE'=>$root.'/tmp/migration-review-unused-config.php',
    'APP_KEY'=>'base64:'.base64_encode(random_bytes(32)),'DB_URL'=>'','DB_CONNECTION'=>$mysql?'mysql':'sqlite',
    'DB_DATABASE'=>$database,'DB_HOST'=>getenv('TEST_DB_HOST')?:'127.0.0.1','DB_PORT'=>getenv('TEST_DB_PORT')?:'3306',
    'DB_USERNAME'=>getenv('TEST_DB_USERNAME')?:'jauservice_test','DB_PASSWORD'=>getenv('TEST_DB_PASSWORD')?:'',
    'CACHE_STORE'=>'array','SESSION_DRIVER'=>'array','MAIL_MAILER'=>'array','QUEUE_CONNECTION'=>'sync',
    'BCRYPT_ROUNDS'=>'4','AUDIT_LOG_CHANNELS'=>'null','CATALOG_STORAGE_PATH'=>$root.'/tmp/migrations-catalog-'.bin2hex(random_bytes(6))];
foreach($settings as $key=>$value){putenv($key.'='.$value);$_ENV[$key]=$_SERVER[$key]=$value;}
require $root.'/vendor/autoload.php';
$app=require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
function check($condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
function runMigration(string $command,array $options=[]):void{
    $code=Artisan::call($command,$options+['--force'=>true]);
    check($code===0,Artisan::output());
}
function contents(string $table):string{
    $rows=DB::table($table)->orderBy('id')->get();
    // Compare all existing fields, allowing only the new, initially null columns.
    if($table==='workspace_tasks')foreach($rows as $row){
        foreach(['extra_tags','description_html'] as $column)if(!isset($row->$column))unset($row->$column);
    }
    return json_encode($rows,JSON_THROW_ON_ERROR);
}
try{
    check(DB::connection()->getDatabaseName()===$database,'Unexpected test connection.');
    check(count(Schema::getTables($mysql?$database:null))===0,'The migration lifecycle runner requires an empty disposable database.');
    if($mysql)check(stripos(DB::selectOne('SELECT VERSION() AS version')->version,'mariadb')===false,'Use MySQL, not MariaDB.');
    $paths=[];
    foreach(glob($root.'/database/migrations/*.php') as $file)if(basename($file)<'2026_12_20')$paths[]=$file;
    runMigration('migrate',['--path'=>$paths,'--realpath'=>true]);
    $owner=app(App\Services\CreateAccount::class)->create('Owner','owner@example.com','MiClaveSegura2026');
    $reader=app(App\Services\CreateAccount::class)->create('Reader','reader@example.com','MiClaveSegura2026');
    $businesses=app(App\Services\BusinessWorkspace::class);
    $state=['businesses'=>[['id'=>1,'name'=>'Negocio uno','type'=>'Negocio','description'=>'Migración','icon'=>'N'],['id'=>2,'name'=>'Trabajo dos','type'=>'Trabajo independiente','description'=>'Migración','icon'=>'T']],
        'products'=>[],'movements'=>[],'sales'=>[],'closings'=>[]];
    $businesses->save($owner->id,$state,0,(string)Illuminate\Support\Str::uuid());
    DB::table('workspace_collaborators')->insert(['owner_id'=>$owner->id,'user_id'=>$reader->id,'created_at'=>now(),'updated_at'=>now()]);
    $task=['owner_id'=>$owner->id,'author_id'=>$reader->id,'business_id'=>1,'title'=>'Conservar tarea','description'=>'Texto original','status'=>'En curso','priority'=>'Alta','tag'=>'Migración','starts_on'=>'2026-12-15','ends_on'=>'2026-12-20','progress'=>35,'revision'=>4,'created_at'=>now(),'updated_at'=>now()];
    $parent=DB::table('workspace_tasks')->insertGetId($task+['client_id'=>(string)Illuminate\Support\Str::uuid()]);
    $child=DB::table('workspace_tasks')->insertGetId($task+['parent_id'=>$parent,'client_id'=>(string)Illuminate\Support\Str::uuid()]);
    DB::table('workspace_task_comments')->insert(['task_id'=>$child,'author_id'=>$reader->id,'client_id'=>(string)Illuminate\Support\Str::uuid(),'body'=>'Comentario original','created_at'=>now(),'updated_at'=>now()]);
    $preserved=[];
    foreach(['users','family_trees','business_projects','workspace_tasks','workspace_task_comments','workspace_collaborators'] as $table)$preserved[$table]=contents($table);
    runMigration('migrate');
    foreach($preserved as $table=>$data)check(contents($table)===$data,'Upgrade modified existing '.$table);
    check(Schema::hasColumn('workspace_tasks','extra_tags')&&Schema::hasTable('workspace_task_workflows'),'Missing task customization schema.');
    $board=app(App\Http\Controllers\WorkspaceTaskController::class)->snapshot($owner->id,$owner->id);
    check($board['tasks'][1]['tags']===['Migración']&&$board['statuses'][1]['name']==='En curso','Existing task labels were not preserved.');
    check($board['tasks'][1]['parents']===[$board['tasks'][0]['id']],'Existing parent was not preserved.');
    check($board['tasks'][1]['description']==='Texto original'&&$board['tasks'][1]['descriptionHtml']===null,'Existing description was not preserved.');
    check(DB::table('business_collaborators')->count()===2,'Legacy grants were not migrated to both existing projects.');
    runMigration('migrate');
    check(DB::table('business_collaborators')->count()===2,'Repeated migrate duplicated grants.');
    $next=$businesses->snapshot($owner->id);$next['businesses'][]=['id'=>3,'name'=>'Proyecto nuevo','type'=>'Negocio','description'=>'Privado','icon'=>'P'];
    $businesses->save($owner->id,$next,1,(string)Illuminate\Support\Str::uuid());
    check(!App\Support\WorkspaceAccess::canReadBusiness($reader->id,$owner->id,3),'A future project inherited a grant.');
    $project=DB::table('business_projects')->where('user_id',$owner->id)->where('client_id',1)->value('id');
    DB::table('business_collaborators')->where('project_id',$project)->delete();runMigration('migrate');
    check(!App\Support\WorkspaceAccess::canReadBusiness($reader->id,$owner->id,1),'Repeated deploy restored a revoked grant.');
    runMigration('db:seed',['--class'=>'ServiceCatalogSeeder']);
    check(DB::table('catalog_packages')->count()===14,'Missing initial packages.');
    check((int)DB::table('catalog_state')->value('seed_version')===1,'Catalog update was not recorded.');
    check(Schema::hasTable('interactive_quotes') && DB::table('quote_settings')->value('months') == 1,'Missing quote tables.');
    foreach (['brands','brand_members','brand_audiences','brand_assets'] as $table) {
        check(Schema::hasTable($table) && !DB::table($table)->exists(), 'Missing or prepopulated marketing table.');
    }
    check(Schema::hasTable('brand_preferences') && Schema::hasTable('brand_ai_policies') && Schema::hasTable('brand_changes'),'Missing marketing controls.');
    function rollbackMemoryAndQuoteLink(): void {
        check(Schema::hasTable('creative_brand_settings'),'Missing generation settings.');
        runMigration('migrate:rollback',['--step'=>1]);
        check(!Schema::hasTable('creative_brand_settings'),'Generation settings rollback failed.');
        check(Schema::hasTable('creative_posts') && Schema::hasTable('catalog_promotions'),'Missing studio schema.');
        runMigration('migrate:rollback',['--step'=>1]);
        check(!Schema::hasTable('creative_posts') && !Schema::hasTable('brand_catalogs'),'Studio rollback failed.');
        check(Schema::hasTable('creative_batches') && Schema::hasColumn('creative_jobs','scope_hash'),'Missing batch schema.');
        runMigration('migrate:rollback',['--step'=>1]);
        check(!Schema::hasTable('creative_batches') && !Schema::hasColumn('creative_jobs','scope_hash') && Schema::hasTable('marketing_campaigns'),'Batch rollback failed.');
        runMigration('migrate:rollback',['--step'=>1]);
        check(!Schema::hasTable('marketing_campaigns') && !Schema::hasColumn('creative_campaigns','marketing_campaign_id'),'Grid grouping rollback failed.');
        foreach (['creative_campaigns','creative_jobs'] as $table) check(Schema::hasTable($table) && !DB::table($table)->exists(),'Missing or populated creative table.');
        runMigration('migrate:rollback',['--step'=>1]);
        check(!Schema::hasTable('creative_campaigns') && !Schema::hasTable('creative_jobs'),'Creative rollback failed.');
        $integrationTables=['integration_identities','integration_grants','integration_events'];
        foreach ($integrationTables as $table) check(Schema::hasTable($table) && !DB::table($table)->exists(),'Missing or populated integration table.');
        runMigration('migrate:rollback',['--step'=>1]);
        foreach ($integrationTables as $table) check(!Schema::hasTable($table),'Integration rollback failed.');
        $tables=['brand_memory_scopes','brand_memory_sources','brand_memory_runs'];
        foreach ($tables as $table) check(Schema::hasTable($table) && !DB::table($table)->exists(),'Missing or populated memory table.');
        runMigration('migrate:rollback',['--step'=>1]);
        foreach ($tables as $table) check(!Schema::hasTable($table),'Memory rollback failed.');
        check(Schema::hasColumn('client_jobs','interactive_quote_id') && Schema::hasTable('brand_versions'),'Memory rollback affected prior phases.');
        runMigration('migrate:rollback',['--step'=>1]);
        check(!Schema::hasColumn('client_jobs','interactive_quote_id'),'Quote link rollback failed.');
    }
    rollbackMemoryAndQuoteLink();
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasColumn('brands','uuid') && !Schema::hasTable('brand_versions'),'Marketing 1.1 rollback failed.');
    $brand=DB::table('brands')->insertGetId(['project_id'=>$project,'name'=>'Prueba de actualización','profile'=>'{}','guidelines'=>'{}','revision'=>9]);
    DB::table('brand_members')->insert(['brand_id'=>$brand,'user_id'=>$reader->id,'permissions'=>'["update"]']);
    DB::table('brand_audiences')->insert(['brand_id'=>$brand,'name'=>'Previo','profile'=>'{}']);
    DB::table('brand_assets')->insert(['brand_id'=>$brand,'type'=>'logo','disk'=>'brands','path'=>'original.png','format'=>'png','mime'=>'image/png','size'=>35]);
    runMigration('migrate');
    foreach (['brands','brand_assets','brand_audiences'] as $table) {
        check(Illuminate\Support\Str::isUuid(DB::table($table)->value('uuid')??''),'Missing UUID after upgrade in '.$table);
    }
    check(DB::table('brand_versions')->count()===1 && DB::table('brands')->value('revision')==9,'Baseline changed revision.');
    check(json_decode(DB::table('brand_members')->value('permissions'),true)===['update'],'Migration changed membership.');
    // Simular una instalación 2.3 con una aprobación y un trabajo manual en tránsito.
    runMigration('migrate:rollback',['--step'=>4]);
    $service=(string)Illuminate\Support\Str::uuid();
    $grid=DB::table('creative_campaigns')->insertGetId([
        'uuid'=>(string)Illuminate\Support\Str::uuid(),'owner_id'=>$owner->id,'brand_id'=>$brand,'revision'=>7,
        'brief'=>json_encode(['name'=>'Campaña anterior','count'=>1]),'service'=>$service,'token_hash'=>hash('sha256',random_bytes(32)),
        'cards'=>json_encode(['P01A'=>['version'=>4,'approval'=>['version'=>4]],'P01B'=>['version'=>3,'state'=>'queued']]),
    ]);
    DB::table('creative_jobs')->insert(['uuid'=>(string)Illuminate\Support\Str::uuid(),'campaign_id'=>$grid,'service'=>$service,
        'batch'=>(string)Illuminate\Support\Str::uuid(),'slot'=>'P01B','version'=>3,'brand_revision'=>9,
        'provider'=>'gemini','model'=>'fixture','kind'=>'image','state'=>'reserved','lease_hash'=>hash('sha256',random_bytes(32)),
        'expires_at'=>now()->addMinutes(5),'reserved_usd_cents'=>8,'created_at'=>now()]);
    $oldGrid=DB::table('creative_campaigns')->first();
    $oldJob=DB::table('creative_jobs')->first();
    runMigration('migrate');
    check(DB::table('creative_posts')->where('grid_id',$grid)->value('piece')==='P01','Lost editorial order.');
    $newGrid=DB::table('creative_campaigns')->first();
    $newJob=DB::table('creative_jobs')->first();
    foreach ($oldGrid as $field=>$value) check($newGrid->$field===$value,'Legacy grid changed: '.$field);
    foreach ($oldJob as $field=>$value) check($newJob->$field===$value,'Legacy job changed: '.$field);
    check($newGrid->marketing_campaign_id && !$newJob->scope_hash && !DB::table('creative_batches')->exists(),'Incorrect legacy scope.');
    DB::table('creative_campaigns')->where('id',$grid)->delete();
    DB::table('marketing_campaigns')->where('id',$newGrid->marketing_campaign_id)->delete();
    rollbackMemoryAndQuoteLink();
    runMigration('migrate:rollback',['--step'=>1]);
    check(DB::table('brand_assets')->value('path')==='original.png' && DB::table('brand_audiences')->count()===1,'Lost original data.');
    runMigration('migrate:rollback',['--step'=>1]);
    foreach (['brands','brand_members','brand_audiences','brand_assets'] as $table) {
        check(!Schema::hasTable($table), 'Marketing rollback failed.');
    }
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasTable('interactive_quotes') && !Schema::hasTable('quote_settings'),'Quote rollback failed.');
    check(Schema::hasTable('example_sites') && !DB::table('example_sites')->exists(),'Demo migration must not load samples.');
    check(Schema::hasColumn('example_sites','options'),'Missing example options.');
    runMigration('migrate:rollback',['--step'=>1]);
    check(Schema::hasTable('example_sites') && !Schema::hasColumn('example_sites','options'),'Example options rollback failed.');
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasTable('example_sites') && Schema::hasColumn('catalog_packages','is_visible'),'Demo rollback failed.');
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasColumn('catalog_packages','is_visible'),'Visibility rollback failed.');
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasColumn('catalog_state','seed_version')&&!Schema::hasColumn('catalog_packages','position'),'Catalog version rollback failed.');
    check(DB::table('catalog_packages')->count()===14,'Catalog version rollback removed packages.');
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasColumn('business_movements','ticket_business_name'),'Ticket rollback failed.');
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasTable('quote_clients')&&!Schema::hasTable('client_jobs'),'Client jobs rollback failed.');
    check(DB::table('catalog_packages')->count()===14,'Client jobs rollback affected the catalog.');
    runMigration('migrate:rollback',['--step'=>1]);
    foreach(['catalog_state','service_catalogs','catalog_packages','catalog_services'] as $table){
        check(!Schema::hasTable($table),'Catalog rollback left '.$table);
    }
    check(Schema::hasColumn('workspace_tasks','description_html'),'Catalog rollback affected tasks.');
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasColumn('workspace_tasks','description_html'),'HTML description not rolled back.');
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasTable('workspace_task_extra_parents'),'Additional task parents not rolled back.');
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasColumn('workspace_tasks','extra_tags')&&!Schema::hasTable('workspace_task_workflows'),'Task customization not rolled back.');
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasTable('portfolios')&&Schema::hasTable('business_collaborators'),'Portfolio rollback affected existing tables.');
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasTable('business_collaborators'),'Project membership table not rolled back.');
    check(contents('workspace_tasks')===$preserved['workspace_tasks'],'Project rollback changed tasks.');
    check(contents('workspace_task_comments')===$preserved['workspace_task_comments'],'Project rollback changed comments.');
    runMigration('migrate:rollback',['--step'=>1]);
    check(!Schema::hasTable('workspace_tasks')&&!Schema::hasTable('workspace_task_comments'),'Task tables not rolled back.');
    check(DB::table('users')->count()===2&&DB::table('business_projects')->count()===3,'Task rollback removed users or projects.');
    runMigration('migrate');
    check(Schema::hasTable('workspace_tasks')&&Schema::hasTable('business_collaborators'),'Reapplication failed.');
    check(Schema::hasTable('brand_memory_runs') && Schema::hasTable('brand_memory_sources') && Schema::hasTable('brand_memory_scopes'),'Memory reapplication failed.');
    check(Schema::hasTable('integration_identities') && Schema::hasTable('integration_grants') && Schema::hasTable('integration_events'),'Integration reapplication failed.');
    check(Schema::hasTable('creative_campaigns') && Schema::hasTable('creative_jobs'),'Creative reapplication failed.');
    runMigration('db:seed',['--class'=>'ServiceCatalogSeeder']);
    check(DB::table('catalog_packages')->count()===14,'Catalog reapplication failed.');
    check(DB::table('portfolios')->whereNull('published')->whereNull('password_hash')->count()===1,'Portfolio must start private.');
    if(!$mysql)check(DB::selectOne('PRAGMA integrity_check')->integrity_check==='ok','SQLite integrity check failed.');
    echo ($mysql?'MySQL':'SQLite').": fresh schema, data-preserving upgrade, repeatability, scoped grants, rollback with subtasks and reapplication passed.\n";
}catch(Throwable $error){fwrite(STDERR,$error->getMessage()."\n");exit(1);}
