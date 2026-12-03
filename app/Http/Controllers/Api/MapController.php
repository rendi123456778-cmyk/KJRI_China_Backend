<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\Request;

class MapController extends Controller
{
    // mengambil  satu pin untuk satu daerah 
    public function citySummary(Request $request)
    {
        $filters = $request->validate([
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'visa_type_id' => ['sometimes', 'nullable', 'integer', 'exists:visa_types,id'],
        ]);
        // menghitung 1 data kota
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
    // mengambil pin untuk satu rumah 
    public function homePins(Request $request, City $city)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => ' Akses hanya untuk admin',
            ], 403);
        }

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
