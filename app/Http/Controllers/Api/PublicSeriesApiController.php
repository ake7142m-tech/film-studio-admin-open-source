<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Movie;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PublicSeriesApiController extends Controller
{
    public function home(): JsonResponse
    {
        $featured = Movie::with('category')
            ->where('status', 'published')
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->limit(12)
            ->get()
            ->map(fn (Movie $movie) => $this->serializeMovie($movie))
            ->values();

        $latest = Movie::with('category')
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(24)
            ->get()
            ->map(fn (Movie $movie) => $this->serializeMovie($movie))
            ->values();

        return $this->json([
            'data' => [
                'featured' => $featured,
                'latest' => $latest,
                'categories' => $this->categoriesData(),
            ],
        ]);
    }

    public function platforms(): JsonResponse
    {
        $platforms = Movie::query()
            ->where('status', 'published')
            ->whereNotNull('source_api')
            ->select('source_api')
            ->distinct()
            ->orderBy('source_api')
            ->pluck('source_api')
            ->values()
            ->map(fn ($source, $index) => [
                'id' => $index + 1,
                'name' => $this->platformName((string) $source),
                'source' => $source,
            ]);

        return $this->json(['data' => $platforms]);
    }

    public function categories(): JsonResponse
    {
        return $this->json(['data' => $this->categoriesData()]);
    }

    public function series(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'string', 'max:140'],
            'platform' => ['nullable', 'string', 'max:255'],
            'featured' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        if ($validator->fails()) {
            return $this->json(['message' => 'Invalid request', 'errors' => $validator->errors()], 422, 'no-store');
        }

        $input = $validator->validated();
        $query = Movie::with('category')->where('status', 'published');
        $term = $input['q'] ?? $input['search'] ?? null;
        if ($term) {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(function ($builder) use ($like): void {
                $builder->where('title', 'like', $like)->orWhere('overview', 'like', $like);
            });
        }
        if (!empty($input['genre'])) {
            $query->whereHas('category', fn ($builder) => $builder
                ->where('slug', $input['genre'])
                ->where('is_active', true));
        }
        if (!empty($input['platform'])) {
            $query->where('source_api', $input['platform']);
        }
        if (array_key_exists('featured', $input)) {
            $query->where('is_featured', (bool) $input['featured']);
        }

        $movies = $query->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->paginate((int) ($input['per_page'] ?? 20));

        return $this->json([
            'data' => $movies->getCollection()->map(fn (Movie $movie) => $this->serializeMovie($movie))->values(),
            'meta' => [
                'current_page' => $movies->currentPage(),
                'per_page' => $movies->perPage(),
                'total' => $movies->total(),
                'last_page' => $movies->lastPage(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $movie = Movie::with('category')->where('status', 'published')->find($id);
        if (!$movie) {
            return $this->json(['message' => 'Series not found'], 404, 'no-store');
        }
        return $this->json(['data' => $this->serializeMovie($movie)]);
    }

    public function episodes(int $id): JsonResponse
    {
        $movie = Movie::where('status', 'published')->find($id);
        if (!$movie) {
            return $this->json(['message' => 'Series not found'], 404, 'no-store');
        }
        return $this->json([
            'data' => collect($movie->episodes ?? [])->map(fn (array $episode) => $this->serializeEpisode($episode))->values(),
            'meta' => ['series_id' => $movie->id, 'episode_count' => count($movie->episodes ?? [])],
        ]);
    }

    public function play(int $id): JsonResponse
    {
        $movie = Movie::where('status', 'published')->find($id);
        if (!$movie) {
            return $this->json(['message' => 'Series not found'], 404, 'no-store');
        }
        $episodeId = request()->input('episode_id') ?? request()->input('episode');
        $episode = collect($movie->episodes ?? [])->first(function (array $item) use ($episodeId): bool {
            return $episodeId === null || (string) ($item['id'] ?? '') === (string) $episodeId;
        });
        if (!$episode || empty($episode['video_url'])) {
            return $this->json(['message' => 'Episode not found or unavailable'], 404, 'no-store');
        }
        return $this->json(['data' => [
            'series_id' => $movie->id,
            'episode' => $this->serializeEpisode($episode),
            'video_url' => $episode['video_url'],
        ]], 200, 'no-store');
    }

    public function refreshPoster(int $id): JsonResponse
    {
        $movie = Movie::where('status', 'published')->find($id);
        if (!$movie) {
            return $this->json(['message' => 'Series not found'], 404, 'no-store');
        }
        return $this->json(['data' => [
            'series_id' => $movie->id,
            'poster_url' => MediaUrl::resolve($movie->poster_path),
            'backdrop_url' => MediaUrl::resolve($movie->backdrop_path),
        ]]);
    }

    private function categoriesData()
    {
        return Category::where('is_active', true)->orderBy('name')->get()
            ->map(fn (Category $genre) => [
                'id' => $genre->id,
                'name' => $genre->name,
                'slug' => $genre->slug,
                'description' => $genre->description,
                'image_url' => MediaUrl::resolve($genre->image),
            ])->values();
    }

    private function serializeMovie(Movie $movie): array
    {
        return [
            'id' => $movie->id,
            'external_id' => $movie->external_id,
            'title' => $movie->title,
            'slug' => $movie->slug,
            'synopsis' => $movie->overview,
            'overview' => $movie->overview,
            'poster_url' => MediaUrl::resolve($movie->poster_path),
            'backdrop_url' => MediaUrl::resolve($movie->backdrop_path),
            'release_date' => $movie->release_date?->format('Y-m-d'),
            'release_year' => $movie->release_date?->year,
            'duration_minutes' => $movie->duration_minutes,
            'age_rating' => $movie->age_rating,
            'language' => $movie->language,
            'trailer_url' => $movie->trailer_url,
            'episode_count' => count($movie->episodes ?? []),
            'episodes_available' => count($movie->episodes ?? []),
            'episodes' => collect($movie->episodes ?? [])->map(fn (array $episode) => $this->serializeEpisode($episode))->values()->all(),
            'is_featured' => (bool) $movie->is_featured,
            'genre' => $movie->category ? [
                'id' => $movie->category->id,
                'name' => $movie->category->name,
                'slug' => $movie->category->slug,
            ] : null,
            'platform' => $movie->source_api ? $this->platformName($movie->source_api) : null,
            'updated_at' => $movie->updated_at?->toIso8601String(),
        ];
    }

    private function serializeEpisode(array $episode): array
    {
        return [
            'id' => $episode['id'] ?? null,
            'number' => $episode['number'] ?? null,
            'title' => $episode['title'] ?? null,
            'thumbnail' => $episode['thumbnail'] ?? null,
            'has_playback' => filled($episode['video_url'] ?? null),
        ];
    }

    private function platformName(string $source): string
    {
        return match (true) {
            str_contains($source, 'api-v2.seriesjeen.online') => 'SeriesJeen API V2',
            str_contains($source, 'api.seriesjeen.online') => 'SeriesJeen API',
            default => $source,
        };
    }

    private function json(array $body, int $status = 200, string $cache = 'public, max-age=60'): JsonResponse
    {
        if (request()->is('api/v1/public/*')) {
            $body = ['version' => 'v1', ...$body];
        }

        return response()->json($body, $status)
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-API-Key')
            ->header('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
            ->header('Cache-Control', $cache);
    }
}
