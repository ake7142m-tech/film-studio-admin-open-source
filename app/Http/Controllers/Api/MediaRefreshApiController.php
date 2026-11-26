<?php

namespace App\Http\Controllers\Api;

use App\Models\Movie;
use App\Services\SeriesJeenSyncService;
use Illuminate\Http\JsonResponse;

class MediaRefreshApiController
{
    public function __invoke(int $id, SeriesJeenSyncService $sync): JsonResponse
    {
        $movie = Movie::findOrFail($id);
        $run = $sync->runWithLock($movie->id, 'admin_api');
        if ($run === null) {
            return response()->json(['ok' => false, 'message' => 'A media refresh is already running.'], 409);
        }

        return response()->json([
            'ok' => $run->items_failed === 0,
            'data' => [
                'sync_run_id' => $run->id,
                'movie_id' => $movie->id,
                'status' => $run->status,
                'items_succeeded' => $run->items_succeeded,
                'items_failed' => $run->items_failed,
                'error_summary' => $run->error_summary,
            ],
        ], $run->items_failed === 0 ? 200 : 502);
    }
}
