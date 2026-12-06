<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\Request;

class MapController extends Controller
{
    // kirim ringkasan jumlah wni di tiap kota.
    public function citySummary(Request $request)
    {
        // validasi filter, lalu hitung jumlah tanpa mengirim daftar nama warga.
        $filters = $request->validate([
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'visa_type_id' => ['sometimes', 'nullable', 'integer', 'exists:visa_types,id'],
        ]);
        // hitung jumlah profil tanpa membuka identitasnya.
        $cities = City::query()->select(['id', 'name', 'province', 'center_lat', 'center_lng'])
            ->withCount([
                'profiles as wni_count' => function ($query) use ($filters) {
                    if (isset($filters['category_id'])) {
                        $query->where('category_id', $filters['category_id']);
                    }
                    if (isset($filters['visa_type_id'])) {
                        $query->where('visa_type_id', $filters['visa_type_id']);
                    }
                }
            ])
            ->orderBy('name')->get();
        return response()->json([
            'success' => true,
            'data' => $cities,
        ]);
    }
    // ambil koordinat rumah untuk layar admin.
    public function homePins(City $city)
    {
        // route ini khusus admin, jadi baru di sini koordinat rumah dikirim.
        $pins = $city->profiles()
            ->whereNotNull('home_lat')
            ->whereNotNull('home_lng')
            ->get(['id', 'home_lat', 'home_lng'])
            ->map(function ($profile) {
                return [
                    'profile_id' => $profile->id,
                    'lat' => (float) $profile->home_lat,
                    'lng' => (float) $profile->home_lng,
                ];
            });
        return response()->json([
            'success' => true,
            'city' => $city->name,
            'data' => $pins,
        ]);
    }
}
