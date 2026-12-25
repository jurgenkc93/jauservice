<?php

namespace App\Console\Commands;

use App\Services\Memory\BrandMemory;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

final class BrandMemoryCommand extends Command
{
    protected $signature = 'memory:run {operation=sync : sync, reconcile o rebuild}
        {--brand= : UUID de marca} {--actor= : ID del titular o colaborador}
        {--batch=50 : Ámbitos por lote} {--dry-run : Previsualizar sin escribir}';

    protected $description = 'Actualiza el índice local simulado de los ámbitos confirmados en Memoria';

    public function handle(BrandMemory $memory): int
    {
        $operation = $this->argument('operation');
        $uuid = $this->option('brand');
        $actor = $this->option('actor');
        $batch = filter_var($this->option('batch'), FILTER_VALIDATE_INT);
        if (! in_array($operation, ['sync', 'reconcile', 'rebuild'], true)
            || ($uuid !== null && ! Str::isUuid($uuid))
            || ($actor !== null && (! ctype_digit($actor) || (int) $actor < 1))
            || $batch < 1 || $batch > 500 || ($operation === 'rebuild' && (! $uuid || ! $actor))) {
            $this->error('Verifica operación, UUID, actor y lote de 1 a 500. Reconstruir requiere marca y actor.');

            return self::INVALID;
        }
        $dry = (bool) $this->option('dry-run');
        $scopes = BrandMemory::scopes()->where('status', '!=', 'inactive')
            ->when($uuid, fn ($q) => $q->where('brand_uuid', $uuid))
            ->when($actor, fn ($q) => $q->where('actor_id', $actor));
        if ($operation === 'sync') {
            $scopes->where(function ($q) {
                $q->whereNotNull('failed_at')->orWhereExists(fn ($changes) => $changes->selectRaw('1')
                    ->from('brand_changes as c')->join('brands as b', 'b.id', '=', 'c.brand_id')
                    ->whereColumn('b.uuid', 'brand_memory_scopes.brand_uuid')
                    ->whereColumn('c.revision', '>', 'brand_memory_scopes.revision'));
            });
        }
        $failed = false;
        $total = 0;
        try {
            foreach ($scopes->lazyById($batch) as $scope) {
                $result = $memory->run($scope->brand_uuid, $scope->actor_id, $operation, dry: $dry);
                $failed = $failed || $result['status'] === 'failed';
                $total++;
                $this->line(sprintf('Ámbito %d · %s · altas %d · cambios %d · bajas %d', $scope->id,
                    $result['status'], $result['added'], $result['modified'], $result['removed']));
            }
        } catch (Throwable) {
            $this->error('No fue posible consultar los ámbitos. Verifica las migraciones y la conexión.');

            return self::FAILURE;
        }
        $this->info(($dry ? 'Vista previa' : 'Simulación local')." · Ámbitos revisados $total");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
