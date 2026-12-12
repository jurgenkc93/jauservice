<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DatabaseCheck extends Command
{
    protected $signature = 'app:database-check {--backup : Back up the active SQLite file and verify the copy}';
    protected $description = 'Check the active connection without exposing credentials; optionally back up SQLite';

    public function handle(): int
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $driver = $connection->getDriverName();
        $this->info('Connection: '.$driver);
        if ($driver !== 'sqlite') {
            $this->line('Database: '.$connection->getDatabaseName());
            $this->line('Server: '.$pdo->getAttribute(\PDO::ATTR_SERVER_VERSION));
            $connection->select('SELECT 1');
            if ($this->option('backup')) { $this->error('--backup only supports SQLite.'); return self::FAILURE; }
            return self::SUCCESS;
        }
        $path = collect($connection->select('PRAGMA database_list'))->firstWhere('name', 'main')->file;
        $this->line('SQLite: '.$path);
        if ($connection->selectOne('PRAGMA quick_check')->quick_check !== 'ok') {
            $this->error('SQLite integrity check failed.'); return self::FAILURE;
        }
        $this->info('SQLite quick_check: ok');
        if ($this->option('backup')) {
            if (!$path) { $this->error('Cannot back up an in-memory database.'); return self::FAILURE; }
            $directory = storage_path('app/private/backups');
            if (!is_dir($directory)) mkdir($directory, 0700, true);
            $backup = $directory.'/sqlite-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sqlite';
            // SQLite takes a consistent snapshot, including committed WAL pages.
            $pdo->exec('VACUUM INTO '.$pdo->quote($backup));
            $copy = new \PDO('sqlite:'.$backup);
            if ($copy->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
                $this->error('Backup integrity check failed: '.$backup); return self::FAILURE;
            }
            $this->info('Verified backup: '.$backup);
            $this->line('SHA256: '.hash_file('sha256', $backup));
        }
        return self::SUCCESS;
    }
}
