<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Movie;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IntegrationController extends Controller
{
    private const SOURCES = [
        'v2' => 'https://api-v2.seriesjeen.online',
        'legacy' => 'https://api.seriesjeen.online',
    ];

    private const LEGACY_PLATFORMS = [
        'dramabox', 'reelshort', 'netshort', 'moviebox', 'melolo', 'shortmax',
    ];

    public function __invoke(): View
    {
        return view('integration', [
            'apiBase' => '/api',
            'sources' => self::SOURCES,
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'source' => ['required', Rule::in(array_keys(self::SOURCES))],
            'api_key' => ['required', 'string', 'max:500'],
        ], [
            'required' => 'กรุณากรอก :attribute',
            'in' => 'แหล่งข้อมูลไม่ถูกต้อง',
        ], [
            'source' => 'แหล่งข้อมูล',
            'api_key' => 'API key',
        ]);

        $baseUrl = self::SOURCES[$validated['source']];

        if ($validated['source'] === 'v2') {
            return $this->previewV2($baseUrl, $validated['api_key']);
        }

        $errors = [];
        foreach ($this->legacyCandidatePaths() as $path) {
            try {
                $response = Http::timeout(15)
                    ->acceptJson()
                    ->withHeaders([
                        'X-API-Key' => $validated['api_key'],
                        'Authorization' => 'Bearer '.$validated['api_key'],
                    ])
                    ->get($baseUrl.$path);

                if (!$response->successful()) {
                    $errors[] = $path.' · HTTP '.$response->status();
                    continue;
                }

                $items = $this->extractItems($response->json());
                $normalized = collect($items)
                    ->map(fn ($item, $index) => $this->normalizeItem($item, $index, $baseUrl))
                    ->filter()
                    ->values();

                if ($normalized->isNotEmpty()) {
                    return response()->json([
                        'ok' => true,
                        'endpoint' => $baseUrl.$path,
                        'items' => $normalized,
                    ]);
                }
                $errors[] = $path.' · ไม่พบรายการ';
            } catch (\Throwable $exception) {
                $errors[] = $path.' · '.$exception->getMessage();
            }
        }

        return response()->json([
            'ok' => false,
            'message' => 'ดึงข้อมูลจาก API ไม่สำเร็จ',
            'details' => array_slice($errors, 0, 5),
        ], 502);
    }

    private function previewV2(string $baseUrl, string $apiKey): JsonResponse
    {
        $headers = [
            'X-API-Key' => $apiKey,
            'Authorization' => 'Bearer '.$apiKey,
        ];

        try {
            $platformsResponse = Http::timeout(15)
                ->acceptJson()
                ->withHeaders($headers)
                ->get($baseUrl.'/api/platforms');

            if (!$platformsResponse->successful()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'API key ไม่ถูกต้องหรือไม่มีสิทธิ์ใช้ API V2',
                    'details' => ['/api/platforms · HTTP '.$platformsResponse->status()],
                ], 502);
            }

            $platforms = $platformsResponse->json('items', []);
            $errors = [];
            $items = [];
            $endpoint = $baseUrl.'/api/platforms';

            foreach (array_slice($platforms, 0, 20) as $platform) {
                if (!is_array($platform) || !isset($platform['id'])) continue;
                if (($platform['has_access'] ?? true) === false) continue;
                if (isset($platform['drama_count']) && (int) $platform['drama_count'] === 0) continue;

                $path = '/api/platforms/'.(int) $platform['id'].'/dramas';
                $response = Http::timeout(15)
                    ->acceptJson()
                    ->withHeaders($headers)
                    ->get($baseUrl.$path, [
                        'page' => 1,
                        'page_size' => 50,
                        'sort' => 'latest',
                    ]);

                if (!$response->successful()) {
                    $errors[] = $path.' · HTTP '.$response->status();
                    continue;
                }

                foreach ($response->json('items', []) as $index => $item) {
                    $normalized = $this->normalizeV2Item($item, $index, $baseUrl);
                    if (!$normalized) continue;

                    $normalized['episodes'] = $this->fetchV2Episodes(
                        $baseUrl,
                        $headers,
                        (int) ($item['id'] ?? 0),
                        (int) ($item['episodes_available'] ?? $item['episode_count'] ?? 1),
                    );
                    $normalized['playback_url'] = $normalized['episodes'][0]['video_url'] ?? null;
                    $items[] = $normalized;
                }
                $endpoint = $baseUrl.$path;
                if (count($items) >= 100) break;
            }

            if ($items !== []) {
                return response()->json([
                    'ok' => true,
                    'endpoint' => $endpoint,
                    'items' => array_slice($items, 0, 100),
                ]);
            }

            return response()->json([
                'ok' => false,
                'message' => 'ไม่พบรายการหนังใน platform ที่ API key นี้เข้าถึงได้',
                'details' => $errors ?: ['API V2 ไม่มีรายการที่พร้อมดู'],
            ], 502);
        } catch (\Throwable $exception) {
            return response()->json([
                'ok' => false,
                'message' => 'เชื่อมต่อ API V2 ไม่สำเร็จ',
                'details' => [$exception->getMessage()],
            ], 502);
        }
    }

    public function import(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'source' => ['required', Rule::in(array_keys(self::SOURCES))],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.title' => ['required', 'string', 'max:200'],
            'items.*.external_id' => ['nullable', 'string', 'max:255'],
            'items.*.overview' => ['nullable', 'string', 'max:10000'],
            'items.*.poster_path' => ['nullable', 'string', 'max:2048'],
            'items.*.backdrop_path' => ['nullable', 'string', 'max:2048'],
            'items.*.release_date' => ['nullable', 'date'],
            'items.*.trailer_url' => ['nullable', 'string', 'max:2048'],
            'items.*.playback_url' => ['nullable', 'string', 'max:2048'],
            'items.*.genres' => ['nullable', 'array'],
            'items.*.episodes' => ['nullable', 'array'],
        ], [
            'required' => 'กรุณาเลือก :attribute',
            'array' => ':attribute มีรูปแบบไม่ถูกต้อง',
            'min' => 'กรุณาเลือกอย่างน้อย :min รายการ',
        ], [
            'source' => 'แหล่งข้อมูล',
            'items' => 'รายการนำเข้า',
        ]);

        $sourceUrl = self::SOURCES[$validated['source']];
        $count = 0;
        DB::transaction(function () use ($validated, $sourceUrl, &$count): void {
            foreach ($validated['items'] as $item) {
                $title = trim($item['title']);
                $slugBase = Str::slug($title) ?: 'series';
                $externalId = trim((string) ($item['external_id'] ?? ''));
                $slug = $externalId !== ''
                    ? $slugBase.'-'.substr(sha1($sourceUrl.'|'.$externalId), 0, 8)
                    : $slugBase.'-'.substr(sha1($sourceUrl.'|'.$title), 0, 8);
                $categoryId = $this->categoryId($item['genres'] ?? []);

                $attributes = [
                    'title' => $title,
                    'slug' => $slug,
                    'category_id' => $categoryId,
                    'overview' => $item['overview'] ?? null,
                    'poster_path' => $item['poster_path'] ?? null,
                    'backdrop_path' => $item['backdrop_path'] ?? null,
                    'release_date' => $item['release_date'] ?? null,
                    'age_rating' => $item['age_rating'] ?? 'ทั่วไป',
                    'language' => $item['language'] ?? 'จีน',
                    'trailer_url' => $item['trailer_url'] ?? null,
                    'playback_url' => $item['playback_url'] ?? null,
                    'episodes' => $item['episodes'] ?? [],
                    'source_api' => $sourceUrl,
                    'status' => 'draft',
                    'is_featured' => false,
                    'sort_order' => 0,
                ];

                if ($externalId !== '') {
                    Movie::updateOrCreate([
                        'source_api' => $sourceUrl,
                        'external_id' => $externalId,
                    ], $attributes);
                } else {
                    Movie::updateOrCreate(['slug' => $slug], $attributes);
                }
                $count++;
            }
        });

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'count' => $count]);
        }

        return redirect()->to(route_path('movies.index'))->with('success', "นำเข้า {$count} รายการเป็นฉบับร่างแล้ว กรุณาตรวจสอบก่อนเผยแพร่");
    }

    private function legacyCandidatePaths(): array
    {
        return collect(self::LEGACY_PLATFORMS)
            ->flatMap(fn (string $platform) => [
                '/api/platform/'.$platform.'/list',
                '/api/platform/'.$platform.'/thai',
            ])
            ->values()
            ->all();
    }

    private function normalizeV2Item(mixed $value, int $index, string $source): ?array
    {
        if (!is_array($value) || trim((string) ($value['title'] ?? '')) === '') return null;

        return [
            'external_id' => (string) ($value['id'] ?? $value['series_id'] ?? 'item-'.$index),
            'title' => trim((string) $value['title']),
            'original_title' => null,
            'overview' => $value['description'] ?? null,
            'poster_path' => $value['poster'] ?? null,
            'backdrop_path' => null,
            'release_date' => $this->normalizeDate($value['updated_at'] ?? null),
            'age_rating' => 'ทั่วไป',
            'language' => ($value['thai_dub'] ?? false) ? 'ไทย' : 'จีน',
            'trailer_url' => null,
            'playback_url' => null,
            'genres' => is_array($value['genres'] ?? null) ? $value['genres'] : [],
            'episodes' => [],
            'source' => $source,
        ];
    }

    private function extractItems(mixed $payload): array
    {
        if (is_array($payload) && array_is_list($payload)) return $payload;
        if (!is_array($payload)) return [];
        foreach (['data', 'results', 'items', 'series', 'shows', 'movies', 'list', 'entries'] as $key) {
            if (isset($payload[$key]) && is_array($payload[$key])) {
                $nested = $this->extractItems($payload[$key]);
                if ($nested !== []) return $nested;
            }
        }
        return [];
    }

    private function fetchV2Episodes(string $baseUrl, array $headers, int $dramaId, int $episodeCount): array
    {
        if ($dramaId <= 0) return [];

        $lastEpisode = max(1, min($episodeCount, 200));
        $response = Http::timeout(20)
            ->acceptJson()
            ->withHeaders($headers)
            ->get($baseUrl.'/api/dramas/'.$dramaId.'/episodes', [
                'ep' => '1-'.$lastEpisode,
            ]);

        if (!$response->successful()) return [];

        $episodes = [];
        foreach ($response->json('episodes', []) as $episode) {
            if (!is_array($episode)) continue;
            $number = (int) ($episode['episode'] ?? 0);
            foreach (($episode['parts'] ?? []) as $part) {
                if (!is_array($part) || trim((string) ($part['url'] ?? '')) === '') continue;
                $partNumber = (int) ($part['part'] ?? 1);
                $partCount = (int) ($part['of'] ?? 1);
                $title = $partCount > 1
                    ? 'ตอนที่ '.$number.' · พาร์ต '.$partNumber.'/'.$partCount
                    : 'ตอนที่ '.$number;
                $episodes[] = [
                    'id' => $dramaId.'-'.$number.'-'.$partNumber,
                    'number' => $number,
                    'title' => $title,
                    'video_url' => trim((string) $part['url']),
                    'thumbnail' => null,
                ];
            }
        }

        return $episodes;
    }

    private function normalizeItem(mixed $value, int $index, string $source): ?array
    {
        if (!is_array($value)) return null;
        $id = $this->first($value, ['id', '_id', 'slug', 'series_id', 'movie_id']) ?: 'item-'.$index;
        $title = $this->first($value, ['title', 'name', 'series_name', 'thai_title', 'title_th']);
        if (!$title) return null;
        $nestedImages = is_array($value['images'] ?? null) ? $value['images'] : [];
        $episodes = $this->normalizeEpisodes($value['episodes'] ?? $value['contents'] ?? $value['videos'] ?? [], (string) $id);
        $directVideo = $this->first($value, ['video_url', 'videoUrl', 'stream_url', 'play_url']);
        if ($directVideo && $episodes === []) {
            $episodes[] = ['id' => $id.'-episode-1', 'number' => 1, 'title' => 'ตอนที่ 1', 'video_url' => $directVideo];
        }
        return [
            'external_id' => (string) $id,
            'title' => $title,
            'original_title' => $this->first($value, ['original_title', 'title_en', 'en_title']),
            'overview' => $this->first($value, ['overview', 'description', 'synopsis', 'plot', 'detail']),
            'poster_path' => $this->first($value, ['poster', 'poster_url', 'cover', 'cover_url', 'image', 'image_url', 'thumbnail']) ?: ($nestedImages['poster'] ?? null),
            'backdrop_path' => $this->first($value, ['backdrop', 'backdrop_url', 'banner', 'background']) ?: ($nestedImages['backdrop'] ?? null),
            'release_date' => $this->normalizeDate($this->first($value, ['release_date', 'released', 'year'])),
            'age_rating' => $this->first($value, ['age_rating', 'rating']) ?: 'ทั่วไป',
            'language' => $this->first($value, ['language', 'lang']) ?: 'จีน',
            'trailer_url' => $this->first($value, ['trailer_url', 'trailer']),
            'playback_url' => $directVideo,
            'genres' => $this->normalizeGenres($value['genres'] ?? $value['genre'] ?? $value['tags'] ?? []),
            'episodes' => $episodes,
            'source' => $source,
        ];
    }

    private function normalizeEpisodes(mixed $value, string $parentId): array
    {
        if (!is_array($value)) return [];
        $episodes = [];
        foreach ($value as $index => $episode) {
            if (!is_array($episode)) continue;
            $videoUrl = $this->first($episode, ['video_url', 'videoUrl', 'url', 'stream_url', 'play_url', 'file']);
            if (!$videoUrl) continue;
            $episodes[] = [
                'id' => $this->first($episode, ['id', '_id', 'slug']) ?: $parentId.'-episode-'.($index + 1),
                'number' => (int) ($this->first($episode, ['number', 'episode', 'episode_number']) ?: ($index + 1)),
                'title' => $this->first($episode, ['title', 'name', 'label']) ?: 'ตอนที่ '.($index + 1),
                'video_url' => $videoUrl,
                'thumbnail' => $this->first($episode, ['thumbnail', 'thumb', 'image', 'poster']),
            ];
        }
        return $episodes;
    }

    private function normalizeGenres(mixed $value): array
    {
        if (!is_array($value)) return [];
        return collect($value)->map(fn ($genre) => is_array($genre) ? ($genre['name'] ?? $genre['title'] ?? null) : (string) $genre)->filter()->values()->all();
    }

    private function first(array $item, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($item[$key]) && is_scalar($item[$key]) && trim((string) $item[$key]) !== '') return trim((string) $item[$key]);
        }
        return null;
    }

    private function normalizeDate(?string $value): ?string
    {
        if (!$value) return null;
        return preg_match('/^\d{4}$/', $value) ? $value.'-01-01' : $value;
    }

    private function categoryId(array $genres): ?int
    {
        $name = trim((string) ($genres[0] ?? ''));
        if ($name === '') return null;
        $category = Category::firstOrCreate(
            ['name' => mb_substr($name, 0, 100)],
            ['slug' => Str::slug($name) ?: 'genre-'.substr(sha1($name), 0, 8), 'is_active' => true],
        );
        return (int) $category->id;
    }
}
