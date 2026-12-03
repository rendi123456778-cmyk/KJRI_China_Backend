<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\User;
use App\Support\PrivateDocumentStorage;
use App\Support\SensitiveData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Menampilkan daftar profil WNI.
     * Hanya dapat diakses oleh admin.
     */
    public function index(Request $request)
    {
        if (!$this->isAdmin($request)) {
            return $this->forbiddenResponse();
        }

        $query = $this->buildFilteredQuery($request)
            ->select([
                'id',
                'user_id',
                'city_id',
                'category_id',
                'visa_type_id',
                'gender',
                'occupation',
                'visa_start_date',
                'visa_end_date',
                'tags',
                'visa_document_path',
                'passport_document_path',
                'created_at',
                'updated_at',
            ])
            ->with([
                'user:id,name,email',
                'city:id,name,province',
                'category:id,name',
                'visaType:id,name',
            ]);

        $profiles = $query->latest()->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Data profil WNI berhasil diambil.',
            'data' => $profiles,
        ], 200);
    }
    // data ketika satu pin wni di tekan oleh admin 
    public function show(Request $request, Profile $profile)
    {
        if (!$this->isAdmin($request)) {
            return $this->forbiddenResponse();
        }
        $profile->load([
            'user:id,name,email',
            'city:id,name,province',
            'category:id,name',
            'visaType:id,name',
        ]);
        return response()->json([
            'success' => true,
            'message' => 'Detail profil berhasil di ambil',
            'data' => $profile,
        ]);
    }
    public function store(Request $request, PrivateDocumentStorage $documents)
    {
        if (!$this->isAdmin($request)) {
            return $this->forbiddenResponse();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'visa_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'visa_type_id' => ['nullable', 'integer', 'exists:visa_types,id'],
            'gender' => ['nullable', 'string', 'max:30'],
            'occupation' => ['nullable', 'string', 'max:150'],
            'visa_start_date' => ['nullable', 'date'],
            'visa_end_date' => ['nullable', 'date', 'after_or_equal:visa_start_date'],
            'nik' => ['nullable', 'string', 'regex:/^[0-9]{16}$/'],
            'birth_place' => ['nullable', 'string', 'max:150'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'passport_number' => ['nullable', 'string', 'max:40'],
            'passport_issue_date' => ['nullable', 'date'],
            'passport_expiry_date' => ['nullable', 'date', 'after:passport_issue_date'],
            'country' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'institution' => ['nullable', 'string', 'max:255'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'emergency_contact_address' => ['nullable', 'string', 'max:1000'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:40'],
            'home_lat' => ['nullable', 'required_with:home_lng', 'numeric', 'between:-90,90'],
            'home_lng' => ['nullable', 'required_with:home_lat', 'numeric', 'between:-180,180'],
            'passport_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);
        $this->ensureSensitiveValuesAreUnique($data);

        $storedFiles = [];
        try {
            foreach (['passport_document', 'visa_document'] as $field) {
                if ($request->hasFile($field)) {
                    $storedFiles[$field] = $documents->store($request->file($field), 'wni-documents');
                }
            }
            $profile = DB::transaction(function () use ($data, $storedFiles) {
                $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
                $user->role = 'member';
                $user->save();
                $profileData = $data;
                unset($profileData['name'], $profileData['email'], $profileData['password'], $profileData['passport_document'], $profileData['visa_document']);
                $profileData['nik_hash'] = SensitiveData::fingerprint($profileData['nik'] ?? null);
                $profileData['passport_number_hash'] = SensitiveData::fingerprint($profileData['passport_number'] ?? null);
                if (isset($storedFiles['passport_document'])) {
                    $profileData['passport_document_path'] = $storedFiles['passport_document']['path'];
                    $profileData['passport_document_name'] = $storedFiles['passport_document']['name'];
                }
                if (isset($storedFiles['visa_document'])) {
                    $profileData['visa_document_path'] = $storedFiles['visa_document']['path'];
                    $profileData['visa_document_name'] = $storedFiles['visa_document']['name'];
                }
                return $user->profile()->create($profileData);
            });
        } catch (\Throwable $exception) {
            foreach ($storedFiles as $file) {
                $documents->delete($file['path']);
            }
            throw $exception;
        }
        $profile->load([
            'user:id,name,email',
            'city:id,name,province',
            'category:id,name',
            'visaType:id,name',
        ]);
        return response()->json([
            'success' => true,
            'message' => 'Akun dan Profile WNI berhasil dibuat',
            'data' => $profile,
        ], 201);
    }
    // fungsi update untuk admin 
    public function update(Request $request, Profile $profile, PrivateDocumentStorage $documents)
    {
        // cek apakah ini admin atau bukan 
        if (!$this->isAdmin($request)) {
            return $this->forbiddenResponse();
        }
        // lakukan validasi data yang masuk
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($profile->user_id),],
            'visa_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'visa_type_id' => ['nullable', 'integer', 'exists:visa_types,id'],
            'gender' => ['nullable', 'string', 'max:30'],
            'occupation' => ['nullable', 'string', 'max:150'],
            'visa_start_date' => ['nullable', 'date'],
            'visa_end_date' => ['nullable', 'date', 'after_or_equal:visa_start_date'],
            'nik' => ['nullable', 'string', 'regex:/^[0-9]{16}$/'],
            'birth_place' => ['nullable', 'string', 'max:150'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'passport_number' => ['nullable', 'string', 'max:40'],
            'passport_issue_date' => ['nullable', 'date'],
            'passport_expiry_date' => ['nullable', 'date', 'after:passport_issue_date'],
            'country' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'institution' => ['nullable', 'string', 'max:255'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'emergency_contact_address' => ['nullable', 'string', 'max:1000'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:40'],
            'home_lat' => ['nullable', 'required_with:home_lng', 'numeric', 'between:-90,90'],
            'home_lng' => ['nullable', 'required_with:home_lat', 'numeric', 'between:-180,180'],
            'passport_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);
        $this->ensureSensitiveValuesAreUnique($data, $profile->id);
        $oldFiles = ['visa_document' => $profile->visa_document_path, 'passport_document' => $profile->passport_document_path];
        $storedFiles = [];
        try {
            foreach (['passport_document', 'visa_document'] as $field) {
                if ($request->hasFile($field)) {
                    $storedFiles[$field] = $documents->store($request->file($field), 'wni-documents');
                }
            }
            DB::transaction(function () use ($profile, $data, $storedFiles) {
                $profile->user()->update(['name' => $data['name'], 'email' => $data['email']]);
                unset($data['name'], $data['email'], $data['passport_document'], $data['visa_document']);
                if (array_key_exists('nik', $data)) {
                    $data['nik_hash'] = SensitiveData::fingerprint($data['nik']);
                }
                if (array_key_exists('passport_number', $data)) {
                    $data['passport_number_hash'] = SensitiveData::fingerprint($data['passport_number']);
                }
                if (isset($storedFiles['visa_document'])) {
                    $data['visa_document_path'] = $storedFiles['visa_document']['path'];
                    $data['visa_document_name'] = $storedFiles['visa_document']['name'];
                }
                if (isset($storedFiles['passport_document'])) {
                    $data['passport_document_path'] = $storedFiles['passport_document']['path'];
                    $data['passport_document_name'] = $storedFiles['passport_document']['name'];
                }
                $profile->update($data);
            });
        } catch (\Throwable $exception) {
            foreach ($storedFiles as $file) {
                $documents->delete($file['path']);
            }
            throw $exception;
        }
        foreach ($storedFiles as $field => $file) {
            $documents->delete($oldFiles[$field] ?? null);
        }
        // mengambil data berdasarkan fungsi relasi yang ada di profil
        $profile->load([
            'user:id,name,email',
            'city:id,name,province',
            'category:id,name',
            'visaType:id,name',
        ]);
        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui',
            'data' => $profile,
        ]);
    }
    // fungsi untuk delete akun dan profil wni
    public function destroy(Request $request, Profile $profile)
    {
        if (!$this->isAdmin($request)) {
            return $this->forbiddenResponse();
        }
        Storage::disk('local')->delete([$profile->visa_document_path, $profile->passport_document_path]);
        $profile->user()->delete();
        return response()->json([
            'success' => true,
            'message' => 'Akun dan profil WNI berhasil dihapus',
        ]);
    }
    // funugsi buat download file visa 
    public function downloadVisaDocument(Request $request, Profile $profile, PrivateDocumentStorage $documents)
    {
        if (!$this->isAdmin($request)) {
            return $this->forbiddenResponse();
        }
        if (!$profile->visa_document_path || !Storage::disk('local')->exists($profile->visa_document_path)) {
            return response([
                'success' => false,
                'message' => 'Berkas visa tidak ditemukan',
            ], 404);
        }
        return $documents->download($profile->visa_document_path, $profile->visa_document_name);
    }
    public function downloadPassportDocument(Request $request, Profile $profile, PrivateDocumentStorage $documents)
    {
        if (!$this->isAdmin($request)) {
            return $this->forbiddenResponse();
        }
        if (!$profile->passport_document_path || !Storage::disk('local')->exists($profile->passport_document_path)) {
            return response()->json(['success' => false, 'message' => 'Berkas paspor tidak ditemukan.'], 404);
        }
        return $documents->download($profile->passport_document_path, $profile->passport_document_name);
    }

    public function deleteVisaDocument(Request $request, Profile $profile, PrivateDocumentStorage $documents)
    {
        if (!$this->isAdmin($request)) {
            return $this->forbiddenResponse();
        }
        if (!$profile->visa_document_path) {
            return response()->json([
                'success' => false,
                'message' => 'Profil ini belum memiliki visa',
            ], 404);
        }
        $documents->delete($profile->visa_document_path);
        $profile->update(['visa_document_path' => null, 'visa_document_name' => null]);
        return response()->json([
            'success' => true,
            'message' => 'Berkas visa berhasil dihapus.',
        ]);
    }

    public function deletePassportDocument(Request $request, Profile $profile, PrivateDocumentStorage $documents)
    {
        if (!$this->isAdmin($request)) {
            return $this->forbiddenResponse();
        }
        if (!$profile->passport_document_path) {
            return response()->json(['success' => false, 'message' => 'Profil ini belum memiliki berkas paspor.'], 404);
        }
        $documents->delete($profile->passport_document_path);
        $profile->update(['passport_document_path' => null, 'passport_document_name' => null]);
        return response()->json(['success' => true, 'message' => 'Berkas paspor berhasil dihapus.']);
    }
    // Mengekspor data profil WNI ke file CSV.
    //  Hanya dapat diakses oleh admin.

    public function export(Request $request)
    {
        if (!$this->isAdmin($request)) {
            return $this->forbiddenResponse();
        }

        $query = $this->buildFilteredQuery($request)
            ->select([
                'id',
                'user_id',
                'city_id',
                'category_id',
                'visa_type_id',
                'gender',
                'occupation',
                'visa_start_date',
                'visa_end_date',
            'country',
            'institution',
            'tags',
            ])
            ->with([
                'user:id,name,email',
                'city:id,name',
                'category:id,name',
                'visaType:id,name',
            ]);

        $filename = 'data_wni_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $file = fopen('php://output', 'w');

            // BOM agar karakter CSV terbaca baik di Excel
            fwrite($file, "\xEF\xBB\xBF");

            // Judul kolom
            fputcsv($file, [
                'Nama',
                'Email',
                'Kota',
                'Kategori',
                'Jenis Kelamin',
                'Pekerjaan',
                'Jenis Visa',
                'Tanggal Mulai Visa',
                'Tanggal Berakhir Visa',
                'Negara Domisili',
                'Institusi / Perusahaan',
                'Tag',
            ]);

            // Gunakan chunk agar hemat memori jika data ribuan
            $query->chunkById(500, function ($profiles) use ($file) {
                foreach ($profiles as $profile) {
                    fputcsv($file, [
                        $profile->user?->name,
                        $profile->user?->email,
                        $profile->city?->name,
                        $profile->category?->name,
                        $profile->gender,
                        $profile->occupation,
                        $profile->visaType?->name,
                        $profile->visa_start_date,
                        $profile->visa_end_date,
                        $profile->country,
                        $profile->institution,
                        implode('; ', $profile->tags ?? []),
                    ]);
                }
            });

            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Validasi parameter dan terapkan filter pencarian ke query Profile.
     */
    private function buildFilteredQuery(Request $request): Builder
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'city_id' => 'nullable|integer|exists:cities,id',
            'category_id' => 'nullable|integer|exists:categories,id',
            'visa_type_id' => 'nullable|integer|exists:visa_types,id',
            'visa_status' => 'nullable|in:active,expiring,expired',
            'tag' => 'nullable|string|max:40',
        ]);

        $query = Profile::query();

        // Pencarian berdasarkan nama WNI
        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->whereHas('user', function ($q) use ($search) {
                $q->where(function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            });
        }

        // Filter kota, kategori, dan jenis visa
        if (!empty($validated['city_id'])) {
            $query->where('city_id', $validated['city_id']);
        }

        if (!empty($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        if (!empty($validated['visa_type_id'])) {
            $query->where('visa_type_id', $validated['visa_type_id']);
        }

        if (!empty($validated['tag'])) {
            $query->whereJsonContains('tags', $validated['tag']);
        }

        // Filter status masa berlaku visa
        if (!empty($validated['visa_status'])) {
            $today = now()->toDateString();
            $next30Days = now()->addDays(30)->toDateString();

            match ($validated['visa_status']) {
                'expired' => $query->whereDate('visa_end_date', '<', $today),
                'expiring' => $query->whereDate('visa_end_date', '>=', $today)
                    ->whereDate('visa_end_date', '<=', $next30Days),
                'active' => $query->whereDate('visa_end_date', '>', $next30Days),
            };
        }

        return $query;
    }

    private function ensureSensitiveValuesAreUnique(array $data, ?int $ignoreProfileId = null): void
    {
        foreach (['nik' => 'nik_hash', 'passport_number' => 'passport_number_hash'] as $field => $hashColumn) {
            if (!array_key_exists($field, $data) || $data[$field] === null || trim($data[$field]) === '') {
                continue;
            }
            $fingerprint = SensitiveData::fingerprint($data[$field]);
            $duplicate = DB::table('profiles')->where($hashColumn, $fingerprint)
                ->when($ignoreProfileId, fn ($query) => $query->where('id', '!=', $ignoreProfileId))
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages([$field => ['Data ini sudah terdaftar.']]);
            }
        }
    }

    /**
     * Memeriksa apakah user yang login adalah admin.
     */
    private function isAdmin(Request $request): bool
    {
        return $request->user() && $request->user()->role === 'admin';
    }

    /**
     * Respons standar jika akses ditolak.
     */
    private function forbiddenResponse()
    {
        return response()->json([
            'success' => false,
            'message' => 'Akses hanya untuk admin.',
        ], 403);
    }
}
