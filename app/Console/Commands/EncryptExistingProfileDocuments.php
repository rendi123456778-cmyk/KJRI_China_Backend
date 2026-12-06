<?php

namespace App\Console\Commands;

use App\Models\Profile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EncryptExistingProfileDocuments extends Command
{
    protected $signature = 'wni:encrypt-existing-documents {--dry-run : Tampilkan jumlah berkas tanpa mengubahnya}';

    protected $description = 'Enkripsi berkas visa lama yang sebelumnya tersimpan sebagai file biasa.';

    public function handle(): int
    {
        // tanpa kunci aplikasi, berkas tidak bisa dienkripsi dengan aman.
        if (!config('app.key')) {
            $this->error('APP_KEY belum diatur. Atur kunci aplikasi sebelum enkripsi dokumen.');
            return self::FAILURE;
        }

        $disk = Storage::disk('local');
        $converted = 0;
        $missing = 0;
        Profile::query()->where(function ($query) {
            $query->whereNotNull('visa_document_path')->orWhereNotNull('passport_document_path');
        })->chunkById(100, function ($profiles) use ($disk, &$converted, &$missing) {
            foreach ($profiles as $profile) {
                foreach (['visa_document_path' => 'visa_document_name', 'passport_document_path' => 'passport_document_name'] as $pathColumn => $nameColumn) {
                    $oldPath = $profile->{$pathColumn};
                    if (!$oldPath || str_ends_with($oldPath, '.enc')) {
                        continue;
                    }
                    if (!$disk->exists($oldPath)) {
                        $missing++;
                        $this->warn("Berkas tidak ditemukan untuk profil {$profile->id}: {$oldPath}");
                        continue;
                    }
                    $converted++;
                    // dry run cuma menghitung, jadi aman buat cek sebelum pindah.
                    if ($this->option('dry-run')) {
                        continue;
                    }

                    $newPath = 'wni-documents/' . Str::uuid() . '.enc';
                    // isi berkas dienkripsi dulu sebelum disimpan di lokasi privat.
                    $encrypted = Crypt::encryptString($disk->get($oldPath));
                    if (!$disk->put($newPath, $encrypted)) {
                        $this->error("Gagal menulis berkas terenkripsi untuk profil {$profile->id}.");
                        continue;
                    }

                    $profile->forceFill([
                        $pathColumn => $newPath,
                        $nameColumn => $profile->{$nameColumn} ?: basename($oldPath),
                    ])->save();
                    $disk->delete($oldPath);
                }
            }
        });

        $this->info(($this->option('dry-run') ? 'Akan mengenkripsi ' : 'Berhasil mengenkripsi ') . "{$converted} berkas.");
        if ($missing > 0) {
            $this->warn("{$missing} path berkas tidak ditemukan dan perlu diperiksa.");
        }

        return self::SUCCESS;
    }
}
