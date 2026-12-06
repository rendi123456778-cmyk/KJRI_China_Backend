<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateDocumentStorage
{
    /** simpan berkas terenkripsi di penyimpanan privat, bukan di folder public. */
    public function store(UploadedFile $file, string $folder): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $path = trim($folder, '/') . '/' . Str::uuid() . '.enc';
        $encrypted = Crypt::encryptString($file->getContent());

        if (! Storage::disk('local')->put($path, $encrypted)) {
            throw new RuntimeException('Berkas gagal disimpan.');
        }

        return [
            'path' => $path,
            'name' => basename($file->getClientOriginalName()),
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'extension' => $extension,
        ];
    }

    /** buka berkas terenkripsi saat diunduh, sambil tetap menerima berkas format lama. */
    public function download(?string $path, ?string $originalName = null): ?StreamedResponse
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        $filename = $originalName ?: basename($path);
        if (! str_ends_with($path, '.enc')) {
            return Storage::disk('local')->download($path, $filename);
        }

        $encrypted = Storage::disk('local')->get($path);
        $contents = Crypt::decryptString($encrypted);

        return response()->streamDownload(static function () use ($contents) {
            echo $contents;
        }, $filename);
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }
}
