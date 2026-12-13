<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Env;

class ApplicationKeyCheck extends Command
{
    protected $signature = 'app:key-check';
    protected $description = 'Validate the configured environment key without printing or changing it';

    public function handle(): int
    {
        $configured = config('app.key');
        $environment = Env::get('APP_KEY');
        if (!is_string($configured) || $configured === '') {
            $this->error('APP_KEY no está configurada. Conserva y proporciona la variable existente de Coolify.');
            return self::FAILURE;
        }
        if ($this->laravel->environment('production') && (!is_string($environment) || $environment === '')) {
            $this->error('APP_KEY debe estar disponible como variable de ejecución del contenedor en producción.');
            return self::FAILURE;
        }
        if (is_string($environment) && $environment !== '' && !hash_equals($environment, $configured)) {
            $this->error('La caché de configuración no coincide con APP_KEY del entorno. Ejecuta config:clear y reconstruye config:cache con las variables de ejecución.');
            return self::FAILURE;
        }
        $key = str_starts_with($configured, 'base64:') ? base64_decode(substr($configured, 7), true) : $configured;
        if (!is_string($key) || !Encrypter::supported($key, config('app.cipher'))) {
            $this->error('APP_KEY no es válida para el cifrado configurado. Revisa el valor existente en Coolify sin regenerarlo.');
            return self::FAILURE;
        }
        $this->info('APP_KEY válida. Se utiliza la clave configurada; no se generó ni modificó ninguna clave.');
        return self::SUCCESS;
    }
}
