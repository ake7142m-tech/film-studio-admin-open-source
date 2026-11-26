<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\PaymentMethod;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminApiController extends Controller
{
    public function health(): JsonResponse
    {
        try {
            DB::select('SELECT 1');
            $database = 'connected';
        } catch (\Throwable) {
            $database = 'error';
        }

        return $this->json([
            'ok' => $database === 'connected',
            'service' => 'film-studio-admin',
            'database' => $database,
            'hasSeriesJeenApiKey' => (string) config('services.seriesjeen.api_key') !== '',
            'timestamp' => now()->toIso8601String(),
        ], $database === 'connected' ? 200 : 503);
    }

    public function movies(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['draft', 'published', 'archived'])],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $movies = Movie::with('category')
            ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
            ->when(isset($validated['q']), function ($query) use ($validated): void {
                $like = '%'.addcslashes($validated['q'], '%_\\').'%';
                $query->where(fn ($where) => $where->where('title', 'like', $like)->orWhere('overview', 'like', $like));
            })
            ->orderByDesc('id')
            ->paginate((int) ($validated['per_page'] ?? 20));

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

    public function storeMovie(Request $request): JsonResponse
    {
        $data = $this->validateMovie($request);
        $data['slug'] = $data['slug'] ?? $this->uniqueSlug($data['title']);
        $movie = Movie::create($data);

        return $this->json(['ok' => true, 'data' => $this->serializeMovie($movie)], 201);
    }

    public function updateMovie(Request $request, int $id): JsonResponse
    {
        $movie = Movie::findOrFail($id);
        $data = $this->validateMovie($request, true);
        if (isset($data['title']) && !isset($data['slug'])) {
            $data['slug'] = $this->uniqueSlug($data['title'], $movie->id);
        }
        $movie->update($data);
        $movie->refresh()->load('category');

        return $this->json(['ok' => true, 'data' => $this->serializeMovie($movie)]);
    }

    public function destroyMovie(int $id): JsonResponse
    {
        $movie = Movie::findOrFail($id);
        $movie->delete();

        return $this->json(['ok' => true, 'id' => $id, 'deleted' => true]);
    }

    public function bankAccounts(): JsonResponse
    {
        $items = PaymentMethod::query()
            ->whereIn('driver', ['bank_transfer', 'promptpay'])
            ->orderByDesc('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PaymentMethod $method) => $this->serializeBankAccount($method))
            ->values();

        return $this->json(['items' => $items]);
    }

    public function storeBankAccount(Request $request): JsonResponse
    {
        $data = $this->validateBankAccount($request);
        $method = PaymentMethod::create($this->bankAccountAttributes($data));

        return $this->json(['ok' => true, 'data' => $this->serializeBankAccount($method)], 201);
    }

    public function updateBankAccount(Request $request, int $id): JsonResponse
    {
        $method = PaymentMethod::whereIn('driver', ['bank_transfer', 'promptpay'])->findOrFail($id);
        $data = $this->validateBankAccount($request, true);
        $method->update($this->bankAccountAttributes($data, $method));
        $method->refresh();

        return $this->json(['ok' => true, 'data' => $this->serializeBankAccount($method)]);
    }

    public function destroyBankAccount(int $id): JsonResponse
    {
        $method = PaymentMethod::whereIn('driver', ['bank_transfer', 'promptpay'])->findOrFail($id);
        $method->delete();

        return $this->json(['ok' => true, 'id' => $id, 'deleted' => true]);
    }

    private function validateMovie(Request $request, bool $partial = false): array
    {
        $required = $partial ? ['sometimes'] : ['required'];
        return $request->validate([
            'title' => [...$required, 'string', 'max:200'],
            'slug' => ['sometimes', 'nullable', 'alpha_dash', 'max:220'],
            'external_id' => ['sometimes', 'nullable', 'string', 'max:255'],
            'source_api' => ['sometimes', 'nullable', 'url', 'max:255'],
            'category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id')],
            'overview' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'poster_path' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'backdrop_path' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'release_date' => ['sometimes', 'nullable', 'date'],
            'duration_minutes' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:600'],
            'age_rating' => ['sometimes', 'nullable', 'string', 'max:20'],
            'language' => ['sometimes', 'nullable', 'string', 'max:50'],
            'trailer_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'playback_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'episodes' => ['sometimes', 'nullable', 'array'],
            'status' => ['sometimes', Rule::in(['draft', 'published', 'archived'])],
            'is_featured' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ]);
    }

    private function validateBankAccount(Request $request, bool $partial = false): array
    {
        $required = $partial ? ['sometimes'] : ['required'];
        return $request->validate([
            'type' => [...$required, 'string', 'max:50'],
            'bankCode' => ['sometimes', 'nullable', 'string', 'max:50'],
            'bankName' => ['sometimes', 'nullable', 'string', 'max:100'],
            'subType' => ['sometimes', 'nullable', 'string', 'max:50'],
            'accountName' => ['sometimes', 'nullable', 'string', 'max:150'],
            'accountNumber' => ['sometimes', 'nullable', 'string', 'max:100'],
            'isPrimary' => ['sometimes', 'boolean'],
            'isVisible' => ['sometimes', 'boolean'],
        ]);
    }

    private function bankAccountAttributes(array $data, ?PaymentMethod $existing = null): array
    {
        $config = $existing?->config ?? [];
        $merged = array_merge($config, [
            'type' => $data['type'] ?? ($config['type'] ?? 'bank_transfer'),
            'bankCode' => $data['bankCode'] ?? ($config['bankCode'] ?? null),
            'bankName' => $data['bankName'] ?? ($config['bankName'] ?? null),
            'subType' => $data['subType'] ?? ($config['subType'] ?? null),
            'accountName' => $data['accountName'] ?? ($config['accountName'] ?? null),
            'accountNumber' => $data['accountNumber'] ?? ($config['accountNumber'] ?? null),
            'isPrimary' => $data['isPrimary'] ?? ($config['isPrimary'] ?? false),
            'isVisible' => $data['isVisible'] ?? ($config['isVisible'] ?? true),
        ]);
        $driver = $merged['type'] === 'promptpay' ? 'promptpay' : 'bank_transfer';

        return [
            'driver' => $driver,
            'name' => $merged['bankName'] ?: ($merged['accountName'] ?: $driver),
            'description' => $merged['subType'],
            'is_active' => (bool) $merged['isVisible'],
            'sort_order' => $merged['isPrimary'] ? 100 : 0,
            'config' => $merged,
        ];
    }

    private function serializeBankAccount(PaymentMethod $method): array
    {
        $config = $method->config ?? [];
        return [
            'id' => $method->id,
            'type' => $config['type'] ?? $method->driver,
            'bankCode' => $config['bankCode'] ?? null,
            'bankName' => $config['bankName'] ?? $method->name,
            'subType' => $config['subType'] ?? $method->description,
            'accountName' => $config['accountName'] ?? null,
            'accountNumber' => $config['accountNumber'] ?? null,
            'isPrimary' => (bool) ($config['isPrimary'] ?? false),
            'isVisible' => (bool) ($config['isVisible'] ?? $method->is_active),
            'updatedAt' => $method->updated_at?->toIso8601String(),
        ];
    }

    private function serializeMovie(Movie $movie): array
    {
        return [
            'id' => $movie->id,
            'external_id' => $movie->external_id,
            'source_api' => $movie->source_api,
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
            'playback_url' => $movie->playback_url,
            'episodes' => $movie->episodes ?? [],
            'status' => $movie->status,
            'is_featured' => (bool) $movie->is_featured,
            'sort_order' => $movie->sort_order,
            'category' => $movie->category ? [
                'id' => $movie->category->id,
                'name' => $movie->category->name,
                'slug' => $movie->category->slug,
            ] : null,
            'updated_at' => $movie->updated_at?->toIso8601String(),
        ];
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'series';
        $slug = $base;
        $counter = 2;
        while (Movie::query()->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }
        return $slug;
    }

    private function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-API-Key')
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
    }
}
