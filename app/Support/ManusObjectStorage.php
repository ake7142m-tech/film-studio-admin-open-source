<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class ManusObjectStorage
{
    /** Upload a validated admin image and return its stable public asset path. */
    public function putImage(UploadedFile $file, string $directory): string
    {
        $baseUrl = rtrim((string) env('MANUS_API_URL', ''), '/');
        $apiKey = (string) env('MANUS_API_KEY', '');
        if ($baseUrl === '' || $apiKey === '') {
            throw new RuntimeException('ระบบจัดเก็บรูปยังไม่พร้อม กรุณาลองใหม่ภายหลัง');
        }

        $extension = strtolower($file->guessExtension() ?: 'bin');
        $safeDirectory = trim($directory, '/');
        if ($safeDirectory === '' || ! preg_match('/^[a-zA-Z0-9/_-]+$/', $safeDirectory)) {
            throw new RuntimeException('ไม่สามารถจัดเก็บรูปนี้ได้');
        }

        $key = $safeDirectory.'/'.Str::uuid().'.'.$extension;
        $contentType = $file->getMimeType() ?: 'application/octet-stream';

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(20)
                ->get($baseUrl.'/v1/storage/presign/put', ['path' => $key]);

            $uploadUrl = $response->successful() ? $response->json('url') : null;
            if (! is_string($uploadUrl) || ! filter_var($uploadUrl, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('Could not obtain upload authorization');
            }

            $bytes = file_get_contents($file->getRealPath());
            if ($bytes === false) {
                throw new RuntimeException('Could not read the validated upload');
            }

            $uploaded = Http::timeout(90)
                ->withHeaders(['Content-Type' => $contentType])
                ->withBody($bytes, $contentType)
                ->put($uploadUrl);

            if (! $uploaded->successful()) {
                throw new RuntimeException('Object upload did not complete');
            }
        } catch (Throwable $error) {
            // Do not retain/log the presigned URL or service response in exception text.
            throw new RuntimeException('อัปโหลดรูปไม่สำเร็จ กรุณาลองใหม่', previous: null);
        }

        return '/manus-storage/'.$key;
    }
}
