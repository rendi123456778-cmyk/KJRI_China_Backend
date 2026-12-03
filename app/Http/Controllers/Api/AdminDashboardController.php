<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Profile;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function summary(Request $request)
    {
        // memastikan yang login ini akun admin
        if ($request->user()?->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Akses hanya untuk admin.',
            ], 403);
        }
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
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Akses hanya admin',
            ], 403);
        }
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
            'visa_type_id',
            'visa_end_date',
        ])
            ->whereNotNull('visa_end_date')
            ->with([
                'user:id,name',
                'city:id,name',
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
