<?php

namespace App\Support;

class SensitiveData
{
    /** bikin sidik jari satu arah biar nilai sensitif bisa dicek duplikat tanpa disimpan mentah. */
    public static function fingerprint(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $normalized = strtoupper(preg_replace('/\s+/', '', $value));

        return hash_hmac('sha256', $normalized, (string) config('app.key'));
    }
}
