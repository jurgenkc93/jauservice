<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ApplicationKeyCheckTest extends TestCase
{
    public function test_runtime_environment_key_is_preserved_and_validated_without_disclosing_it(): void
    {
        $originalServer=$_SERVER['APP_KEY'] ?? null;
        $originalEnv=$_ENV['APP_KEY'] ?? null;
        $originalMode=$this->app['env'];
        $key='base64:'.base64_encode(str_repeat('K',32));
        try {
            $this->app['env']='production';
            $_SERVER['APP_KEY']=$_ENV['APP_KEY']=$key;
            config(['app.key'=>$key]);
            $this->assertSame(0,Artisan::call('app:key-check'));
            $this->assertStringNotContainsString($key,Artisan::output());
            $this->assertSame($key,config('app.key'));

            config(['app.key'=>'base64:'.base64_encode(str_repeat('X',32))]);
            $this->assertSame(1,Artisan::call('app:key-check'));
            $this->assertStringContainsString('caché',Artisan::output());
            $this->assertStringNotContainsString($key,Artisan::output());

            $_SERVER['APP_KEY']=$_ENV['APP_KEY']='base64:invalid';
            config(['app.key'=>'base64:invalid']);
            $this->assertSame(1,Artisan::call('app:key-check'));
            $this->assertStringNotContainsString('base64:invalid',Artisan::output());

            $_SERVER['APP_KEY']=$_ENV['APP_KEY']='';config(['app.key'=>$key]);
            $this->assertSame(1,Artisan::call('app:key-check'));
            config(['app.key'=>'']);
            $this->assertSame(1,Artisan::call('app:key-check'));
        } finally {
            $this->app['env']=$originalMode;
            if ($originalServer === null) unset($_SERVER['APP_KEY']); else $_SERVER['APP_KEY']=$originalServer;
            if ($originalEnv === null) unset($_ENV['APP_KEY']); else $_ENV['APP_KEY']=$originalEnv;
        }
    }
}
