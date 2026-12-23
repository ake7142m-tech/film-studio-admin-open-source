<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\MovieFavorite;
use App\Models\PlaybackIssue;
use App\Models\WatchHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ViewerLibraryController extends Controller
{
    public function favorites(Request $request)
    {
        return view('members.library', [
            'title' => 'รายการโปรด',
            'movies' => $request->user('member')->favorites()
                ->whereHas('movie', fn ($query) => $query->where('status', 'published'))
                ->with('movie.category')->latest()->paginate(24)
                ->through(fn (MovieFavorite $favorite) => $favorite->movie),
        ]);
    }

    public function continueWatching(Request $request)
    {
        return view('members.library', [
            'title' => 'ดูต่อจากเดิม',
            'movies' => $request->user('member')->watchHistory()
                ->whereHas('movie', fn ($query) => $query->where('status', 'published'))
                ->with('movie.category')->orderByDesc('watched_at')->paginate(24)
                ->through(fn (WatchHistory $history) => $history->movie),
        ]);
    }

    public function toggleFavorite(Request $request, int $id): JsonResponse
    {
        $movie = Movie::where('status', 'published')->findOrFail($id);
        $favorite = MovieFavorite::where('member_id', $request->user('member')->id)
            ->where('movie_id', $movie->id)->first();

        if ($favorite) {
            $favorite->delete();

            return response()->json(['saved' => false]);
        }

        MovieFavorite::create(['member_id' => $request->user('member')->id, 'movie_id' => $movie->id]);

        return response()->json(['saved' => true]);
    }

    public function saveProgress(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'episode_id' => ['nullable', 'string', 'max:100'],
            'progress_seconds' => ['required', 'integer', 'min:0', 'max:86400'],
            'duration_seconds' => ['required', 'integer', 'min:0', 'max:86400'],
        ]);
        $movie = Movie::where('status', 'published')->findOrFail($id);
        if (!empty($data['episode_id']) && !collect($movie->episodes ?? [])
            ->contains(fn (array $episode) => (string) ($episode['id'] ?? '') === $data['episode_id'])) {
            return response()->json(['message' => 'Episode not found'], 422);
        }

        WatchHistory::updateOrCreate(
            ['member_id' => $request->user('member')->id, 'movie_id' => $movie->id],
            [
                'episode_id' => $data['episode_id'] ?? null,
                'progress_seconds' => $data['progress_seconds'],
                'duration_seconds' => $data['duration_seconds'],
                'watched_at' => now(),
            ],
        );

        return response()->json(['saved' => true]);
    }

    public function reportPlaybackIssue(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'episode_id' => ['nullable', 'string', 'max:100'],
            'error_code' => ['required', 'string', 'in:network,decode,source,hls_network,hls_media,hls_other'],
        ]);
        $movie = Movie::where('status', 'published')->findOrFail($id);
        if (!empty($data['episode_id']) && !collect($movie->episodes ?? [])
            ->contains(fn (array $episode) => (string) ($episode['id'] ?? '') === $data['episode_id'])) {
            return response()->json(['message' => 'Episode not found'], 422);
        }

        PlaybackIssue::create([
            'movie_id' => $movie->id,
            'member_id' => $request->user('member')->id,
            'episode_id' => $data['episode_id'] ?? null,
            'error_code' => $data['error_code'],
        ]);

        return response()->json(['reported' => true], 201);
    }
}
