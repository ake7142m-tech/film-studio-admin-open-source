<?php

namespace App\Support;

final class MediaUrl
{
    public static function resolve(?string $stored): ?string
    {
        if ($stored === null || trim($stored) === '') {
            return null;
        }

        $stored = trim($stored);
        if (preg_match('#^/manus-storage/[A-Za-z0-9/_\-.]+$#', $stored)) {
            return $stored;
        }

        if (filter_var($stored, FILTER_VALIDATE_URL) && in_array(parse_url($stored, PHP_URL_SCHEME), ['https', 'http'], true)) {
            return $stored;
        }

        // Legacy local uploads are intentionally not advertised as durable after migration.
        return null;
    }
}
