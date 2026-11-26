<?php

namespace App\Services;

use App\Models\Movie;
use RuntimeException;

class SeriesJeenMediaRefreshService
{
    private readonly SeriesJeenClient $client;

    public function __construct()
    {
        $this->client = new SeriesJeenClient(
            (string) config('services.seriesjeen.base_url'),
            (string) config('services.seriesjeen.api_key'),
            (int) config('services.seriesjeen.timeout', 20),
        );
    }

    /** @return array{changed: bool, episodes: int, poster: bool} */
    public function refresh(Movie $movie): array
    {
        $externalId = trim((string) $movie->external_id);
        if ($externalId === '' || !preg_match('/\A[A-Za-z0-9._-]+\z/', $externalId) || !str_contains((string) $movie->source_api, 'seriesjeen.online')) {
            throw new RuntimeException('Movie is not linked to a supported SeriesJeen record.');
        }

        $drama = $this->extractRecord($this->client->drama($externalId));
        $episodes = $this->normaliseEpisodes($this->client->episodes($externalId), $externalId);
        $changes = [];

        $poster = $this->firstScalar($drama, ['poster', 'poster_url', 'cover', 'cover_url', 'image', 'image_url']);
        $backdrop = $this->firstScalar($drama, ['backdrop', 'backdrop_url', 'banner', 'background']);
        if ($poster !== null && $poster !== '') {
            $changes['poster_path'] = $poster;
        }
        if ($backdrop !== null && $backdrop !== '') {
            $changes['backdrop_path'] = $backdrop;
        }
        if ($episodes !== []) {
            $changes['episodes'] = $episodes;
            $changes['playback_url'] = $episodes[0]['video_url'] ?? $movie->playback_url;
        }

        $changed = false;
        foreach ($changes as $field => $value) {
            if ($movie->getAttribute($field) !== $value) {
                $changed = true;
                break;
            }
        }
        if ($changed) {
            // Never include status in an upstream refresh update.
            $movie->fill($changes);
            $movie->save();
        }

        return [
            'changed' => $changed,
            'episodes' => count($episodes),
            'poster' => array_key_exists('poster_path', $changes),
        ];
    }

    private function extractRecord(array $payload): array
    {
        $candidate = $payload['data'] ?? $payload['item'] ?? $payload;
        return is_array($candidate) && !array_is_list($candidate) ? $candidate : [];
    }

    private function normaliseEpisodes(array $payload, string $parentId): array
    {
        $items = $payload['episodes'] ?? $payload['data'] ?? $payload['items'] ?? [];
        if (!is_array($items)) {
            return [];
        }

        $episodes = [];
        foreach ($items as $episode) {
            if (!is_array($episode)) {
                continue;
            }
            $number = (int) ($episode['episode'] ?? $episode['number'] ?? 0);
            $parts = is_array($episode['parts'] ?? null) ? $episode['parts'] : [$episode];
            foreach ($parts as $part) {
                if (!is_array($part)) {
                    continue;
                }
                $url = $this->firstScalar($part, ['url', 'video_url', 'videoUrl', 'stream_url', 'play_url']);
                if (!$url) {
                    continue;
                }
                $partNumber = (int) ($part['part'] ?? 1);
                $partCount = (int) ($part['of'] ?? 1);
                $title = $partCount > 1
                    ? 'ตอนที่ '.$number.' · พาร์ต '.$partNumber.'/'.$partCount
                    : 'ตอนที่ '.$number;
                $episodes[] = [
                    'id' => (string) ($part['id'] ?? $parentId.'-'.$number.'-'.$partNumber),
                    'number' => $number,
                    'title' => $part['title'] ?? $title,
                    'video_url' => $url,
                    'thumbnail' => $part['thumbnail'] ?? $part['thumb'] ?? null,
                ];
            }
        }

        return $episodes;
    }

    private function firstScalar(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_scalar($data[$key]) && trim((string) $data[$key]) !== '') {
                return trim((string) $data[$key]);
            }
        }
        return null;
    }
}
