<?php

namespace App\Support;

class SensitiveData
{
    /** Buat sidik jari satu arah untuk memeriksa duplikasi tanpa menyimpan nilai asli. */
    public static function fingerprint(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $normalized = strtoupper(preg_replace('/\s+/', '', $value));

        return hash_hmac('sha256', $normalized, (string) config('app.key'));
    }
}
