<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\MovieFavorite;
use App\Models\WatchHistory;
use App\Support\MediaUrl;
use Illuminate\Http\Request;

class WatchController extends Controller
{
    public function show(Request $request, string $slug)
    {
        $movie = Movie::with('category')
            ->where('status', 'published')
            ->where('slug', $slug)
            ->first();

        if (!$movie) {
            abort(404, 'ไม่พบหนังที่ต้องการเล่น');
        }

        $movie->increment('views');
        $movie->refresh();

        $episodes = collect($movie->episodes ?? [])
            ->filter(fn ($episode) => is_array($episode) && filled($episode['video_url'] ?? null))
            ->values();
        $member = $request->user('member');
        $history = WatchHistory::where('member_id', $member->id)->where('movie_id', $movie->id)->first();
        $selectedId = (string) $request->query('episode', $history?->episode_id ?? '');
        $selectedEpisode = $selectedId !== ''
            ? $episodes->first(fn (array $episode) => (string) ($episode['id'] ?? '') === $selectedId)
            : null;
        $playUrl = $selectedEpisode['video_url'] ?? $movie->playback_url;
        $playUrl = MediaUrl::resolve(is_string($playUrl) ? $playUrl : null);

        return view('watch', [
            'movie' => $movie,
            'episodes' => $episodes,
            'selectedEpisode' => $selectedEpisode,
            'playUrl' => $playUrl,
            'posterUrl' => MediaUrl::resolve($movie->poster_path),
            'isFavorite' => MovieFavorite::where('member_id', $member->id)->where('movie_id', $movie->id)->exists(),
            'history' => $history,
        ]);
    }
}
