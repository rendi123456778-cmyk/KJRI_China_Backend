<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PrivateDocumentStorage;
use App\Support\SensitiveData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // daftarkan akun wni dan profil awalnya.
    public function register(Request $request, PrivateDocumentStorage $documents)
    {
        // cek input sebelum akun, profil, atau dokumen dibuat.
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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
        // sidik jari mencegah nik atau paspor yang sama didaftarkan dua kali.
        $this->ensureSensitiveValuesAreUnique($data);

        $storedFiles = [];
        try {
            foreach (['passport_document', 'visa_document'] as $field) {
                if ($request->hasFile($field)) {
                    $storedFiles[$field] = $documents->store($request->file($field), 'wni-documents');
                }
            }

            // akun dan profil dibuat bareng supaya gak ada data yang setengah tersimpan.
            $user = DB::transaction(function () use ($data, $storedFiles) {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);
                $user->role = 'member';
                $user->save();

                $profileData = $data;
                unset($profileData['name'], $profileData['email'], $profileData['password'], $profileData['password_confirmation']);
                $profileData['nik_hash'] = SensitiveData::fingerprint($profileData['nik'] ?? null);
                $profileData['passport_number_hash'] = SensitiveData::fingerprint($profileData['passport_number'] ?? null);
                foreach (['passport_document', 'visa_document'] as $field) {
                    unset($profileData[$field]);
                }
                if (isset($storedFiles['passport_document'])) {
                    $profileData['passport_document_path'] = $storedFiles['passport_document']['path'];
                    $profileData['passport_document_name'] = $storedFiles['passport_document']['name'];
                }
                if (isset($storedFiles['visa_document'])) {
                    $profileData['visa_document_path'] = $storedFiles['visa_document']['path'];
                    $profileData['visa_document_name'] = $storedFiles['visa_document']['name'];
                }
                $user->profile()->create($profileData);
                return $user;
            });
        } catch (\Throwable $exception) {
            foreach ($storedFiles as $file) {
                $documents->delete($file['path']);
            }
            throw $exception;
        }
        $user->load([
            'profile.city:id,name',
            'profile.category:id,name',
            'profile.visaType:id,name',
        ]);
        // pendaftaran wni tidak mengembalikan nomor sensitif atau titik rumah.
        $user->profile?->makeHidden(['nik', 'passport_number', 'home_lat', 'home_lng']);

        // bikin token akses untuk sesi baru.
        $token = $user->createToken('wni-web')->plainTextToken;
        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran berhasil.',
            'user' => $user->only(['id', 'name', 'email', 'role']),
            'profile' => $user->profile,
            'token' => $token,
        ], 201);
    }

    private function ensureSensitiveValuesAreUnique(array $data): void
    {
        foreach (['nik' => 'nik_hash', 'passport_number' => 'passport_number_hash'] as $field => $hashColumn) {
            $fingerprint = SensitiveData::fingerprint($data[$field] ?? null);
            if ($fingerprint && DB::table('profiles')->where($hashColumn, $fingerprint)->exists()) {
                throw ValidationException::withMessages([$field => ['Data ini sudah terdaftar.']]);
            }
        }
    }
    // cocokkan akun lalu bikin token sanctum.
    public function login(Request $request)
    {
        // cocokkan sandi dengan hash, jangan bandingkan sandi mentah.
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah.',
            ], 401);
        }

        $token = $user->createToken('wni-web')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'user' => $user->only(['id', 'name', 'email', 'role']),
            'token' => $token,
        ], 200);
    }

    public function me(Request $request)
    {
        return response()->json([
            'user' => $request->user()->only(['id', 'name', 'email', 'role']),
        ]);
    }

    // hapus token yang lagi dipakai supaya sesi langsung selesai.
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ], 200);
    }
}
