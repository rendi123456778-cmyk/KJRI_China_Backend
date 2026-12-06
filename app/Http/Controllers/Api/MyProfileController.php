<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\PrivateDocumentStorage;
use App\Support\SensitiveData;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MyProfileController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        // ambil profil milik akun yang tokennya dipakai sekarang.
        $profil = $request->user()->profile()->with(['city:id,name', 'category:id,name', 'visaType:id,name'])->first();
        // kalau profil belum ada, kasih status yang jelas ke frontend.
        if (!$profil) {
            return response()->json([
                'success' => false,
                'message' => 'Profil belum diisi',
            ], 404);
        }
        // portal wni tidak menerima nik, nomor paspor, atau koordinat rumah.
        $profil->makeHidden(['nik', 'passport_number', 'home_lat', 'home_lng']);

        return response()->json([
            'success' => true,
            'data' => $profil,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PrivateDocumentStorage $documents)
    {
        // validasi tanggal, koordinat, dan jenis berkas sebelum menyimpan.
        $data = $request->validate([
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
            'visa_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $profile = $request->user()->profile;
        foreach (['nik' => 'nik_hash', 'passport_number' => 'passport_number_hash'] as $field => $hashColumn) {
            if (array_key_exists($field, $data) && $data[$field] !== null && trim($data[$field]) !== '') {
                $fingerprint = SensitiveData::fingerprint($data[$field]);
                $duplicate = DB::table('profiles')->where($hashColumn, $fingerprint)
                    ->when($profile, fn ($query) => $query->where('id', '!=', $profile->id))
                    ->exists();
                if ($duplicate) {
                    throw ValidationException::withMessages([$field => ['Data ini sudah terdaftar.']]);
                }
            }
        }

        // simpan berkas baru dulu supaya file lama aman kalau update gagal.
        $storedFiles = [];
        $oldFiles = [
            'passport_document' => $profile?->passport_document_path,
            'visa_document' => $profile?->visa_document_path,
        ];
        try {
            foreach (['passport_document', 'visa_document'] as $field) {
                if ($request->hasFile($field)) {
                    $storedFiles[$field] = $documents->store($request->file($field), 'wni-documents');
                }
            }
            unset($data['passport_document'], $data['visa_document']);
            if (array_key_exists('nik', $data)) {
                $data['nik_hash'] = SensitiveData::fingerprint($data['nik']);
            }
            if (array_key_exists('passport_number', $data)) {
                $data['passport_number_hash'] = SensitiveData::fingerprint($data['passport_number']);
            }
            if (isset($storedFiles['passport_document'])) {
                $data['passport_document_path'] = $storedFiles['passport_document']['path'];
                $data['passport_document_name'] = $storedFiles['passport_document']['name'];
            }
            if (isset($storedFiles['visa_document'])) {
                $data['visa_document_path'] = $storedFiles['visa_document']['path'];
                $data['visa_document_name'] = $storedFiles['visa_document']['name'];
            }
            // perubahan profil disimpan sebagai satu transaksi database.
            $profile = DB::transaction(fn () => $request->user()->profile()->updateOrCreate([], $data));
        } catch (\Throwable $exception) {
            foreach ($storedFiles as $file) {
                $documents->delete($file['path']);
            }
            throw $exception;
        }
        foreach ($storedFiles as $field => $file) {
            $documents->delete($oldFiles[$field] ?? null);
        }
        $profile->load(['city:id,name', 'category:id,name', 'visaType:id,name']);
        // respons portal wni tetap menyembunyikan nomor sensitif dan pin rumah.
        $profile->makeHidden(['nik', 'passport_number', 'home_lat', 'home_lng']);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil disimpan',
            'data' => $profile,
        ]);
    }

    public function downloadVisaDocument(Request $request, PrivateDocumentStorage $documents)
    {
        return $this->downloadOwnDocument($request->user()->profile?->visa_document_path, $request->user()->profile?->visa_document_name, $documents, 'visa');
    }

    public function downloadPassportDocument(Request $request, PrivateDocumentStorage $documents)
    {
        return $this->downloadOwnDocument($request->user()->profile?->passport_document_path, $request->user()->profile?->passport_document_name, $documents, 'paspor');
    }

    private function downloadOwnDocument(?string $path, ?string $name, PrivateDocumentStorage $documents, string $label)
    {
        if (!$path || !Storage::disk('local')->exists($path)) {
            return response()->json(['success' => false, 'message' => 'Berkas ' . $label . ' tidak ditemukan.'], 404);
        }
        return $documents->download($path, $name);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
