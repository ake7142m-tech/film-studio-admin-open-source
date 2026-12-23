<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Throwable;

class DatabaseBackup extends Command
{
    protected $signature = 'db:backup';
    protected $description = 'Create a compressed, private database backup';

    public function handle(DatabaseBackupService $backups): int
    {
        try {
            $filename = $backups->create();
        } catch (Throwable $exception) {
            $this->error('Database backup failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Database backup created on disk '.config('database_backups.disk', 'local').': backups/'.$filename);

        return self::SUCCESS;
    }
}
