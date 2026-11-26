<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Movie;
use App\Services\SeriesJeenClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

class SeriesJeenApiController extends Controller
{
    public function platforms(): JsonResponse
    {
        return $this->proxy(fn (SeriesJeenClient $client) => $client->platforms());
    }

    public function dramas(Request $request, int $platformId): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['latest', 'title', 'episodes'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return $this->proxy(fn (SeriesJeenClient $client) => $client->dramas($platformId, array_filter([
            'q' => $validated['q'] ?? null,
            'genre' => $validated['genre'] ?? null,
            'sort' => $validated['sort'] ?? null,
            'page' => $validated['page'] ?? 1,
            'page_size' => $validated['page_size'] ?? 50,
        ], static fn ($value) => $value !== null && $value !== '')));
    }

    public function drama(int $dramaId): JsonResponse
    {
        return $this->proxy(fn (SeriesJeenClient $client) => $client->drama($dramaId));
    }

    public function episodes(Request $request, int $dramaId): JsonResponse
    {
        $validated = $request->validate([
            'ep' => ['nullable', 'string', 'max:40'],
        ]);

        return $this->proxy(fn (SeriesJeenClient $client) => $client->episodes($dramaId, [
            'ep' => $validated['ep'] ?? '1',
        ]));
    }

    public function syncPlatforms(): JsonResponse
    {
        try {
            $payload = $this->client()->platforms();
            $items = $payload['items'] ?? $payload['data'] ?? [];

            return $this->json([
                'ok' => true,
                'synced' => is_countable($items) ? count($items) : 0,
                'items' => $items,
                'note' => 'แพลตฟอร์มจาก SeriesJeen ใช้เป็นข้อมูลอ้างอิงระหว่างการซิงก์ โดยไม่เก็บ API key ลงฐานข้อมูล',
            ]);
        } catch (RuntimeException $exception) {
            return $this->upstreamError($exception);
        }
    }

    public function syncDramas(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'platformId' => ['required', 'integer', 'min:1'],
            'dramaIds' => ['required', 'array', 'min:1', 'max:100'],
            'dramaIds.*' => ['required', 'integer', 'min:1'],
            'mode' => ['nullable', Rule::in(['update', 'skip'])],
        ]);

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $failed = [];
        $mode = $validated['mode'] ?? 'update';

        foreach (array_values(array_unique(array_map('intval', $validated['dramaIds']))) as $dramaId) {
            try {
                $payload = $this->client()->drama($dramaId);
                $item = $this->extractDrama($payload);
                if (!$item || trim((string) ($item['title'] ?? '')) === '') {
                    throw new RuntimeException('ไม่พบชื่อซีรีส์ในข้อมูลที่ได้รับ');
                }

                $externalId = (string) ($item['id'] ?? $dramaId);
                $source = config('services.seriesjeen.base_url');
                $existing = Movie::query()->where('source_api', $source)->where('external_id', $externalId)->first();

                if ($existing && $mode === 'skip') {
                    $skipped++;
                    continue;
                }

                $attributes = $this->movieAttributes($item, $source, $externalId, (int) $validated['platformId']);
                if ($existing) {
                    $existing->update($attributes);
                    $updated++;
                } else {
                    Movie::create($attributes);
                    $inserted++;
                }
            } catch (\Throwable $exception) {
                $failed[] = ['dramaId' => $dramaId, 'reason' => $exception->getMessage()];
            }
        }

        return $this->json([
            'ok' => $failed === [],
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => $failed,
        ], $failed !== [] && $inserted === 0 && $updated === 0 ? 502 : 200);
    }

    private function client(): SeriesJeenClient
    {
        return new SeriesJeenClient(
            (string) config('services.seriesjeen.base_url'),
            (string) config('services.seriesjeen.api_key'),
            (int) config('services.seriesjeen.timeout', 20),
        );
    }

    private function proxy(callable $callback): JsonResponse
    {
        try {
            return $this->json($callback($this->client()));
        } catch (RuntimeException $exception) {
            return $this->upstreamError($exception);
        }
    }

    private function upstreamError(RuntimeException $exception): JsonResponse
    {
        $message = str_contains($exception->getMessage(), 'not configured')
            ? 'ยังไม่ได้ตั้งค่า SeriesJeen API key ฝั่งเซิร์ฟเวอร์'
            : 'เชื่อมต่อ SeriesJeen API ไม่สำเร็จ';

        return $this->json([
            'ok' => false,
            'message' => $message,
        ], 503);
    }

    private function extractDrama(array $payload): ?array
    {
        $candidate = $payload['data'] ?? $payload['item'] ?? $payload;
        return is_array($candidate) && !array_is_list($candidate) ? $candidate : null;
    }

    private function movieAttributes(array $item, string $source, string $externalId, int $platformId): array
    {
        $title = trim((string) ($item['title'] ?? $item['name'] ?? 'Series '.$externalId));
        $slug = Str::slug($title).' '.substr(sha1($source.'|'.$externalId), 0, 8);
        $slug = Str::slug($slug);
        $genres = $item['genres'] ?? $item['genre'] ?? [];
        $categoryId = $this->categoryId($genres);

        return [
            'external_id' => $externalId,
            'source_api' => $source,
            'category_id' => $categoryId,
            'title' => $title,
            'slug' => $slug,
            'overview' => $item['description'] ?? $item['synopsis'] ?? $item['overview'] ?? null,
            'poster_path' => $item['poster'] ?? $item['poster_url'] ?? $item['cover'] ?? null,
            'backdrop_path' => $item['backdrop'] ?? $item['backdrop_url'] ?? null,
            'release_date' => $this->normaliseDate($item['release_date'] ?? $item['updated_at'] ?? null),
            'age_rating' => $item['rating'] ?? 'ทั่วไป',
            'language' => ($item['thai_dub'] ?? false) ? 'ไทย' : 'จีน',
            'trailer_url' => null,
            'playback_url' => null,
            'episodes' => [],
            'status' => 'draft',
            'is_featured' => false,
            'sort_order' => 0,
        ];
    }

    private function categoryId(mixed $genres): ?int
    {
        if (!is_array($genres)) {
            return null;
        }
        $name = trim((string) ($genres[0]['name'] ?? $genres[0] ?? ''));
        if ($name === '') {
            return null;
        }
        $category = Category::firstOrCreate(
            ['name' => Str::limit($name, 100, '')],
            ['slug' => Str::slug($name) ?: 'genre-'.substr(sha1($name), 0, 8), 'is_active' => true],
        );
        return (int) $category->id;
    }

    private function normaliseDate(mixed $value): ?string
    {
        if (!is_scalar($value) || trim((string) $value) === '') {
            return null;
        }
        $date = trim((string) $value);
        return preg_match('/^\d{4}$/', $date) ? $date.'-01-01' : $date;
    }

    private function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-API-Key')
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
    }
}
