<?php

namespace App\Console\Commands;

use App\Services\SeriesJeenSyncService;
use Illuminate\Console\Command;

class SeriesJeenSync extends Command
{
    protected $signature = 'seriesjeen:sync {--movie= : Refresh one local movie ID}';
    protected $description = 'Refresh SeriesJeen posters and episode links without changing publication status';

    public function handle(SeriesJeenSyncService $sync): int
    {
        $movieId = $this->option('movie');
        $run = $sync->runWithLock($movieId !== null ? (int) $movieId : null, 'artisan');
        if ($run === null) {
            $this->warn('A SeriesJeen sync is already running.');
            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Sync %s: %d succeeded, %d failed, %d total.',
            $run->status,
            $run->items_succeeded,
            $run->items_failed,
            $run->items_total,
        ));

        return $run->status === 'failed' ? self::FAILURE : self::SUCCESS;
    }
}
