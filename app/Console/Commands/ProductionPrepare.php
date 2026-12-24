<?php

namespace App\Console\Commands;

use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Env;

class ProductionPrepare extends Command
{
    protected $signature = 'app:production-prepare {--lock-timeout=120 : Seconds to wait for another deployment}';
    protected $description = 'Validate production, migrate pending MySQL schema, seed the catalogue and cache runtime configuration';

    public function handle(): int
    {
        // Check this BEFORE resolving a connection: this command must never open the local SQLite file.
        if (Env::get('APP_ENV') !== 'production' || config('app.env') !== 'production' || !$this->laravel->environment('production')) {
            $this->error('La preparación automática solo se permite en APP_ENV=production. No se cambió la base local.');
            return self::FAILURE;
        }
        if (config('app.debug') || Env::get('DB_CONNECTION') !== 'mysql' || config('database.default') !== 'mysql') {
            $this->error('Producción requiere APP_DEBUG=false y DB_CONNECTION=mysql.');
            return self::FAILURE;
        }
        $url = config('app.url');
        if (!is_string($url) || !filter_var($url,FILTER_VALIDATE_URL) || parse_url($url,PHP_URL_SCHEME) !== 'https'
            || !parse_url($url,PHP_URL_HOST) || parse_url($url,PHP_URL_USER) || parse_url($url,PHP_URL_PASS)) {
            $this->error('APP_URL debe ser la URL pública HTTPS de producción.');
            return self::FAILURE;
        }
        $assetUrl = config('app.asset_url');
        if ($assetUrl && (!is_string($assetUrl) || !filter_var($assetUrl,FILTER_VALIDATE_URL) || parse_url($assetUrl,PHP_URL_SCHEME) !== 'https')) {
            $this->error('ASSET_URL debe usar HTTPS o quedar sin definir.');
            return self::FAILURE;
        }
        if ($this->call('app:key-check') !== self::SUCCESS) return self::FAILURE;
        foreach ([storage_path('app/private'),storage_path('framework/cache/data'),storage_path('framework/sessions'),
            storage_path('framework/views'),storage_path('logs'),$this->laravel->bootstrapPath('cache')] as $directory) {
            if (!is_dir($directory) || !is_writable($directory)) {
                $this->error('Falta un directorio de almacenamiento/caché o el usuario de PHP no puede escribirlo.');
                return self::FAILURE;
            }
        }
        $timeout = filter_var($this->option('lock-timeout'),FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>600]]);
        if ($timeout === false) { $this->error('lock-timeout debe estar entre 0 y 600 segundos.'); return self::FAILURE; }
        $pdo = null; $locked = false; $step = 'connection';
        try {
            $connection = DB::connection();
            // DB_URL may override DB_CONNECTION: reject it before opening any non-MySQL connection.
            if ($connection->getDriverName() !== 'mysql') {
                $this->error('La conexión efectiva no es MySQL. Revisa DB_URL y DB_CONNECTION.');
                return self::FAILURE;
            }
            foreach (['host','database','username','password'] as $field) {
                $value = $connection->getConfig($field);
                if (!is_string($value) || trim($value) === '' || str_contains($value,'replace-with-')) {
                    $this->error('Completa las variables MySQL de ejecución en Coolify; no se mostrarán sus valores.');
                    return self::FAILURE;
                }
            }
            $pdo = $connection->getPdo();
            $pdo->query('SELECT 1')->fetchColumn();
            $lockName = 'jauservice:deploy:'.substr(hash('sha256',$connection->getDatabaseName()),0,32);
            $step = 'lock';
            $statement = $pdo->prepare('SELECT GET_LOCK(?, ?)');
            $statement->execute([$lockName,$timeout]);
            $locked = (int)$statement->fetchColumn() === 1;
            if (!$locked) {
                $this->error('Otro despliegue mantiene el bloqueo de preparación. No se ejecutaron migraciones.');
                Audit::write('deployment.blocked',[],'warning');
                return self::FAILURE;
            }
            Audit::write('deployment.prepare.started');
            // The database lock also works on the first deploy, before cache tables exist.
            foreach ([
                ['migrate',['--force'=>true]],
                ['db:seed',['--class'=>\Database\Seeders\KinshipTypeSeeder::class,'--force'=>true]],
                ['db:seed',['--class'=>\Database\Seeders\ServiceCatalogSeeder::class,'--force'=>true]],
                ['config:cache',[]],
                ['app:key-check',[]],
                ['route:cache',[]],
                ['view:cache',[]],
            ] as [$step,$arguments]) {
                $this->line('Preparando: '.$step);
                if ($this->call($step,$arguments) !== self::SUCCESS) {
                    Audit::write('deployment.prepare.failed',['command'=>$step],'error');
                    $this->error('La preparación falló. El servidor no debe arrancar.');
                    return self::FAILURE;
                }
            }
            Audit::write('deployment.prepare.completed');
            $this->info('Producción preparada: esquema y catálogo actualizados; clave y datos existentes conservados.');
            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $driverCode = $exception instanceof \PDOException ? ($exception->errorInfo[1] ?? null) : null;
            Audit::write('deployment.prepare.failed',['command'=>$step,'exception_type'=>$exception::class,'error_code'=>$driverCode],'error');
            if ((int)$driverCode === 1419) {
                $this->error('MySQL 1419: la creación de triggers requiere log_bin_trust_function_creators=ON cuando el binlog está activo. Configúralo como administrador de MySQL; no concedas SUPER a la aplicación.');
            }
            // Connection exceptions can contain usernames/hosts: do not print their raw message or trace.
            $this->error('Falló la preparación de producción en '.$step.'. Revisa la conexión, los permisos y los logs del contenedor.');
            return self::FAILURE;
        } finally {
            if ($locked && $pdo) {
                try { $statement=$pdo->prepare('SELECT RELEASE_LOCK(?)'); $statement->execute([$lockName]); }
                catch (\Throwable) { Audit::write('deployment.lock.release_failed',[],'warning'); }
            }
        }
    }
}
