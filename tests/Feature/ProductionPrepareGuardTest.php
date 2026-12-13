<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductionPrepareGuardTest extends TestCase
{
    private array $originalEnvironment=[];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['APP_ENV'=>'production','DB_CONNECTION'=>'mysql'] as $key=>$value) {
            $this->originalEnvironment[$key]=[$_SERVER[$key] ?? null,$_ENV[$key] ?? null];
            $_SERVER[$key]=$_ENV[$key]=$value;
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->originalEnvironment as $key=>[$server,$env]) {
            if ($server === null) unset($_SERVER[$key]); else $_SERVER[$key]=$server;
            if ($env === null) unset($_ENV[$key]); else $_ENV[$key]=$env;
        }
        parent::tearDown();
    }

    public function test_local_or_sqlite_preparation_is_refused_before_resolving_a_database(): void
    {
        DB::shouldReceive('connection')->never();
        $mode=$this->app['env'];
        try {
            config(['app.env'=>'local']);$this->app['env']='local';
            $this->assertSame(1,Artisan::call('app:production-prepare'));
            $this->assertStringContainsString('No se cambió la base local',Artisan::output());
            // Even an accidentally copied production config cache must not override local runtime intent.
            config(['app.env'=>'production','app.debug'=>false,'database.default'=>'mysql']);$this->app['env']='production';
            $_SERVER['APP_ENV']=$_ENV['APP_ENV']='local';
            $this->assertSame(1,Artisan::call('app:production-prepare'));
            $_SERVER['APP_ENV']=$_ENV['APP_ENV']='production';
            config(['app.env'=>'production','app.debug'=>false,'database.default'=>'sqlite']);$this->app['env']='production';
            $this->assertSame(1,Artisan::call('app:production-prepare'));
            $this->assertStringContainsString('DB_CONNECTION=mysql',Artisan::output());
        } finally { $this->app['env']=$mode; }
    }

    public function test_debug_http_and_missing_key_stop_before_database_access(): void
    {
        DB::shouldReceive('connection')->never();
        $mode=$this->app['env'];
        try {
            config(['app.env'=>'production','app.debug'=>true,'database.default'=>'mysql']);$this->app['env']='production';
            $this->assertSame(1,Artisan::call('app:production-prepare'));
            config(['app.debug'=>false,'app.url'=>'http://jauservice.com']);
            $this->assertSame(1,Artisan::call('app:production-prepare'));
            $this->assertStringContainsString('HTTPS',Artisan::output());
            config(['app.url'=>'https://jauservice.com','app.asset_url'=>null,'app.key'=>'']);
            $this->assertSame(1,Artisan::call('app:production-prepare'));
            $this->assertStringContainsString('APP_KEY',Artisan::output());
        } finally { $this->app['env']=$mode; }
    }
}
