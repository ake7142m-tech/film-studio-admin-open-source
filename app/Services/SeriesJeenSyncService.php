<?php

namespace App\Services;

use App\Models\Movie;
use App\Models\SyncRun;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SeriesJeenSyncService
{
    public function __construct(private readonly SeriesJeenMediaRefreshService $refreshService)
    {
    }

    public function run(?int $movieId = null, string $triggeredBy = 'scheduler'): SyncRun
    {
        $run = SyncRun::create([
            'type' => 'seriesjeen_media_refresh',
            'status' => 'running',
            'triggered_by' => $triggeredBy,
            'started_at' => now(),
        ]);

        $query = Movie::query()
            ->whereNotNull('external_id')
            ->where('source_api', 'like', '%seriesjeen.online%');
        if ($movieId !== null) {
            $query->whereKey($movieId);
        }

        $total = (clone $query)->count();
        $success = 0;
        $failed = 0;
        $errors = [];

        $query->orderBy('id')->chunkById(25, function ($movies) use (&$success, &$failed, &$errors): void {
            foreach ($movies as $movie) {
                try {
                    $this->refreshService->refresh($movie);
                    $success++;
                } catch (Throwable $exception) {
                    $failed++;
                    if (count($errors) < 20) {
                        // Keep upstream URLs, headers and exception details out of admin-visible summaries.
                        $errors[] = 'movie '.$movie->id.': refresh_failed';
                    }
                }
            }
        });

        $run->update([
            'status' => $failed === 0 ? 'completed' : ($success > 0 ? 'partial' : 'failed'),
            'items_total' => $total,
            'items_succeeded' => $success,
            'items_failed' => $failed,
            'error_summary' => $errors === [] ? null : implode("\n", $errors),
            'meta' => ['movie_id' => $movieId],
            'finished_at' => now(),
        ]);

        $run = $run->fresh();
        if ($run->items_failed > 0) {
            $token = (string) config('services.slack.notifications.bot_user_oauth_token');
            $channel = (string) config('services.slack.notifications.channel');
            if ($token !== '' && $channel !== '') {
                try {
                    $response = Http::withToken($token)->asForm()->post('https://slack.com/api/chat.postMessage', [
                        'channel' => $channel,
                        'text' => sprintf(
                            'SeriesJeen sync %s: %d/%d items failed (run #%d).',
                            $run->status,
                            $run->items_failed,
                            $run->items_total,
                            $run->id,
                        ),
                    ]);
                    if (!$response->successful() || !$response->json('ok')) {
                        Log::warning('SeriesJeen sync alert could not be delivered', ['run_id' => $run->id, 'status' => $response->status()]);
                    }
                } catch (Throwable $exception) {
                    Log::warning('SeriesJeen sync alert failed', ['run_id' => $run->id]);
                }
            }
        }

        return $run;
    }

    public function runWithLock(?int $movieId = null, string $triggeredBy = 'scheduler'): ?SyncRun
    {
        $lock = Cache::lock('seriesjeen-media-refresh', 3600);
        if (!$lock->get()) {
            return null;
        }

        try {
            return $this->run($movieId, $triggeredBy);
        } finally {
            $lock->release();
        }
    }
}
