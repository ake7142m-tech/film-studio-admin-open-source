<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Throwable;

class DatabaseRestore extends Command
{
    protected $signature = 'db:restore {filename : Backup filename stored in the private backups directory} {--force : Skip the interactive confirmation}';
    protected $description = 'Restore the database from a private backup, creating a safety backup first';

    public function handle(DatabaseBackupService $backups): int
    {
        if (!$this->option('force') && !$this->confirm('This replaces every table in the current database. Continue?')) {
            return self::FAILURE;
        }

        try {
            $safetyBackup = $backups->restore((string) $this->argument('filename'));
        } catch (Throwable $exception) {
            $this->error('Database restore failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Database restored. Pre-restore backup on disk '.config('database_backups.disk', 'local').': backups/'.$safetyBackup);

        return self::SUCCESS;
    }
}
