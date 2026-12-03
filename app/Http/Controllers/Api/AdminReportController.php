<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    private const GROUPS = ['city', 'category', 'visa_type', 'visa_status'];

    /** Ringkasan jumlah WNI menurut kelompok yang dipilih admin. */
    public function grouped(Request $request)
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Akses hanya untuk admin.'], 403);
        }

        $filters = $request->validate([
            'group_by' => ['required', 'in:' . implode(',', self::GROUPS)],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'visa_type_id' => ['nullable', 'integer', 'exists:visa_types,id'],
        ]);

        $groups = $this->makeGroups($filters['group_by'], $filters);

        return response()->json([
            'success' => true,
            'group_by' => $filters['group_by'],
            'data' => $groups,
        ]);
    }

    /** CSV ringkasan kelompok untuk laporan UAS dan rekap administrasi. */
    public function exportGrouped(Request $request): StreamedResponse|\Illuminate\Http\JsonResponse
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Akses hanya untuk admin.'], 403);
        }

        $filters = $request->validate([
            'group_by' => ['required', 'in:' . implode(',', self::GROUPS)],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'visa_type_id' => ['nullable', 'integer', 'exists:visa_types,id'],
        ]);
        $groups = $this->makeGroups($filters['group_by'], $filters);
        $filename = 'laporan_wni_' . $filters['group_by'] . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(static function () use ($groups, $filters) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Kelompok ' . $filters['group_by'], 'Total WNI', 'Visa Segera Berakhir', 'Visa Kedaluwarsa']);
            foreach ($groups as $group) {
                fputcsv($file, [$group['label'], $group['total_wni'], $group['visa_expiring'], $group['visa_expired']]);
            }
            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function makeGroups(string $groupBy, array $filters): Collection
    {
        $query = Profile::query()
            ->select(['id', 'city_id', 'category_id', 'visa_type_id', 'visa_end_date'])
            ->with(['city:id,name', 'category:id,name', 'visaType:id,name']);

        foreach (['city_id', 'category_id', 'visa_type_id'] as $column) {
            if (!empty($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }

        $today = now()->toDateString();
        $next30Days = now()->addDays(30)->toDateString();
        return $query->get()
            ->groupBy(fn (Profile $profile) => $this->groupLabel($profile, $groupBy, $today, $next30Days))
            ->map(function (Collection $profiles, string $label) use ($today, $next30Days) {
                return [
                    'label' => $label,
                    'total_wni' => $profiles->count(),
                    'visa_expiring' => $profiles->filter(fn (Profile $profile) => $profile->visa_end_date && $profile->visa_end_date->toDateString() >= $today && $profile->visa_end_date->toDateString() <= $next30Days)->count(),
                    'visa_expired' => $profiles->filter(fn (Profile $profile) => $profile->visa_end_date && $profile->visa_end_date->toDateString() < $today)->count(),
                ];
            })
            ->sortByDesc('total_wni')
            ->values();
    }

    private function groupLabel(Profile $profile, string $groupBy, string $today, string $next30Days): string
    {
        if ($groupBy === 'city') {
            return $profile->city?->name ?? 'Kota belum diisi';
        }
        if ($groupBy === 'category') {
            return $profile->category?->name ?? 'Kategori belum diisi';
        }
        if ($groupBy === 'visa_type') {
            return $profile->visaType?->name ?? 'Jenis visa belum diisi';
        }

        if (!$profile->visa_end_date) {
            return 'Tanggal belum diisi';
        }
        $date = $profile->visa_end_date->toDateString();
        if ($date < $today) {
            return 'Kedaluwarsa';
        }
        if ($date <= $next30Days) {
            return 'Segera berakhir';
        }
        return 'Aktif';
    }
}
