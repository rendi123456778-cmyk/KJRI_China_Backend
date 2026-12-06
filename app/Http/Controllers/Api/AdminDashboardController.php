<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Profile;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function summary()
    {
        // hitung indikator dashboard dari jumlah profil dan tanggal akhir visa.
        $today = now()->toDateString();
        $next30Days = now()->addDays(30)->toDateString();
        $summary = [
            'total_wni' => Profile::count(),
            'total_cities' => City::has('profiles')->count(),
            'visa_expiring' => Profile::whereDate('visa_end_date', '>=', $today)
                ->whereDate('visa_end_date', '<=', $next30Days)
                ->count(),
            'visa_expired' => Profile::whereDate('visa_end_date', '<', $today)
                ->count(),
        ];
        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }
    public function visaExpiring(Request $request)
    {
        // ambil visa segera berakhir atau kedaluwarsa sesuai filter admin.
        $filters = $request->validate([
            'status' => ['nullable', 'in:expiring,expired'],
        ]);
        $status = $filters['status'] ?? 'expiring';
        $today = now()->toDateString();
        $next30Days = now()->addDays(30)->toDateString();
        $query = Profile::query()->select([
            'id',
            'user_id',
            'city_id',
            'category_id',
            'visa_type_id',
            'visa_end_date',
        ])
            ->whereNotNull('visa_end_date')
            ->with([
                'user:id,name',
                'city:id,name',
                'category:id,name',
                'visaType:id,name',
            ]);
        if ($status === 'expired') {
            $query->whereDate('visa_end_date', '<', $today);
        } else {
            $query->whereDate('visa_end_date', '>=', $today)->whereDate('visa_end_date', '<=', $next30Days);
        }
        $profiles = $query->orderBy('visa_end_date')->paginate(10);
        return response()->json([
            'success' => true,
            'status' => $status,
            'data' => $profiles,
        ]);
    }
}
