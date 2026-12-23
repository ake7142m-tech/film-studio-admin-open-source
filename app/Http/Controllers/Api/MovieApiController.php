<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Movie;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MovieApiController extends Controller
{
    public function genres(): JsonResponse
    {
        $genres = Category::where('is_active', true)->orderBy('name')->get()
            ->map(fn (Category $genre) => [
                'id' => $genre->id,
                'name' => $genre->name,
                'slug' => $genre->slug,
                'description' => $genre->description,
                'image_url' => MediaUrl::resolve($genre->image),
            ]);

        return $this->publicJson(['data' => $genres]);
    }

    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'string', 'max:140'],
            'featured' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Invalid request', 'errors' => $validator->errors()], 422)
                ->header('Cache-Control', 'no-store');
        }

        $input = $validator->validated();
        $query = Movie::with('category')->where('status', 'published');
        if (!empty($input['q'])) {
            $like = '%' . addcslashes($input['q'], '%_\\') . '%';
            $query->where(function ($builder) use ($like): void {
                $builder->where('title', 'like', $like)->orWhere('overview', 'like', $like);
            });
        }
        if (!empty($input['genre'])) {
            $query->whereHas('category', fn ($builder) => $builder->where('slug', $input['genre'])->where('is_active', true));
        }
        if (array_key_exists('featured', $input)) {
            $query->where('is_featured', (bool) $input['featured']);
        }

        $movies = $query->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('published_at')
            ->paginate((int) ($input['per_page'] ?? 20));

        return $this->publicJson([
            'data' => $movies->getCollection()->map(fn (Movie $movie) => $this->serializeMovie($movie))->values(),
            'meta' => [
                'current_page' => $movies->currentPage(),
                'per_page' => $movies->perPage(),
                'total' => $movies->total(),
                'last_page' => $movies->lastPage(),
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $movie = Movie::with('category')->where('status', 'published')->where('slug', $slug)->first();
        if (!$movie) {
            return response()->json(['message' => 'Movie not found'], 404)->header('Cache-Control', 'no-store');
        }
        return $this->publicJson(['data' => $this->serializeMovie($movie)]);
    }

    private function serializeMovie(Movie $movie): array
    {
        return [
            'id' => $movie->id,
            'title' => $movie->title,
            'slug' => $movie->slug,
            'overview' => $movie->overview,
            'poster_url' => MediaUrl::resolve($movie->poster_path),
            'backdrop_url' => MediaUrl::resolve($movie->backdrop_path),
            'release_date' => $movie->release_date?->format('Y-m-d'),
            'duration_minutes' => $movie->duration_minutes,
            'age_rating' => $movie->age_rating,
            'language' => $movie->language,
            'trailer_url' => $movie->trailer_url,
            'episodes' => collect($movie->episodes ?? [])->map(fn (array $episode) => [
                'id' => $episode['id'] ?? null,
                'number' => $episode['number'] ?? null,
                'title' => $episode['title'] ?? null,
                'thumbnail' => $episode['thumbnail'] ?? null,
                'has_playback' => filled($episode['video_url'] ?? null),
            ])->values()->all(),
            'episode_count' => count($movie->episodes ?? []),
            'is_featured' => (bool) $movie->is_featured,
            'sort_order' => $movie->sort_order,
            'genre' => $movie->category ? [
                'id' => $movie->category->id,
                'name' => $movie->category->name,
                'slug' => $movie->category->slug,
            ] : null,
            'published_at' => $movie->published_at?->toIso8601String(),
        ];
    }

    private function publicJson(array $body): JsonResponse
    {
        return response()->json($body)->header('Cache-Control', 'public, max-age=60');
    }
}
